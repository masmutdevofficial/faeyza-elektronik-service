<?php
$title='Ajukan Komplain';
$backHref=url('order',['id'=>$order['id']]);
require ROOT.'/views/header.php';
?>
<div class="page-heading"><div><h1><?=e($title)?></h1><p><?=e($order['invoice_number'].' · '.$order['item_name'])?></p></div></div>
<?php if ($canSubmit): ?>
<form class="panel form-panel narrow-form" method="post" action="<?=e(url('complaint-new',['id'=>$order['id']]))?>">
    <?=csrf()?>
    <input type="hidden" name="submission_key" value="<?=e($submissionKey)?>">
    <p class="muted">Garansi berlaku sampai <?=e(human_date($order['warranty_date']))?>.</p>
    <?php textarea_field('reason','Alasan komplain',$data,true,ServiceComplaints::REASON_LIMIT); ?>
    <div class="button-group">
        <button class="button" type="submit">Kirim komplain</button>
        <a class="button secondary" href="<?=e($backHref)?>">Batal</a>
    </div>
</form>
<?php endif; ?>
<?php require ROOT.'/views/footer.php'; ?>
