<?php
$title = 'Detail servis';
$unallocated = array_filter($available, fn ($part) => (int)$part['allocated'] === 0);
$canAddPart = $user['role'] === 'admin' && $unallocated && $order['status'] !== 'Dibatalkan';
$activeCustomerWarranty = $user['role'] === 'customer' && Orders::hasActiveWarranty($order);
$pendingComplaint = $activeCustomerWarranty && in_array('pending',array_column($complaints,'status'),true);
$canSubmitComplaint = $activeCustomerWarranty && !$pendingComplaint;
$useSearchableSelects = $canAddPart;
require ROOT.'/views/header.php';
?>
<?php if($page==='success' && (empty($order['scheduled_at']) || $order['status']!=='Dibatalkan')): ?><div class="success-receipt" role="status"><span><?=mdi('check-circle-outline')?></span><div><h2><?=empty($order['scheduled_at'])?'Servis terkirim':'Booking tersimpan'?></h2><p>No. Nota Anda: <strong><?=e($order['invoice_number'])?></strong></p></div></div><?php endif; ?>
<div class="page-heading">
    <div>
        <h1 class="invoice-title"><?=e($order['invoice_number'])?></h1>
        <p class="muted">Diterbitkan <?=e(human_date($order['issued_on']))?> · <?=e($order['location'])?></p>
    </div>
    <div class="button-group">
        <?php if ($user['role']==='admin'): ?>
            <?=status_action($order)?>
            <a class="button secondary" href="<?=e(url('service-edit',['id'=>$order['id']]))?>">Edit servis</a>
        <?php elseif ($canSubmitComplaint): ?>
            <a class="button secondary" href="<?=e(url('complaint-new',['id'=>$order['id']]))?>">Ajukan Komplain</a>
        <?php endif; ?>
        <a class="button" href="<?=e(url('invoice',['id'=>$order['id']]))?>">Cetak Nota Service <?=mdi('arrow-top-right')?></a>
    </div>
