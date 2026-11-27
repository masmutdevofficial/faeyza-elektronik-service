<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

final class OrderEmail
{
    public static function recipient(): ?string
    {
        return Database::one('SELECT recipient_email FROM email_notification_settings WHERE id=1')['recipient_email']??null;
    }

    public static function saveRecipient(array $data,array $actor): void
    {
        Auth::admin($actor);
        $email=Validate::text($data,'notification_email',254,false);
        if ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException('Masukkan alamat email penerima yang valid.');
        }
        $recipient=$email===''?null:$email;
        Database::query('INSERT INTO email_notification_settings(id,recipient_email) VALUES (1,?) ON DUPLICATE KEY UPDATE recipient_email=?',[$recipient,$recipient]);
    }

    public static function enqueue(int $orderId): void
    {
        Database::query('INSERT INTO order_email_notifications(service_order_id)
            SELECT ? FROM email_notification_settings WHERE id=1 AND recipient_email IS NOT NULL',[$orderId]);
    }

    public static function deliverPending(): int
    {
        $database=Database::one('SELECT DATABASE() name')['name'];
        $lock='faeyza:email:'.substr(hash('sha256',$database),0,40);
        if ((int)Database::one('SELECT GET_LOCK(?,0) acquired',[$lock])['acquired']!==1) return 0;
        try {
            $recipient=self::recipient();
            if ($recipient===null) return 0;
            $orders=Database::all('SELECT s.id,s.invoice_number,s.scheduled_at,n.attempts
                FROM order_email_notifications n JOIN service_orders s ON s.id=n.service_order_id
                WHERE n.sent_at IS NULL AND n.next_attempt_at<=CURRENT_TIMESTAMP
                ORDER BY n.next_attempt_at,n.service_order_id LIMIT 20');
            if (!$orders) return 0;

            $mail=self::mailer();
            $sent=0;
            foreach ($orders as $order) {
                $mail->clearAddresses();
                $mail->addAddress($recipient);
                $mail->Subject='Pesanan servis baru '.$order['invoice_number'];
                $mail->Body=self::message($order);
                try {
                    $mail->send();
                } catch (MailException) {
                    $delay=min(60,5 * (2 ** min((int)$order['attempts'],4)));
                    Database::query('UPDATE order_email_notifications SET attempts=attempts+1,
                        next_attempt_at=TIMESTAMPADD(MINUTE,?,CURRENT_TIMESTAMP) WHERE service_order_id=?',[$delay,$order['id']]);
                    throw new RuntimeException('SMTP gagal mengirim. Notifikasi akan dicoba kembali.');
                }
                Database::query('UPDATE order_email_notifications SET sent_at=CURRENT_TIMESTAMP WHERE service_order_id=?',[$order['id']]);
                $sent++;
            }
            return $sent;
        } finally {
            Database::query('SELECT RELEASE_LOCK(?)',[$lock]);
        }
    }

    private static function mailer(): PHPMailer
    {
        $host=trim((string)getenv('SMTP_HOST'));
        $from=trim((string)getenv('SMTP_FROM'));
        $encryption=getenv('SMTP_ENCRYPTION')?:'starttls';
        $secure=match($encryption) {
            'starttls','tls'=>PHPMailer::ENCRYPTION_STARTTLS,
            'smtps','ssl'=>PHPMailer::ENCRYPTION_SMTPS,
            default=>null,
        };
        $port=filter_var(getenv('SMTP_PORT')?:($secure===PHPMailer::ENCRYPTION_SMTPS?465:587),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]);
        $username=(string)getenv('SMTP_USERNAME');
        $password=(string)getenv('SMTP_PASSWORD');
        if (!preg_match('/^[a-zA-Z0-9.-]+$/D',$host) || !filter_var($from,FILTER_VALIDATE_EMAIL) ||
            $secure===null || $port===false || ($username==='')!==($password==='')) {
            throw new RuntimeException('Periksa konfigurasi SMTP host, port, enkripsi, pengirim, dan autentikasi.');
        }

        $mail=new PHPMailer(true);
        $mail->isSMTP();
        $mail->CharSet=PHPMailer::CHARSET_UTF8;
        $mail->Host=$host;
        $mail->Port=(int)$port;
        $mail->SMTPSecure=$secure;
        $mail->SMTPAuth=$username!=='';
        $mail->Username=$username;
        $mail->Password=$password;
        $mail->Timeout=8;
        $mail->getSMTPInstance()->Timelimit=8;
        $mail->setFrom($from,brand()['name']);
        return $mail;
    }

    private static function message(array $order): string
    {
        $body="Pesanan baru masuk ke ".brand()['name'].".\nNomor invoice: ".$order['invoice_number']."\n";
        if ($order['scheduled_at']!==null) $body.='Jadwal booking: '.booking_label($order['scheduled_at'])."\n";
        $base=rtrim((string)getenv('APP_URL'),'/');
        if (filter_var($base,FILTER_VALIDATE_URL) && preg_match('~^https?://~i',$base)) {
            $body.="\nBuka detail di aplikasi: ".$base.'/index.php?'.http_build_query(['page'=>'order','id'=>$order['id']])."\n";
        }
        return $body;
    }
}
