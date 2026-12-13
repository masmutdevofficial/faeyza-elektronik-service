<?php if(!$orders): ?>
<div class="empty"><span><?=mdi('progress-wrench')?></span><h3><?=!empty($q)||!empty($status)?'Servis tidak ditemukan':'Belum ada servis'?></h3><?php if(empty($q)&&empty($status)&&($allowNewService??true)): ?><a class="button" href="<?=e(url('service-new',$newServiceParams??[]))?>"><?=mdi('plus')?> Servis baru</a><?php endif; ?></div>
<?php elseif($user['role']==='customer'): ?>
<div class="service-cards"><?php foreach($orders as $row): ?><article class="service-card"><div class="service-card-top"><span class="device-icon"><?=mdi($row['item_name']==='Laptop'?'laptop':'television')?></span><a class="device-link" href="<?=e(url('order',['id'=>$row['id']]))?>"><h2><?=e($row['item_name'].' '.$row['brand'])?></h2><p><?=e($row['model'])?></p></a><?=badge($row['status'])?></div><div class="service-card-meta"><span><?=e($row['invoice_number'])?></span><time><?=e(human_date($row['received_date']))?></time></div><div class="service-card-bottom"><div><strong><?=e(money($row['total_cost']))?></strong><div><?=payment_badge($row)?></div></div><a aria-label="Lihat Nota Service <?=e($row['invoice_number'])?>" href="<?=e(url('invoice',['id'=>$row['id']]))?>">Nota Service <?=mdi('arrow-right')?></a></div></article><?php endforeach; ?></div>
<?php else: ?>
<div class="table-scroll"><table><thead><tr><th>NO. NOTA / TANGGAL</th><th>PERANGKAT</th><th>KONSUMEN</th><th>STATUS</th><th>TOTAL BIAYA</th><th><span class="sr-only">Aksi</span></th></tr></thead><tbody>
<?php foreach($orders as $row): ?><tr><td><a class="table-primary" href="<?=e(url('order',['id'=>$row['id']]))?>"><?=e($row['invoice_number'])?></a><small><?=e(human_date($row['received_date']))?></small></td><td><strong><?=e($row['item_name'])?></strong><small><?=e($row['brand'].' · '.$row['model'])?></small></td><td><strong><?=customer_profile_name($row)?></strong><small><?php $contactPhone=$row['contact_phone']; require ROOT.'/views/contact-actions.php'; ?></small></td><td><div class="status-cell"><?=badge($row['status'])?><?=status_action($row,true)?></div></td><td class="amount"><?=e(money($row['total_cost']))?><div><?=payment_badge($row)?></div>
    <?php if(in_array($page??'',['orders','invoices'],true)): ?>
        <?php
        $paymentOrder=$row;
        $paymentActionUrl=url($page,['id'=>$row['id'],'q'=>$q,'status'=>$status,'p'=>$p]);
        $paymentButtonClass='payment-list-action';
        require ROOT.'/views/payment-action.php';
        ?>
    <?php endif; ?>
</td><td><a class="row-arrow" aria-label="Lihat Nota Service <?=e($row['invoice_number'])?>" href="<?=e(url(($page??'')==='invoices'?'invoice':'order',['id'=>$row['id']]))?>"><?=mdi('arrow-right')?></a><?php if(($page??'')==='invoices'): ?> <a class="button danger-outline" aria-label="Hapus Nota Service <?=e($row['invoice_number'])?>" href="<?=e(url('invoice-delete',['id'=>$row['id']]))?>"><?=mdi('delete-outline')?> Hapus</a><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
