"""Exercise the production worker against an authenticated loopback SMTP relay."""
import ipaddress
import json
import os
import secrets
import socket
import ssl
import subprocess
import sys
from datetime import datetime, timedelta, timezone
from email import policy
from email.parser import BytesParser
from pathlib import Path
from tempfile import TemporaryDirectory

from aiosmtpd.controller import Controller
from cryptography import x509
from cryptography.hazmat.primitives import hashes, serialization
from cryptography.hazmat.primitives.asymmetric import rsa
from cryptography.x509.oid import NameOID

ROOT = Path(__file__).resolve().parents[1]
PHP = sys.argv[1] if len(sys.argv) > 1 else "php"
HOST = "127.0.0.1"
PASSWORD = secrets.token_urlsafe(24)
RECIPIENT = "updated@example.test"
ORDERS = json.loads((ROOT / "tests/local-order-email-fixtures.json").read_text())
ENV = dict(os.environ, APP_ENV="testing", SMTP_HOST=HOST, APP_URL="https://example.test/faeyza",
           SMTP_USERNAME="qa", SMTP_PASSWORD=PASSWORD, SMTP_FROM="servis@example.test")


def db_result(code):
    guard = "require 'app/bootstrap.php';if(getenv('DB_NAME')!=='faeyza_test'||getenv('DB_HOST')!=='127.0.0.1')exit(1);"
    output = subprocess.check_output([PHP, "-r", guard + code], cwd=ROOT, env=ENV, text=True)
    return json.loads(output) if output else None


def certificate(directory):
    key = rsa.generate_private_key(public_exponent=65537, key_size=2048)
    name = x509.Name([x509.NameAttribute(NameOID.COMMON_NAME, HOST)])
    now = datetime.now(timezone.utc)
    cert = (x509.CertificateBuilder().subject_name(name).issuer_name(name).public_key(key.public_key())
            .serial_number(x509.random_serial_number()).not_valid_before(now - timedelta(minutes=5))
            .not_valid_after(now + timedelta(days=1))
            .add_extension(x509.SubjectAlternativeName([x509.IPAddress(ipaddress.ip_address(HOST))]), critical=False)
            .add_extension(x509.BasicConstraints(ca=True, path_length=0), critical=True)
            .sign(key, hashes.SHA256()))
    cert_path, key_path = Path(directory) / "qa-cert.pem", Path(directory) / "qa-key.pem"
    cert_path.write_bytes(cert.public_bytes(serialization.Encoding.PEM))
    key_path.write_bytes(key.private_bytes(serialization.Encoding.PEM, serialization.PrivateFormat.PKCS8,
                                          serialization.NoEncryption()))
    context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    context.load_cert_chain(cert_path, key_path)
    return context, cert_path


class Relay:
    def __init__(self):
        self.messages = []
        self.fail_next = True

    async def handle_DATA(self, server, session, envelope):
        if self.fail_next:
            self.fail_next = False
            return "451 Temporary failure for QA"
        self.messages.append((envelope.rcpt_tos, BytesParser(policy=policy.default).parsebytes(envelope.original_content)))
        return "250 Delivered to QA"


def run_worker(relay, context, cert_path, mode, checks):
    with socket.socket() as sock:
        sock.bind((HOST, 0))
        port = sock.getsockname()[1]
    options = ({"tls_context": context, "require_starttls": True} if mode == "starttls"
               else {"ssl_context": context, "auth_require_tls": False})
    controller = Controller(relay, hostname=HOST, port=port, auth_required=True,
                            auth_callback=lambda method, user, password: user == b"qa" and password == PASSWORD.encode(),
                            **options)
    controller.start()
    try:
        for expected_code, expected_output in checks:
            env = dict(ENV, SMTP_PORT=str(port), SMTP_ENCRYPTION=mode)
            result = subprocess.run([PHP, "-d", f'openssl.cafile="{cert_path.as_posix()}"', "bin/send-order-emails.php"],
                                    cwd=ROOT, env=env, text=True, capture_output=True, timeout=20)
            assert result.returncode == expected_code and expected_output in result.stdout + result.stderr, result
    finally:
        controller.stop()


def statuses():
    return db_result("echo json_encode(Database::all('SELECT service_order_id,sent_at,attempts,"
                     "next_attempt_at>CURRENT_TIMESTAMP AS deferred FROM order_email_notifications ORDER BY service_order_id'));")


assert len(statuses()) == 2 and all(row["sent_at"] is None for row in statuses())
db_result(f"Database::query('UPDATE email_notification_settings SET recipient_email=? WHERE id=1',['{RECIPIENT}']);")
relay = Relay()
with TemporaryDirectory(dir=ROOT / "tests/artifacts") as directory:
    tls, ca = certificate(directory)
    run_worker(relay, tls, ca, "starttls", [(1, "Notifikasi akan dicoba kembali.")])
    first, second = statuses()
    assert first["attempts"] == 1 and first["sent_at"] is None and first["deferred"] == 1
    assert second["attempts"] == 0 and not relay.messages
    print("PASS kegagalan sementara mempertahankan antrean dan menjadwalkan ulang percobaan")
    run_worker(relay, tls, ca, "starttls", [(0, "terkirim: 1"), (0, "terkirim: 0")])
    assert statuses()[1]["sent_at"] is not None
    print("PASS SMTP dengan STARTTLS dan autentikasi")
    db_result("Database::query('UPDATE order_email_notifications SET next_attempt_at=CURRENT_TIMESTAMP WHERE sent_at IS NULL');")
    run_worker(relay, tls, ca, "smtps", [(0, "terkirim: 1"), (0, "terkirim: 0")])
    assert all(row["sent_at"] is not None for row in statuses())
    print("PASS SMTPS mengirim ulang antrean tertunda tanpa mengulangi email yang sudah terkirim")

assert len(relay.messages) == 2
for recipients, message in relay.messages:
    assert recipients == [RECIPIENT] and message["From"].addresses[0].addr_spec == "servis@example.test"
    assert message["Subject"].startswith("Pesanan servis baru INV-")
    body = message.get_body().get_content()
    assert f"Nomor invoice: {message['Subject'].split()[-1]}" in body and PASSWORD not in body
    assert "https://example.test/faeyza/index.php?page=order&id=" in body
assert f"id={ORDERS['booking']}" in relay.messages[0][1].get_body().get_content()
assert "Jadwal booking:" in relay.messages[0][1].get_body().get_content()
assert f"id={ORDERS['order']}" in relay.messages[1][1].get_body().get_content()
print("PASS email menggunakan penerima terbaru dan memuat invoice, jadwal booking, dan tautan detail")