</div>
<?php if(!empty($order['scheduled_at'])): ?>
<p class="notice"><strong><?=$order['status']==='Dibatalkan'?'Jadwal yang dibatalkan':'Jadwal booking'?></strong> <?=e(booking_label($order['scheduled_at']))?><?php if($user['role']==='admin'): ?> · <a class="text-link" href="<?=e(url('bookings',['day'=>substr($order['scheduled_at'],0,10)]))?>">Lihat agenda</a><?php endif; ?></p>
<?php if(Orders::canCancelBooking($order,$user)): ?><p><a class="button danger-outline" href="<?=e(url('booking-cancel',['id'=>$order['id']]))?>">Batalkan booking</a></p><?php endif; ?>
<?php endif; ?>
<div class="detail-grid"><section class="panel detail-panel"><div class="panel-heading"><h2>Perangkat & konsumen</h2><?=badge($order['status'])?></div><div class="detail-device"><span><?=mdi('television')?></span><div><h2><?=e($order['item_name'])?></h2><p><?=e($order['brand'].' · '.$order['model'])?></p></div></div><dl class="detail-list"><?php foreach(['Nama barang'=>$order['item_name'],'Merek'=>$order['brand'],'Model'=>$order['model'],'Nama konsumen'=>$order['customer_name'],'Nomor HP'=>$order['contact_phone'],'Alamat'=>$order['address'],'Tanggal masuk'=>human_date($order['received_date']),'Serial number'=>$order['serial_number']?:'-','Kelengkapan'=>implode(', ',json_decode($order['accessories'],true))?:'-','Keluhan / kerusakan'=>$order['complaint'],'Catatan konsumen'=>$order['notes']?:'-','Catatan teknisi'=>$order['technician_notes']?:'-'] as $label=>$value): ?><div><dt><?=e($label)?></dt><dd><?php if($label==='Nama konsumen' && $user['role']==='admin'): ?><?=customer_profile_name($order)?><?php elseif($label==='Nomor HP' && $user['role']==='admin'): $contactPhone=$value; require ROOT.'/views/contact-actions.php'; else: ?><?=nl2br(e($value))?><?php endif; ?></dd></div><?php endforeach; ?></dl></section><aside><section class="panel summary-panel"><h3>Pengerjaan</h3><dl class="detail-list"><div><dt>Selesai service</dt><dd><?=e(human_date(Orders::isComplete($order)?$order['completed_date']:null))?></dd></div><div><dt>Garansi sampai</dt><dd><?=e(human_date(Orders::isComplete($order)?$order['warranty_date']:null))?></dd></div></dl><div class="cost-block"><span>Total biaya</span><strong data-testid="total-cost"><?=e(money($order['total_cost']))?></strong><div><?=payment_badge($order)?></div><small><?=$order['total_cost']===null?'Belum ditetapkan':''?></small></div></section></aside></div>
<?php if($user['role']==='admin'): ?><section class="panel form-panel" id="service-parts"><div class="section-heading"><span><?=mdi('package-variant-closed')?></span><div><h2>Penggunaan sparepart</h2><p>Isi 0 untuk mengembalikan stok.</p></div></div>
<?php if($order['status']==='Dibatalkan'): ?><div class="notice">Servis dibatalkan. Seluruh alokasi aktif telah dikembalikan. Ubah status servis untuk memakai sparepart kembali.</div><?php endif; ?>
<?php if($parts): ?><div class="allocation-list"><?php foreach($parts as $part): ?><form method="post" action="<?=e(url('service-edit',['id'=>$order['id']]))?>" class="allocation-row"><?=csrf()?><input type="hidden" name="action" value="allocate"><input type="hidden" name="part_id" value="<?=e($part['spare_part_id'])?>"><input type="hidden" name="expected" value="<?=e($part['quantity'])?>"><div><strong><?=e($part['name'])?></strong><?php if($part['deleted_at']!==null): ?><small class="stock-low">Dihapus · hanya pengembalian stok</small><?php endif; ?><small><?=e($part['sku'])?> · Tersedia <?=e($part['stock'].' '.$part['unit'])?></small><?php if((int)$part['quantity']>0): ?><small>Harga jual per <?=e($part['unit'])?> · <?=e(money($part['unit_sale_price']??null))?><?php if(($part['unit_sale_price']??null)===null): ?> · <a href="<?=e(url('part',['id'=>$part['spare_part_id']]))?>">Lengkapi harga jual</a><?php endif; ?></small><?php endif; ?></div><label class="field"><span>Jumlah (<?=e($part['unit'])?>)</span><input type="number" name="quantity" min="0" max="<?=e($part['deleted_at']!==null?$part['quantity']:1000000000)?>" step="1" value="<?=e($part['quantity'])?>" required></label><button class="button secondary" <?=$order['status']==='Dibatalkan'?'disabled':''?>>Simpan jumlah</button></form><?php endforeach; ?></div><?php endif; ?>
<?php if ($canAddPart): ?><form method="post" action="<?=e(url('service-edit',['id'=>$order['id']]))?>" class="inline-form"><?=csrf()?><input type="hidden" name="action" value="allocate"><input type="hidden" name="expected" value="0"><label class="field grow"><span id="sparepart-picker-label">Tambahkan sparepart</span><select id="sparepart-picker" name="part_id" required data-searchable-select="Cari nama atau SKU sparepart"><option value="">Pilih komponen</option><?php foreach($unallocated as $part): ?><option value="<?=e($part['id'])?>"><?=e($part['sku'].' · '.$part['name'].' — stok '.$part['stock'].' '.$part['unit'])?></option><?php endforeach; ?></select></label><label class="field quantity-field"><span>Jumlah</span><input name="quantity" type="number" min="1" max="1000000000" required value="1"></label><button class="button">Gunakan sparepart</button></form><?php elseif(!$available): ?><p class="muted">Belum ada sparepart. <a href="<?=e(url('part-new'))?>">Tambah sparepart</a> terlebih dahulu.</p><?php endif; ?></section><?php endif; ?>
<?php if ($user['role']==='customer' && $complaints): ?>
<section class="panel">
    <div class="panel-heading"><h2>Komplain garansi</h2></div>
    <?php if ($pendingComplaint): ?>
        <p class="notice">Pengajuan baru tersedia setelah komplain yang menunggu persetujuan diputuskan atau dibatalkan.</p>
    <?php endif; ?>
    <div class="table-scroll"><table>
        <thead><tr><th>TANGGAL PENGAJUAN</th><th>ALASAN KOMPLAIN</th><th>STATUS</th></tr></thead>
        <tbody>
        <?php foreach ($complaints as $complaint): ?>
            <tr>
                <td><?=e(booking_label($complaint['created_at']))?></td>
                <td class="wrap-cell"><?=nl2br(e($complaint['reason']))?></td>
                <td>
                    <?=badge(ServiceComplaints::STATUSES[$complaint['status']])?>
                    <?php if ($complaint['status']==='pending'): ?>
                        <div><a class="button danger-outline" href="<?=e(url('complaint-cancel',['id'=>$complaint['id']]))?>">Batalkan Komplain</a></div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>
<?php require ROOT.'/views/footer.php'; ?>
