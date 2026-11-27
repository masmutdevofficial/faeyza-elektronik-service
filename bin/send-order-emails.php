<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
require dirname(__DIR__).'/app/bootstrap.php';
try {
    if (!is_file(ROOT.'/vendor/autoload.php') || !extension_loaded('openssl')) {
        throw new RuntimeException('Pasang dependensi Composer dan aktifkan ekstensi PHP OpenSSL.');
    }
    require ROOT.'/vendor/autoload.php';
    echo 'Notifikasi pesanan terkirim: '.OrderEmail::deliverPending().PHP_EOL;
} catch(Throwable $e) {
    // Pesan SMTP dan SQL dapat berisi kredensial atau alamat penerima.
    $safeMessage=match($e->getMessage()) {
        'SMTP gagal mengirim. Notifikasi akan dicoba kembali.',
        'Periksa konfigurasi SMTP host, port, enkripsi, pengirim, dan autentikasi.',
        'Pasang dependensi Composer dan aktifkan ekstensi PHP OpenSSL.'=>$e->getMessage(),
        default=>'Pengiriman notifikasi gagal. Periksa migrasi v6, koneksi database, dan konfigurasi SMTP.',
    };
    fwrite(STDERR,$safeMessage.PHP_EOL);
    exit(1);
}
