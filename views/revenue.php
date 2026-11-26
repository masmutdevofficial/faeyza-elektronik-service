<?php $title='Pendapatan servis'; require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1></div>
<section class="panel form-panel">
    <form method="get" class="inline-form">
        <input type="hidden" name="page" value="revenue">
        <?php input_field('from','Tanggal mulai',compact('from'),'date',true); input_field('to','Tanggal akhir',compact('to'),'date',true); ?>
        <button class="button secondary" type="submit">Tampilkan</button>
    </form>
    <?php if(!$error): ?>
    <div class="cost-block"><span>Total biaya servis selesai</span><strong data-testid="revenue-total"><?=e(money($revenue[0]['total_amount']??'0'))?></strong><small><?=e($revenue[0]['total_services']??0)?> servis dengan biaya tercatat</small></div>
    <?php endif; ?>
</section>
<?php if($revenue): ?><section class="panel"><div class="table-scroll"><table>
    <thead><tr><th>TANGGAL SELESAI</th><th>SERVIS</th><th>TOTAL BIAYA</th></tr></thead>
    <tbody><?php foreach($revenue as $day): ?><tr><td><?=e(human_date($day['completed_date']))?></td><td><?=e($day['services'])?></td><td><?=e(money($day['amount']))?></td></tr><?php endforeach; ?></tbody>
</table></div></section><?php endif; ?>
<?php require ROOT.'/views/footer.php'; ?>
