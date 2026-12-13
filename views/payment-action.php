<?php
$nextPayment=empty($paymentOrder['is_paid'])?1:0;
$paymentActionLabel=$nextPayment?'Tandai sudah dibayar':'Tandai belum dibayar';
?>
<form method="post" action="<?=e($paymentActionUrl)?>">
    <?=csrf()?>
    <input type="hidden" name="revision" value="<?=e($paymentOrder['revision'])?>">
    <input type="hidden" name="is_paid" value="<?=$nextPayment?>">
    <button type="submit" class="<?=e($paymentButtonClass)?>" aria-label="<?=e($paymentActionLabel.' untuk '.$paymentOrder['invoice_number'])?>">
        <?=e($paymentActionLabel)?>
    </button>
</form>
