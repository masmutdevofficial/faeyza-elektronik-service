<?php
declare(strict_types=1);

final class InvoicePdf
{
    public static function available(): bool
    {
        return extension_loaded('gd') && extension_loaded('dom') && is_file(ROOT.'/vendor/autoload.php');
    }

    public static function filename(array $order): string
    {
        return preg_replace('/[^A-Za-z0-9-]/', '_', $order['invoice_number']).'.pdf';
    }

    public static function make(array $order,array $invoiceParts=[]): string
    {
        require_once ROOT.'/vendor/autoload.php';

        $pdfLayout = true;
        ob_start();
        try {
            require ROOT.'/views/invoice.php';
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $options = new Dompdf\Options();
        $options->setChroot(ROOT.'/public');
        $options->setAllowedProtocols(['data://', 'file://']);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        // Normalize DejaVu Sans line boxes to the CSS line height used for browser printing.
        $options->setFontHeightRatio(0.86);

        $pdf = new Dompdf\Dompdf($options);
        $pdf->setBasePath(ROOT.'/public/');
        $pdf->setPaper('A4', 'portrait');
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();
        return $pdf->output();
    }
}
