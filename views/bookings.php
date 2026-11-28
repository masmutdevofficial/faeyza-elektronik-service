<?php $title='Jadwal servis'; require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1><a class="button" href="<?=e(url('service-new',['booking'=>'1']))?>"><?=mdi('plus')?> Booking servis</a></div>
<section class="panel">
    <form class="filter-bar" method="get">
        <input type="hidden" name="page" value="bookings">
        <?php input_field('day','Tanggal booking',['day'=>$day],'date'); ?>
        <button class="button secondary" type="submit">Filter tanggal</button>
        <?php if($day!==null): ?><a class="reset-link" href="<?=e(url('bookings'))?>">Booking mendatang</a><?php endif; ?>
    </form>
    <div class="panel-heading"><h2><?=e($day===null?'Booking mendatang':human_date($day))?></h2></div>
    <?php if(!$bookings): ?><div class="empty"><h3><?=$day===null?'Belum ada booking mendatang':'Belum ada booking pada tanggal ini'?></h3></div><?php else: ?>
    <div class="table-scroll"><table><thead><tr><th>TANGGAL / JAM (WIB)</th><th>SERVIS</th><th>KONSUMEN</th><th>LOKASI</th><th>STATUS</th></tr></thead><tbody>
    <?php foreach($bookings as $booking): ?><tr>
        <td><time datetime="<?=e(str_replace(' ','T',$booking['scheduled_at']).'+07:00')?>"><?=e(booking_label($booking['scheduled_at']))?></time></td>
        <td><a class="table-primary" href="<?=e(url('order',['id'=>$booking['id']]))?>"><?=e($booking['invoice_number'])?></a><small><?=e($booking['item_name'].' '.$booking['model'])?></small><?php if(Orders::canCancelBooking($booking,$user)): ?><a class="status-action" href="<?=e(url('booking-cancel',['id'=>$booking['id']]))?>" aria-label="<?=e('Batalkan booking '.$booking['invoice_number'])?>">Batalkan booking</a><?php endif; ?></td>
        <td><strong><?=customer_profile_name($booking)?></strong><small><?php $contactPhone=$booking['contact_phone']; require ROOT.'/views/contact-actions.php'; ?></small></td>
        <td><?=e($booking['location'])?><?php if($booking['location']==='Home Service'): ?><small class="wrap-cell"><?=e($booking['address'])?></small><?php endif; ?></td>
        <td><div class="status-cell"><?=badge($booking['status'])?><?=status_action($booking,true)?></div></td>
    </tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
    <?php pagination($p,count($bookings),'bookings',$day===null?[]:['day'=>$day]); ?>
</section>
<?php require ROOT.'/views/footer.php'; ?>
