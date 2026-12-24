<?php $title='Hapus Komplain'; $backHref=url('complaints',['p'=>$p]); require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1><a class="text-link" href="<?=e($backHref)?>">Batal</a></div>
<form method="post" class="panel form-panel narrow-form">
    <?=csrf()?>
    <h2><?=e($complaint['invoice_number'])?></h2>
    <p><?=e($complaint['customer_name'])?></p>
    <p class="deletion-copy wrap-cell"><?=nl2br(e($complaint['reason']))?></p>
    <label class="filter-check deletion-copy">
        <input type="checkbox" name="confirm" value="1" required> Hapus pengajuan ini secara permanen.
    </label>
    <button class="button danger" type="submit">Hapus Komplain</button>
</form>
<?php require ROOT.'/views/footer.php'; ?>
