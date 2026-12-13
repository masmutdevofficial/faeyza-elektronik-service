<?php
$b=brand();
$title='Nota Service '.$order['invoice_number'];
$accessories=json_decode($order['accessories'],true);
$warrantyDate=Orders::isComplete($order)?($order['warranty_date']??null):null;
$warrantyExpired=$warrantyDate && $warrantyDate<Clock::today();
$isAdmin=($user['role']??null)==='admin';
$pdfLayout=$pdfLayout??false;
$extendedAddress=$pdfLayout && (mb_strlen($order['address'])>320 || substr_count($order['address'],"\n")>5);
$extendedComplaint=$pdfLayout && (mb_strlen($order['complaint'])>320 || substr_count($order['complaint'],"\n")>5);
// Fields receive escaped HTML so line breaks and the admin profile link can be retained.
$renderFields = static function (string $group, array $fields): void {
    ?>
    <table class="nota-fields nota-fields-<?=e($group)?>">
        <tbody>
            <?php foreach ($fields as $label => $valueHtml): ?>
            <tr>
                <th scope="row"><?=e($label)?></th>
                <td class="nota-field-separator" aria-hidden="true">:</td>
                <td><?=$valueHtml?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
};
if (!$pdfLayout) {
    $shareLines=[
        $b['name'], 'No. Nota '.$order['invoice_number'],
        'Tanggal masuk: '.human_date($order['received_date']),
        'Konsumen: '.$order['customer_name'],
        'Barang: '.$order['item_name'].' '.$order['brand'].' '.$order['model'],
        'Status: '.$order['status'],
        'Total biaya: '.money($order['total_cost']),
        'Pembayaran: '.payment_label($order),
    ];
    if (!empty($order['scheduled_at'])) $shareLines[]='Jadwal booking: '.booking_label($order['scheduled_at']);
    if ($warrantyDate) $shareLines[]='Garansi sampai '.human_date($warrantyDate).($warrantyExpired?' (kadaluwarsa)':'');
    $shareUrl=whatsapp_url($isAdmin?contact_number($order['contact_phone']):null,implode("\n",$shareLines));
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?=e($title)?> · <?=e($b['name'])?></title>
    <?php if ($pdfLayout): ?>
    <style><?php readfile(ROOT.'/views/invoice-pdf.css'); readfile(ROOT.'/public/assets/payment.css'); ?></style>
    <?php else: ?>
    <link rel="stylesheet" href="assets/invoice.css?v=12">
    <link rel="stylesheet" href="assets/print.css">
    <link rel="stylesheet" href="assets/payment.css">
    <script src="assets/invoice-print.js?v=1" defer></script>
    <script src="assets/page-back.js?v=1" defer></script>
    <?php if (!empty($pdfAvailable)): ?><script src="assets/invoice-share.js?v=1" defer></script><?php endif; ?>
    <?php endif; ?>
    <style<?=$pdfLayout ? '' : ' media="print"'?>><?php readfile(ROOT.'/views/invoice-print-layout.css'); ?></style>
</head>
<body class="invoice-body">
<?php if (!$pdfLayout): ?>
<div class="print-toolbar">
    <?=page_back(url('order',['id'=>$order['id']]),'button secondary')?>
    <a class="button secondary" href="<?=e(url('order',['id'=>$order['id']]))?>"><?=mdi('arrow-left')?> Detail servis</a>
    <span>Nota Service · A4</span>
    <button type="button" class="button" data-print><?=mdi('printer-outline')?> Cetak Nota Service</button>
    <?php if (!empty($pdfAvailable)): ?>
        <a class="button secondary" data-invoice-download download="<?=e(InvoicePdf::filename($order))?>" href="<?=e(url('invoice-pdf',['id'=>$order['id']]))?>">Unduh PDF</a>
        <button type="button" class="button secondary" data-invoice-share hidden>Bagikan PDF</button>
    <?php endif; ?>
    <a class="button secondary" href="<?=e($shareUrl)?>" target="_blank" rel="noopener noreferrer">Ringkasan WhatsApp</a>
    <?php if($isAdmin): ?>
        <?php
        if (isset($_SESSION['csrf'],$order['revision'])) {
            $paymentOrder=$order;
            $paymentActionUrl=url('invoice',['id'=>$order['id']]);
            $paymentButtonClass='button secondary';
            require ROOT.'/views/payment-action.php';
        }
        ?>
        <a class="button secondary" href="<?=e(url('order',['id'=>$order['id']]))?>#service-parts">Kelola sparepart</a>
        <a class="button danger-outline" href="<?=e(url('invoice-delete',['id'=>$order['id']]))?>"><?=mdi('delete-outline')?> Hapus Nota Service</a>
    <?php endif; ?>
    <details class="print-help" data-print-help><summary>Cetak lewat menu browser</summary><p>Di HP: menu ⋮ → Bagikan → Cetak. Di komputer: Ctrl+P atau ⌘+P.</p></details>
    <p class="print-help" data-invoice-share-status role="status" hidden></p>
    <?php if(!empty($error)): ?><p class="invoice-payment-message error" role="alert"><?=e($error)?></p><?php endif; ?>
    <?php if(isset($_SESSION['flash'])): ?><p class="invoice-payment-message" role="status"><?=e($_SESSION['flash'])?></p><?php unset($_SESSION['flash']); endif; ?>
</div>
<?php endif; ?>
<main class="invoice-paper">
    <header class="nota-header">
        <div class="nota-logo">
            <?php if($b['logo']): ?><img src="<?=e($b['logo'])?>" alt="Logo <?=e($b['name'])?>"><?php else: ?><strong><?=e($b['short_name'])?></strong><?php endif; ?>
        </div>
        <div class="nota-business">
            <h1><?=e($b['name'])?></h1>
            <p class="nota-subtitle"><?=e($b['invoice_heading']??$b['description'])?></p>
            <?php if($b['address']): ?><p><?=e($b['address'])?></p><?php endif; ?>
            <?php if(!empty($b['website'])): ?><p><?=e($b['website'])?></p><?php endif; ?>
            <?php if($b['phone']): ?><p class="nota-phone">Phone/WA : <?=e($b['phone'])?></p><?php endif; ?>
        </div>
        <div class="nota-document">
            <p><?=e($b['city']??'')?><?=!empty($b['city'])?' : ':''?><?=e(human_date($order['issued_on']))?></p>
            <h2>NOTA SERVICE</h2>
        </div>
    </header>
    <div class="nota-meta">
        <span>Tanggal masuk : <strong><?=e(human_date($order['received_date']))?></strong></span>
        <span class="nota-number">No. Nota : <strong><?=e($order['invoice_number'])?></strong></span>
    </div>
    <table class="nota-table nota-intake" aria-label="Data penerimaan servis">
        <colgroup><col style="width:32%"><col style="width:37%"><col style="width:31%"></colgroup>
        <thead><tr><th scope="col">Data Konsumen</th><th scope="col">Data Perangkat</th><th scope="col">Kelengkapan</th></tr></thead>
        <tbody><tr>
            <td data-heading="Data Konsumen">
                <?php
                $customerFields = [
                    'Nama' => $isAdmin && !$pdfLayout ? customer_profile_name($order) : e($order['customer_name']),
                ];
                if (!$extendedAddress) $customerFields['Alamat'] = nl2br(e($order['address']));
                $customerFields['No HP'] = e($order['contact_phone']);
                $renderFields('customer', $customerFields);
                ?>
            </td>
            <td data-heading="Data Perangkat">
                <?php $renderFields('device', [
                    'Nama Barang' => e($order['item_name']),
                    'Merk' => e($order['brand']),
                    'No. Model' => e($order['model']),
                    'Serial Number' => e($order['serial_number'] ?: '-'),
                ]); ?>
            </td>
            <td data-heading="Kelengkapan"><?=e(implode(', ',is_array($accessories)?$accessories:[])?:'-')?></td>
        </tr></tbody>
    </table>
    <?php if ($extendedAddress): ?><section class="nota-notes"><p class="nota-note-line"><span class="nota-note-label"><strong>Alamat</strong><span aria-hidden="true">:</span></span><?=nl2br(e($order['address']))?></p></section><?php endif; ?>
    <table class="nota-table nota-work" aria-label="Status dan biaya servis">
        <colgroup><col style="width:50%"><col style="width:50%"></colgroup>
        <thead><tr><th scope="col">Status</th><th scope="col">Biaya</th></tr></thead>
        <tbody><tr>
            <td data-heading="Status">
                <?php
                $statusFields = [];
                if (!$extendedComplaint) $statusFields['Kerusakan'] = nl2br(e($order['complaint']));
                $statusFields['Pengerjaan di'] = e($order['location']);
                $statusFields['Status servis'] = e($order['status']);
                if (!empty($order['scheduled_at'])) $statusFields['Jadwal booking'] = e(booking_label($order['scheduled_at']));
                $statusFields['Selesai service'] = e(human_date(Orders::isComplete($order) ? $order['completed_date'] : null));
                $statusFields['Garansi sampai'] = e(human_date($warrantyDate));
                $renderFields('status', $statusFields);
                ?>
            </td>
            <td data-heading="Biaya" class="nota-cost-cell">
                <?php $renderFields('cost', ['Jasa dan sparepart' => '-', 'Pengecekan' => '-']); ?>
                <table class="nota-cost-total">
                    <tbody><tr>
                        <th scope="row">Total biaya keseluruhan</th>
                        <td><strong data-testid="total-cost"><?=e(money($order['total_cost']))?></strong></td>
                    </tr></tbody>
                </table>
                <div class="nota-payment"><?=payment_badge($order)?></div>
                <?php if($order['total_cost']===null): ?><p class="nota-unset">Biaya belum ditetapkan oleh admin.</p><?php endif; ?>
            </td>
        </tr></tbody>
    </table>
    <?php if ($extendedComplaint): ?><section class="nota-notes"><p class="nota-note-line"><span class="nota-note-label"><strong>Kerusakan</strong><span aria-hidden="true">:</span></span><?=nl2br(e($order['complaint']))?></p></section><?php endif; ?>
    <?php if(($order['show_invoice_parts']??1) && !empty($invoiceParts)): ?>
    <section class="nota-notes" aria-label="Sparepart yang digunakan">
        <p><strong>Sparepart yang digunakan</strong></p>
        <?php foreach($invoiceParts as $part): ?>
            <p><?=e($part['name'])?><?php if(!empty($order['show_invoice_part_prices'])): ?>
                · <?=e($part['quantity'].' '.$part['unit'])?> · <?=($part['unit_sale_price']??null)===null?'Harga belum tersedia':e(money($part['unit_sale_price']).' / '.$part['unit'])?>
            <?php endif; ?></p>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>
    <section class="nota-notes" aria-label="Catatan servis">
        <p class="nota-note-line"><span class="nota-note-label"><strong>Catatan</strong><span aria-hidden="true">:</span></span><?=nl2br(e($order['notes']?:'-'))?></p>
        <?php if($order['technician_notes']!==''): ?><p class="nota-note-line"><span class="nota-note-label"><strong>Teknisi</strong><span aria-hidden="true">:</span></span><?=nl2br(e($order['technician_notes']))?></p><?php endif; ?>
        <?php if($warrantyDate): ?><p class="nota-warranty" data-testid="warranty-note" data-warranty-status="<?=$warrantyExpired?'expired':'active'?>"><?=$warrantyExpired?'Masa garansi sudah kadaluwarsa.':'Masa garansi layanan tersedia sampai '.e(human_date($warrantyDate)).'.'?></p><?php endif; ?>
    </section>
    <div class="nota-bottom">
        <section class="nota-terms">
            <h3>Syarat dan ketentuan :</h3>
            <?php if(!empty($b['invoice_terms'])): ?><ul><?php foreach($b['invoice_terms'] as $term): ?><li><?=e($term)?></li><?php endforeach; ?></ul><?php else: ?><p><?=e($b['invoice_note'])?></p><?php endif; ?>
        </section>
        <table class="nota-table nota-signatures" aria-label="Tanda tangan penerimaan">
            <thead><tr><th scope="col">Konsumen</th><th scope="col">Pihak bengkel</th></tr></thead>
            <tbody><tr><td><?=e($order['customer_name'])?></td><td><?php if(Orders::signatureVisible($order) && !empty($b['invoice_signature']) && is_file(ROOT.'/'.$b['invoice_signature'])): ?><img class="workshop-signature" data-testid="workshop-signature" src="data:image/png;base64,<?=base64_encode(file_get_contents(ROOT.'/'.$b['invoice_signature']))?>" alt="Tanda tangan pihak bengkel"><?php endif; ?><span><?=e($b['invoice_signatory']?:$b['short_name'])?></span></td></tr></tbody>
        </table>
    </div>
    <footer class="nota-footer">Dokumen ini diterbitkan oleh <?=e($b['name'])?> · <?=e($order['invoice_number'])?></footer>
</main>
</body>
</html>
