<?php $title=$page==='invoices'?'Nota Service':($user['role']==='admin'?'Servis':'Servis Anda'); $useSearchableSelects = true; require ROOT.'/views/header.php'; $admin=$user['role']==='admin'; ?>
<div class="page-heading"><h1><?=e($title)?></h1><a class="button" href="<?=e(url('service-new'))?>"><?=mdi('plus')?> Servis baru</a></div>
<section class="<?=$admin?'panel':'customer-orders'?>">
    <form class="filter-bar" method="get">
        <input type="hidden" name="page" value="<?=e($page)?>">
        <label class="search-field">
            <span class="sr-only"><?=$admin?'Cari No. Nota, jenis barang, nama, atau nomor HP':'Cari No. Nota atau jenis barang'?></span>
            <input name="q" value="<?=e($q)?>" placeholder="<?=$admin?'No. Nota, jenis barang, nama, atau HP':'No. Nota atau jenis barang'?>" maxlength="150">
        </label>
        <label>
            <span class="sr-only" id="status-filter-label">Filter status</span>
            <select id="status-filter" name="status" data-status-filter data-searchable-select="Cari status servis">
                <option value="">Semua status</option>
                <optgroup label="Ringkasan">
                    <?php foreach (['new'=>'Baru','working'=>'Dalam proses','done'=>'Selesai & Sudah Diambil',Orders::WARRANTY_FILTER=>'Bergaransi'] as $group=>$label): ?>
                        <option value="<?=e($group)?>" <?=$status===$group?'selected':''?>><?=e($label)?></option>
                    <?php endforeach; ?>
                </optgroup>
                <optgroup label="Status servis">
                    <?php foreach (Orders::STATUSES as $v): ?>
                        <option <?=$status===$v?'selected':''?>><?=e($v)?></option>
                    <?php endforeach; ?>
                </optgroup>
            </select>
        </label>
        <button class="button secondary"><?=mdi('magnify')?> Cari</button>
        <?php if ($q!=='' || $status!==''): ?><a class="reset-link" href="<?=e(url($page))?>">Reset</a><?php endif; ?>
    </form>
    <?php require ROOT.'/views/order-table.php'; ?>
    <?php pagination($p,count($orders),$page,['q'=>$q,'status'=>$status]); ?>
</section>
<?php require ROOT.'/views/footer.php'; ?>
