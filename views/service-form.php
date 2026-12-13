<?php
$admin=$user['role']==='admin'; $title=$editing?'Edit servis':(!empty($bookingRequested)?'Booking servis':'Servis baru');
$contactOpen=$admin || !empty($error) || empty($data['customer_name']) || empty($data['address']) || empty($data['contact_phone']);
$adminNew=$admin&&!$editing;
$contextLocked=$adminNew&&!empty($lockedCustomer);
$backHref=$editing?url('order',['id'=>$id]):($contextLocked?url('customer',['id'=>$lockedCustomer['id']]):url($admin&&$bookingRequested?'bookings':'dashboard'));
$optionalOpen=$editing || !empty($error) || !empty($data['serial_number']) || !empty($data['notes']) || !empty($data['accessories']);
$useSearchableSelects = true;
require ROOT.'/views/header.php';
?>
<div class="page-heading"><h1><?=e($title)?></h1></div>
<form method="post" class="service-form"><?=csrf()?><input type="hidden" name="submission_key" value="<?=e($data['submission_key']??'')?>"><?php if($editing): ?><input type="hidden" name="revision" value="<?=e($data['revision']??'')?>"><?php endif; ?>
<?php if($contextLocked): ?><input type="hidden" name="customer_id" value="<?=e($lockedCustomer['id'])?>" data-customer-locked><?php endif; ?>
<?php if($bookingAvailable): $showBooking=!empty($bookingRequested)||!empty($data['booking_date'])||!empty($data['booking_time']); ?>
<details class="panel booking-details" <?=$showBooking?'open':''?>>
    <summary><strong>Jadwal booking</strong><?=$bookingRequested?'':'<span>Opsional</span>'?><?=mdi('plus')?></summary>
    <div class="form-grid">
        <?php input_field('booking_date','Tanggal booking',$data,'date',$bookingRequested); input_field('booking_time','Jam booking (WIB)',$data,'time',$bookingRequested); ?>
        <p class="form-note full">Jarak antarbooking minimal 3 jam.</p>
    </div>
