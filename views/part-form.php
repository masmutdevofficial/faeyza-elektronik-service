<?php $title=$editing?'Edit sparepart':'Tambah sparepart'; require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1></div>
<form method="post" class="panel form-panel narrow-form">
    <?=csrf()?><input type="hidden" name="revision" value="<?=e($data['revision']??1)?>">
    <div class="form-grid">
        <?php
        input_field('sku','Kode / SKU unik',$data,'text',true,'maxlength="60"');
        input_field('name','Nama sparepart',$data,'text',true,'maxlength="150"');
        input_field('part_type','Tipe sparepart',$data,'text',false,'maxlength="180" placeholder="Contoh: TPA3116D2"');
        ?>
        <label class="field"><span>Kategori sparepart</span>
            <select name="category_id">
                <option value="">Tanpa kategori</option>
                <?php foreach($categories as $category): ?>
                    <option value="<?=e($category['id'])?>" <?=e($data['category_id']??'')===e($category['id'])?'selected':''?>><?=e($category['name'])?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php
        input_field('minimum_stock','Stok minimum',$data,'number',true,'min="0" max="1000000000" step="1"');
        input_field('unit','Satuan',$data,'text',true,'maxlength="30" placeholder="pcs"');
        input_field('purchase_price','Harga beli (Rp, opsional)',$data,'number',false,'min="0" max="999999999999.99" step="0.01"');
        input_field('sale_price','Harga jual (Rp, opsional)',$data,'number',false,'min="0" max="999999999999.99" step="0.01"');
        textarea_field('description','Keterangan sparepart',$data,false,2000);
        ?>
    </div>
    <?php if($editing): ?>
        <p class="form-note">Stok tersedia <?=e($part['stock'])?> <?=e($data['unit'])?>. <a href="<?=e(url('part',['id'=>$id]))?>#stock-adjustment">Sesuaikan stok</a></p>
    <?php else: ?>
        <p class="form-note">Stok awal 0. Tambahkan stok setelah menyimpan.</p>
    <?php endif; ?>
    <div class="form-actions"><button class="button">Simpan sparepart</button></div>
</form>
<?php require ROOT.'/views/footer.php'; ?>
