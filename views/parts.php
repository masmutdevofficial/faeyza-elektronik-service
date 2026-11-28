<?php
$title='Sparepart';
$viewParams=$deleted?['deleted'=>'1']:($archived?['archived'=>'1']:[]);
require ROOT.'/views/header.php';
?>
<div class="page-heading">
    <h1>Sparepart</h1>
    <a class="button" href="<?=e(url('part-new'))?>"><?=mdi('plus')?> Tambah sparepart</a>
</div>
<section class="panel">
    <div class="panel-heading">
        <nav class="button-group" aria-label="Daftar sparepart">
            <?php foreach([['Stok aktif',[],!$archived&&!$deleted],['Arsip stok',['archived'=>'1'],$archived],['Dihapus',['deleted'=>'1'],$deleted]] as [$label,$params,$current]): ?>
            <a class="button <?=$current?'':'secondary'?>" <?=$current?'aria-current="page"':''?> href="<?=e(url('parts',$params+['q'=>$q]))?>"><?=e($label)?></a>
            <?php endforeach; ?>
        </nav>
    </div>
    <form class="filter-bar" method="get">
        <input type="hidden" name="page" value="parts">
        <?php foreach($viewParams as $key=>$value): ?><input type="hidden" name="<?=e($key)?>" value="<?=e($value)?>"><?php endforeach; ?>
        <label class="search-field"><span class="sr-only">Cari sparepart</span><input name="q" value="<?=e($q)?>" maxlength="150" placeholder="Cari SKU, nama, tipe, atau keterangan…"></label>
        <?php if(!$viewParams): ?><label class="filter-check"><input type="checkbox" name="low" value="1" <?=$low?'checked':''?>> Stok menipis</label><?php endif; ?>
        <button class="button secondary"><?=mdi('magnify')?> Cari</button>
        <a class="reset-link" href="<?=e(url('parts',$viewParams))?>">Reset</a>
    </form>
    <?php if(!$parts): ?>
    <div class="empty"><span><?=mdi('package-variant-closed')?></span><h3><?=$archived?'Tidak ada sparepart di arsip stok':'Sparepart tidak ditemukan'?></h3></div>
    <?php else: ?>
    <div class="table-scroll"><table>
        <thead><tr><th>SKU / NAMA</th><th>STOK</th><th scope="col">KETERANGAN</th><th>MINIMUM</th><th>HARGA BELI</th><th>HARGA JUAL</th><th></th></tr></thead>
        <tbody>
        <?php foreach($parts as $part): $partUrl=url('part',['id'=>$part['id']]); ?>
        <tr>
            <td>
                <a class="table-primary" href="<?=e($partUrl)?>"><?=e($part['name'])?></a>
                <small><?=e($part['sku'])?><?php if($part['part_type']!==''): ?> · <?=e($part['part_type'])?><?php endif; ?></small>
                <?php if($archived): ?><a class="status-action" href="<?=e($partUrl)?>#restock">Isi ulang stok</a><?php endif; ?>
            </td>
            <td><strong><?=e($part['stock'].' '.$part['unit'])?></strong><?php if((int)$part['stock']===0): ?><small class="stock-low">Stok habis</small><?php elseif($part['stock']<=$part['minimum_stock']): ?><small class="stock-low">Stok menipis</small><?php endif; ?></td>
            <td class="wrap-cell"><?=nl2br(e($part['description'] === '' ? '—' : $part['description']))?></td><td><?=e($part['minimum_stock'])?></td>
            <td><?=e(money($part['purchase_price']))?></td>
            <td><?=e(money($part['sale_price']))?></td>
            <td><a class="row-arrow" aria-label="Detail <?=e($part['name'])?>" href="<?=e($partUrl)?>"><?=mdi('arrow-top-right')?></a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
    <?php pagination($p,count($parts),'parts',$viewParams+['q'=>$q,'low'=>$low?'1':'0']); ?>
</section>
<?php require ROOT.'/views/footer.php'; ?>
