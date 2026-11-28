<?php $recordLabel=$label; $title='Hapus '.$recordLabel; $backHref=url($kind,['id'=>$record['id']]); require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e(ucfirst($title))?></h1><a class="text-link" href="<?=e(url($kind,['id'=>$record['id']]))?>"><?=mdi('arrow-left')?> Batal</a></div>
<form method="post" class="panel form-panel narrow-form"><?=csrf()?>
<h2><?=e($record['name'])?></h2>
<p class="muted deletion-copy"><?php if($kind==='customer'): ?>Akun, kontak, dan seluruh <?=e($invoiceCount)?> invoice beserta data servis akan dihapus permanen. Tidak bisa dipulihkan.<?php else: ?>Sparepart tidak tersedia untuk penggunaan baru. Stok <?=e($record['stock'].' '.$record['unit'])?> dan histori tetap tersimpan. Data bisa dipulihkan dari filter Dihapus.<?php endif; ?></p>
<?php if($kind==='customer'): ?><p class="muted deletion-copy">Alokasi sparepart pada servis belum selesai dikembalikan ke stok. Pemakaian servis selesai tetap tercatat tanpa tautan invoice.</p><?php endif; ?>
<label class="filter-check deletion-copy"><input type="checkbox" name="confirm" value="1" required> Saya ingin menghapus <?=e($recordLabel)?> ini.</label>
<?php if($kind==='customer'): ?>
    <label class="field deletion-copy"><span>Password admin <b>*</b></span><input type="password" name="current_password" required autocomplete="current-password"></label>
<?php endif; ?>
<button class="button danger" type="submit">Hapus <?=e($recordLabel)?></button>
</form>
<?php require ROOT.'/views/footer.php'; ?>
