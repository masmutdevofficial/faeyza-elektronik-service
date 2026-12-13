<?php $title='Kategori sparepart'; require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1></div>
<form method="post" class="panel form-panel narrow-form">
    <?=csrf()?>
    <div class="section-heading"><h2><?=$category?'Edit kategori':'Tambah kategori'?></h2></div>
    <?php input_field('name','Nama kategori',$data+($category??[]),'text',true,'maxlength="120"'); ?>
    <div class="form-actions">
        <button class="button" type="submit"><?=$category?'Simpan perubahan':'Tambah kategori'?></button>
        <?php if($category): ?><a class="text-link" href="<?=e(url('part-categories'))?>">Batal edit</a><?php endif; ?>
    </div>
</form>
<?php if($category): ?>
    <form method="post" class="panel form-panel narrow-form">
        <?=csrf()?><input type="hidden" name="action" value="delete">
        <div class="section-heading"><h2>Hapus kategori <?=e($category['name'])?></h2></div>
        <label class="filter-check"><input type="checkbox" name="confirm" value="1" required> Hapus kategori ini. Sparepart terkait akan menjadi tanpa kategori.</label>
        <div class="form-actions"><button class="button danger-outline" type="submit">Hapus kategori</button></div>
    </form>
<?php endif; ?>
<section class="panel narrow-form">
    <div class="panel-heading"><h2>Daftar kategori</h2></div>
    <?php if(!$categories): ?>
        <div class="empty"><h3>Belum ada kategori sparepart</h3></div>
    <?php else: ?>
        <div class="table-scroll"><table>
            <thead><tr><th scope="col">NAMA KATEGORI</th><th scope="col">AKSI</th></tr></thead>
            <tbody>
            <?php foreach($categories as $row): ?>
                <tr><td class="wrap-cell"><?=e($row['name'])?></td><td><a class="button secondary" href="<?=e(url('part-categories',['id'=>$row['id']]))?>">Kelola <span class="sr-only"><?=e($row['name'])?></span></a></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php require ROOT.'/views/footer.php'; ?>
