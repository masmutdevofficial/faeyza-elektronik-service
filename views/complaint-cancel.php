<?php $title='Batalkan Komplain'; $backHref=url('order',['id'=>$complaint['service_order_id']]); require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1><a class="text-link" href="<?=e($backHref)?>">Detail servis</a></div>
<section class="panel form-panel narrow-form">
    <h2><?=e($complaint['invoice_number'])?></h2>
    <p class="deletion-copy wrap-cell"><?=nl2br(e($complaint['reason']))?></p>
    <?php if ($complaint['status']==='pending'): ?>
        <form method="post">
            <?=csrf()?>
            <label class="filter-check deletion-copy">
                <input type="checkbox" name="confirm" value="1" required> Saya ingin membatalkan pengajuan komplain ini.
            </label>
            <button class="button danger" type="submit"><?=e($title)?></button>
        </form>
    <?php endif; ?>
</section>
<?php require ROOT.'/views/footer.php'; ?>
