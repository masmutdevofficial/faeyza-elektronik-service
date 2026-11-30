<?php
declare(strict_types=1);

$initialBufferLevel = ob_get_level();
ob_start();

try {
    require dirname(__DIR__).'/app/bootstrap.php';
    require ROOT.'/app/controller.php';
} catch (Throwable $exception) {
    while (ob_get_level() > $initialBufferLevel) {
        ob_end_clean();
    }

    $incident = bin2hex(random_bytes(4));
    // Pesan driver SQL dapat berisi data pribadi.
    error_log('Incident '.$incident.' '.get_class($exception).' code='.$exception->getCode().' at '.basename($exception->getFile()).':'.$exception->getLine());

    $summary = match (true) {
        $exception instanceof mysqli_sql_exception => match ($exception->getCode()) {
            1040, 2002, 2003, 2005, 2006, 2013 => 'Koneksi ke database gagal atau terputus.',
            1044, 1045, 1142, 1143 => 'Database menolak akses yang dibutuhkan aplikasi.',
            1049, 1054, 1146 => 'Struktur database yang dibutuhkan aplikasi belum tersedia.',
            1205, 1213 => 'Transaksi database tidak dapat diselesaikan karena sedang terkunci.',
            default => 'Database gagal memproses permintaan.',
        },
        $exception instanceof TypeError => 'Aplikasi menerima tipe data yang tidak sesuai saat memproses permintaan.',
        $exception instanceof ValueError => 'Aplikasi menerima nilai yang tidak dapat diproses.',
        $exception instanceof ParseError => 'Aplikasi gagal memuat kode program.',
        $exception instanceof JsonException => 'Aplikasi gagal memproses data JSON.',
        default => 'Terjadi kesalahan internal saat aplikasi memproses permintaan.',
    };

    $showTechnicalDetails = getenv('APP_ENV') === 'development'
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

    header_remove('Location');
    header_remove('Content-Disposition');
    header_remove('Content-Length');
    header('Content-Type: text/html; charset=UTF-8', true, 500);
    header('Cache-Control: no-store');
    require dirname(__DIR__).'/views/server-error.php';
    return;
}

ob_end_flush();
