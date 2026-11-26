<?php $title='Jadwal servis'; require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1><a class="button" href="<?=e(url('service-new',['booking'=>'1']))?>"><?=mdi('plus')?> Booking servis</a></div>
<section class="panel">
    <form class="filter-bar" method="get">
        <input type="hidden" name="page" value="bookings">
        <?php input_field('day','Tanggal',['day'=>$day],'date',true); ?>
        <button class="button secondary" type="submit">Lihat jadwal</button>
    </form>
    <?php if(!$bookings): ?><div class="empty"><h3>Belum ada booking pada tanggal ini</h3></div><?php else: ?>
    <div class="table-scroll"><table><thead><tr><th>JAM (WIB)</th><th>SERVIS</th><th>KONSUMEN</th><th>LOKASI</th><th>STATUS</th></tr></thead><tbody>
    <?php foreach($bookings as $booking): ?><tr>
        <td><?=e(substr($booking['scheduled_at'],11,5))?></td>
        <td><a class="table-primary" href="<?=e(url('order',['id'=>$booking['id']]))?>"><?=e($booking['invoice_number'])?></a><small><?=e($booking['item_name'].' '.$booking['model'])?></small></td>
        <td><?=e($booking['customer_name'])?><?php $contactPhone=$booking['contact_phone']; require ROOT.'/views/contact-actions.php'; ?></td>
        <td><?=e($booking['location'])?><?php if($booking['location']==='Home Service'): ?><small class="wrap-cell"><?=e($booking['address'])?></small><?php endif; ?></td>
        <td><?=badge($booking['status'])?></td>
    </tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>
<?php require ROOT.'/views/footer.php'; ?>
