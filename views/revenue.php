<?php $title='Pendapatan servis'; require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1></div>
<section class="panel form-panel">
    <form method="get" class="inline-form">
        <input type="hidden" name="page" value="revenue">
        <?php input_field('from','Tanggal mulai',compact('from'),'date',true); input_field('to','Tanggal akhir',compact('to'),'date',true); ?>
        <button class="button secondary" type="submit">Tampilkan</button>
    </form>
    <p class="muted">Nota yang sudah dibayar masuk sesuai tanggal selesai servis, atau tanggal masuk jika servis belum selesai.</p>
    <?php if(!$error): ?>
    <div class="cost-block">
        <span>Pendapatan servis setelah potongan sparepart</span>
        <strong data-testid="revenue-total"><?=e(money($revenue?$revenue[0]['total_amount']:'0'))?></strong>
        <small><?=e($revenue[0]['total_services']??0)?> servis sudah dibayar · Potongan harga jual sparepart <?=e(money($revenue[0]['total_sparepart_sales']??'0'))?></small>
        <?php if(!empty($revenue[0]['total_pending'])): ?><p><?=e($revenue[0]['total_pending'])?> servis belum dihitung karena harga jual sparepart belum lengkap.</p><?php endif; ?>
    </div>
    <?php endif; ?>
</section>
<?php if(!$error):
    $months=new DatePeriod(
        new DateTimeImmutable(substr($from,0,7).'-01'),
        new DateInterval('P1M'),
        (new DateTimeImmutable(substr($to,0,7).'-01'))->modify('+1 month')
    );
    $byMonth=array_column($revenue,null,'revenue_month');
    $monthNames=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
?>
<section class="panel">
    <div class="panel-heading"><h2>Pendapatan per bulan</h2></div>
    <div class="table-scroll"><table class="revenue-table">
        <thead><tr><th scope="col">Bulan</th><th scope="col">Servis</th><th scope="col">Pendapatan</th></tr></thead>
        <tbody>
        <?php foreach($months as $month):
            $key=$month->format('Y-m');
            $monthly=$byMonth[$key]??[];
            $label=$monthNames[(int)$month->format('n')-1].' '.$month->format('Y');
        ?>
        <tr><td><time datetime="<?=e($key)?>"><?=e($label)?></time></td><td><?=e($monthly['services']??0)?></td><td class="amount"><?=e(money($monthly?$monthly['amount']:'0'))?><?php if(!empty($monthly['pending'])): ?><small><?=e($monthly['pending'])?> belum dihitung</small><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>
<?php require ROOT.'/views/footer.php'; ?>
