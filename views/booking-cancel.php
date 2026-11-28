<?php $title='Batalkan booking'; $backHref=url('order',['id'=>$order['id']]); require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1><a class="text-link" href="<?=e(url('order',['id'=>$order['id']]))?>"><?=mdi('arrow-left')?> Detail servis</a></div>
<section class="panel form-panel narrow-form">
    <h2><?=e($order['invoice_number'])?></h2>
    <p><?=e($order['item_name'].' · '.booking_label($order['scheduled_at']))?></p>
    <?php if($canCancel): ?>
    <form method="post">
        <?=csrf()?>
        <input type="hidden" name="revision" value="<?=e($order['revision'])?>">
        <label class="filter-check deletion-copy"><input type="checkbox" name="confirm" value="1" required> Saya ingin membatalkan booking ini.</label>
        <button class="button danger" type="submit">Batalkan booking</button>
    </form>
    <?php endif; ?>
</section>
<?php require ROOT.'/views/footer.php'; ?>