</details>
<?php endif; ?>
<section class="panel form-panel"><div class="section-heading"><h2>Perangkat</h2></div><div class="form-grid">
<?php foreach(['item_name'=>['Nama barang',Orders::ITEMS],'brand'=>['Merk',Orders::BRANDS]] as $key=>[$label,$opts]): $value=$data[$key]??''; $custom=is_string($value)&&$value!==''&&!in_array($value,$opts,true); $customValue=$data[$key.'_custom']??($value!=='Lainnya'&&$custom?$value:''); ?>
<label class="field"><span id="<?=e($key)?>-label"><?=e($label)?> <b>*</b></span><select id="<?=e($key)?>" name="<?=e($key)?>" required data-searchable-select="Cari <?=e(strtolower($label))?>" data-custom-select="<?=e($key)?>_custom"><option value="">Pilih…</option><?php foreach($opts as $opt): ?><option <?=$value===$opt?'selected':''?>><?=e($opt)?></option><?php endforeach; ?><option value="Lainnya" <?=$custom?'selected':''?>>Lainnya</option></select></label><label class="field custom-field" data-custom-field="<?=e($key)?>_custom" <?=$custom?'':'hidden'?>><span><?=e($label)?> lainnya <b>*</b></span><input name="<?=e($key)?>_custom" value="<?=e($customValue)?>" maxlength="120" <?=$custom?'required':''?>></label>
<?php endforeach; ?>
<?php input_field('model','Model',$data,'text',true,'maxlength="120"'); ?>
<?php if($bookingRequested): ?>
<div class="field"><span>Pengerjaan di</span><strong>Home Service</strong></div>
<?php else: ?>
<label class="field"><span>Pengerjaan di <b>*</b></span><select name="location" required><?php foreach(['Bengkel','Home Service'] as $v): ?><option <?=($data['location']??'')===$v?'selected':''?>><?=e($v)?></option><?php endforeach; ?></select></label>
<?php endif; ?>
<?php textarea_field('complaint','Kerusakan / keluhan',$data,true); ?>
</div>
<details class="optional-details" <?=$optionalOpen?'open':''?>><summary>Serial, kelengkapan & catatan <span>Opsional</span><?=mdi('plus')?></summary><div class="form-grid">
<?php input_field('serial_number','Serial number',$data,'text',false,'maxlength="150"'); ?>
<fieldset class="field full check-field"><legend>Kelengkapan</legend><div class="checkbox-grid"><?php $selected=$data['accessories']??[]; if(!is_array($selected))$selected=[]; $other=array_values(array_diff(array_filter($selected,'is_string'),Orders::ACCESSORIES)); foreach(array_merge(Orders::ACCESSORIES,['Lainnya']) as $v): ?><label><input type="checkbox" name="accessories[]" value="<?=e($v)?>" <?=in_array($v,$selected,true)||($v==='Lainnya'&&$other)?'checked':''?>> <?=e($v)?></label><?php endforeach; ?></div><input name="accessories_custom" maxlength="200" aria-label="Kelengkapan lainnya" placeholder="Kelengkapan lainnya" value="<?=e($data['accessories_custom']??($other?implode(', ',array_diff($other,['Lainnya'])):''))?>"></fieldset>
<?php textarea_field('notes','Catatan',$data); ?>
</div></details></section>
<details class="panel contact-details" <?=$contactOpen?'open':''?>><summary><strong><?=$admin?'Konsumen':'Kontak Anda'?></strong><?php if(!$admin): ?><span><?=e($data['customer_name']??'')?> · <?=e($data['contact_phone']??'')?></span><?php endif; ?><?=mdi('plus')?></summary><div class="form-grid">
<?php if($adminNew&&!$contextLocked): ?><label class="field full"><span id="customer-picker-label">Pilih konsumen <b>*</b></span><select id="customer-picker" name="customer_id" required data-customer-picker data-searchable-select="Cari nama atau nomor HP"><option value="">Pilih konsumen</option><?php foreach($customers as $c): ?><option data-customer-name="<?=e($c['name'])?>" data-customer-phone="<?=e($c['phone'])?>" data-customer-address="<?=e($c['address'])?>" value="<?=e($c['id'])?>" <?=($data['customer_id']??'')==$c['id']?'selected':''?>><?=e($c['name'].' · '.$c['phone'])?></option><?php endforeach; ?></select><a class="text-link" href="<?=e(url('customer-new'))?>">Tambah konsumen</a></label><?php endif; ?>
<?php input_field('received_date','Tanggal masuk',$data,'date',true); ?>
<?php if($adminNew): ?><div class="selected-customer full" data-customer-preview <?=empty($data['customer_id'])?'hidden':''?>><strong data-contact-name><?=e($data['customer_name']??'')?></strong><span data-contact-phone><?=e($data['contact_phone']??'')?></span><p data-contact-address><?=e($data['address']??'')?></p></div><details class="customer-contact-editor full" data-customer-editor <?=!empty($error)?'open':''?> <?=empty($data['customer_id'])?'hidden':''?>><summary>Ubah data kontak <?=mdi('plus')?></summary><div class="form-grid"><?php endif; ?>
<?php input_field('customer_name','Nama konsumen',$data,'text',!$adminNew,'maxlength="150" autocomplete="name"'); input_field('contact_phone','Nomor HP / WhatsApp',$data,'tel',!$adminNew,'maxlength="25" inputmode="tel" autocomplete="tel"'); textarea_field('address','Alamat',$data,!$adminNew); ?>
<?php if($adminNew): ?></div></details><?php endif; ?>
</div></details>
<?php if($admin): $completionAllowed=Orders::isComplete($data); $completionData=$data; if(!$completionAllowed){$completionData['completed_date']='';$completionData['warranty_date']='';} ?><section class="panel form-panel"><div class="section-heading"><h2>Pengerjaan & biaya</h2></div><div class="form-grid billing-fields"><label class="field"><span>Status servis <b>*</b></span><select name="status" required><?php foreach(Orders::STATUSES as $v): ?><option <?=($data['status']??'Diterima')===$v?'selected':''?>><?=e($v)?></option><?php endforeach; ?></select></label><?php input_field('completed_date','Selesai service',$completionData,'date',$completionAllowed,$completionAllowed?'':'disabled'); input_field('warranty_date','Garansi sampai',$completionData,'date',false,$completionAllowed?'':'disabled'); input_field('total_cost','Total biaya keseluruhan (Rp)',$data,'number',false,'min="0" max="999999999999.99" step="0.01" placeholder="Belum ditetapkan"'); ?>
<?php if($adminNew): ?>
<label class="field"><span>Status pembayaran</span>
    <select name="is_paid" class="payment-select" required>
        <option value="0" <?=empty($data['is_paid'])?'selected':''?>>Belum dibayar</option>
        <option value="1" <?=!empty($data['is_paid'])?'selected':''?>>Sudah dibayar</option>
    </select>
</label>
<?php endif; ?>
<label class="field"><span>Nama sparepart pada nota</span>
    <select name="show_invoice_parts">
        <option value="1" <?=($data['show_invoice_parts']??1)?'selected':''?>>Tampilkan</option>
        <option value="0" <?=($data['show_invoice_parts']??1)?'':'selected'?>>Sembunyikan</option>
    </select>
</label>
<label class="field"><span>Harga jual pada rincian sparepart</span>
    <select name="show_invoice_part_prices">
        <option value="0" <?=empty($data['show_invoice_part_prices'])?'selected':''?>>Sembunyikan</option>
        <option value="1" <?=!empty($data['show_invoice_part_prices'])?'selected':''?>>Tampilkan</option>
    </select>
</label>
<?php textarea_field('technician_notes','Catatan teknisi (terlihat di invoice)',$data); ?><?php if($editing): $signatureComplete=in_array($data['status']??'',['Selesai','Sudah Diambil'],true); ?><div class="signature-setting full" data-signature-setting <?=$signatureComplete?'':'hidden'?>><div><strong>Tanda tangan bengkel</strong><small>Tampilkan pada invoice</small></div><label class="signature-switch"><input type="hidden" name="show_workshop_signature" value="0" <?=$signatureComplete?'':'disabled'?>><input type="checkbox" role="switch" name="show_workshop_signature" value="1" aria-label="Tampilkan tanda tangan bengkel" <?=(int)($data['show_workshop_signature']??1)===1?'checked':''?> <?=$signatureComplete?'':'disabled'?>><span aria-hidden="true"></span></label></div><?php endif; ?></div></section><?php endif; ?>
<div class="form-actions"><button class="button" type="submit"><?=$editing?'Simpan perubahan':'Kirim pengajuan servis'?> <?=mdi('arrow-right')?></button></div></form>
<?php require ROOT.'/views/footer.php'; ?>
