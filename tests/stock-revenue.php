<?php
$netDay='2048-03-15';
$netFixture=fixture(['customer_id'=>Orders::customer($a)['id'],'status'=>'Selesai','received_date'=>$netDay,'completed_date'=>$netDay,'total_cost'=>'150000','is_paid'=>1,'model'=>'Stok Pendapatan QA']);
$netOrder=Orders::create($netFixture,$admin);
$netParams=['id'=>$netOrder];
$netPartData=array_replace(partData('NET-QA'),['name'=>'Kapasitor Pendapatan QA','purchase_price'=>'20000','sale_price'=>'45000']);
$netPart=Inventory::save(null,$netPartData,$admin);
Inventory::receive($netPart,1,'Stok penjualan QA',token(),$admin);
$netAllocation=['csrf'=>$bookingAdmin->form('service-edit',$netParams),'action'=>'allocate','part_id'=>$netPart,'expected'=>'0','quantity'=>'1'];
$netAdded=$bookingAdmin->request('service-edit','POST',$netAllocation,$netParams);
check($netAdded['code']===303&&stock($netPart)===0,'44 alokasi lewat HTTP berhasil dan menghabiskan stok terakhir');
$regularParts=$bookingAdmin->request('parts','GET',[],['q'=>'NET-QA']);
$archiveParts=$bookingAdmin->request('parts','GET',[],['q'=>'NET-QA','archived'=>'1']);
check(!str_contains($regularParts['body'],'Kapasitor Pendapatan QA')&&str_contains($archiveParts['body'],'Kapasitor Pendapatan QA')&&str_contains($archiveParts['body'],'Isi ulang stok'),'44 stok kosong keluar dari daftar aktif dan masuk arsip');
$netInvoice=$bookingClient->request('invoice','GET',[],$netParams);
check($netInvoice['code']===200&&str_contains($netInvoice['body'],'Kapasitor Pendapatan QA')&&str_contains($netInvoice['body'],'Rp150.000')&&!str_contains($netInvoice['body'],'Rp45.000'),'44 invoice pelanggan menampilkan sparepart dan tagihan utuh');
$netPdf=$bookingClient->request('invoice-pdf','GET',[],$netParams);
check($netPdf['code']===200&&str_starts_with($netPdf['body'],'%PDF-'),'44 PDF invoice dengan sparepart berhasil diunduh');
file_put_contents(__DIR__.'/artifacts/stock-revenue-invoice.pdf',$netPdf['body']);
$netSummary=Orders::revenue($admin,$netDay,$netDay)[0];
check($netSummary['total_amount']==='105000.00'&&$netSummary['total_sparepart_sales']==='45000.00','44 pendapatan mengurangi harga jual berdasarkan kuantitas');
$netPage=$bookingAdmin->request('revenue','GET',[],['from'=>$netDay,'to'=>$netDay]);
check($netPage['code']===200&&str_contains($netPage['body'],'Rp105.000')&&str_contains($netPage['body'],'Potongan harga jual sparepart Rp45.000'),'44 laporan admin menampilkan pendapatan servis dan potongan harga jual sparepart');
$editNota=function(array $changes) use($bookingAdmin,$netOrder,$admin,$netParams) {
    $data=editData($netOrder,$admin,$changes);
    $data['csrf']=$bookingAdmin->form('service-edit',$netParams);
    return $bookingAdmin->request('service-edit','POST',$data,$netParams)['code'];
};
foreach ([[0,1],[0,0],[1,1],[1,0]] as [$names,$prices]) {
    check($editNota(['show_invoice_parts'=>$names,'show_invoice_part_prices'=>$prices])===303,'49 admin menyimpan pengaturan nota '.$names.'/'.$prices);
    $body=$bookingClient->request('invoice','GET',[],$netParams)['body'];
    check(str_contains($body,'Kapasitor Pendapatan QA')===(bool)$names && str_contains($body,'Rp45.000')===(bool)($names && $prices)
        && str_contains($body,'Rp150.000') && Orders::revenue($admin,$netDay,$netDay)[0]['total_amount']==='105000.00','49 visibilitas nama/harga terpisah dari tagihan dan pendapatan '.$names.'/'.$prices);
}
$setNotaPayment=function(int $paid) use($bookingAdmin,$netOrder,$admin,$netParams) {
    $revision=Orders::get($netOrder,$admin)['revision'];
    return $bookingAdmin->request('invoice','POST',[
        'csrf'=>$bookingAdmin->form('invoice',$netParams),'revision'=>$revision,'is_paid'=>$paid,
    ],$netParams)['code'];
};
check($setNotaPayment(0)===303 && Orders::revenue($admin,$netDay,$netDay)===[],'49 nota belum dibayar dikeluarkan dari semua total');
$body=$bookingClient->request('invoice','GET',[],$netParams)['body'];
check((bool)preg_match('~data-testid="total-cost"[^<]*>[^<]*</strong></td>\s*</tr></tbody>\s*</table>\s*<div class="nota-payment"><span class="payment-badge payment-unpaid">Belum dibayar~', $body),'49 kotak belum dibayar tampil tepat di bawah total');
check($setNotaPayment(1)===303 && Orders::revenue($admin,$netDay,$netDay)[0]['total_amount']==='105000.00','49 konfirmasi pembayaran mengembalikan nilai neto sekali saja');
$openDay='2048-03-16';
$openOrder=Orders::create(array_replace($netFixture,['submission_key'=>token(),'received_date'=>$openDay,'status'=>'Dalam Pengerjaan']),$admin);
check(Orders::revenue($admin,$openDay,$openDay)[0]['total_amount']==='150000.00','49 pembayaran sebelum servis selesai dihitung sesuai tanggal masuk');
rejects(fn()=>Orders::update($openOrder,editData($openOrder,$admin,['total_cost'=>'']),$admin),'49 nota lunas wajib memiliki nominal');
$oldNumber='INV-20480316-999';
Database::query('UPDATE service_orders SET invoice_number=? WHERE id=?',[$oldNumber,$openOrder]);
Database::query('DELETE FROM schema_migrations WHERE version=?',[9]);
Migrations::apply();
Migrations::apply();
check(Orders::get($openOrder,$admin)['invoice_number']==='NS-20480316-999' && (int)Orders::listing($admin,$oldNumber)[0]['id']===$openOrder,'49 migrasi nomor nota dapat diulang dan nomor lama dapat dicari');
$netPartRevision=Database::one('SELECT revision FROM spare_parts WHERE id=?',[$netPart])['revision'];
Inventory::save($netPart,array_replace($netPartData,['revision'=>$netPartRevision,'purchase_price'=>'30000','sale_price'=>'55000']),$admin);
check(Orders::revenue($admin,$netDay,$netDay)[0]['total_amount']==='105000.00','44 edit harga katalog tidak mengubah harga jual alokasi lama');

$netPartParams=['id'=>$netPart];
$netRestockForm=$bookingAdmin->request('part','GET',[],$netPartParams);
preg_match('/name="operation_key" value="([a-f0-9]+)"/',$netRestockForm['body'],$restockKey);
$netRestock=['csrf'=>$bookingAdmin->form('part',$netPartParams),'action'=>'receive','operation_key'=>$restockKey[1],'quantity'=>'2','part_type'=>'QA'];
check($bookingAdmin->request('part','POST',$netRestock,$netPartParams)['code']===303&&stock($netPart)===2&&str_contains($netRestockForm['body'],'id="restock"'),'44 sparepart arsip dapat diisi ulang langsung');
check(str_contains($bookingAdmin->request('parts','GET',[],['q'=>'NET-QA'])['body'],'Kapasitor Pendapatan QA')&&!str_contains($bookingAdmin->request('parts','GET',[],['q'=>'NET-QA','archived'=>'1'])['body'],'Kapasitor Pendapatan QA'),'44 restock memindahkan sparepart ke daftar aktif');
$moreAllocation=array_replace($netAllocation,['quantity'=>'2','expected'=>'1']);
check($bookingAdmin->request('service-edit','POST',$moreAllocation,$netParams)['code']===303&&stock($netPart)===1&&Orders::revenue($admin,$netDay,$netDay)[0]['total_amount']==='60000.00','44 perubahan kuantitas menggunakan harga jual satuan tersimpan');

$unpricedDate='2048-04-09';
$unpricedOrder=Orders::create(array_replace($netFixture,['submission_key'=>token(),'received_date'=>$unpricedDate,'completed_date'=>$unpricedDate]),$admin);
$unpricedPartData=array_replace(partData('NET-UNKNOWN-QA'),['sale_price'=>'']);
$unpricedPart=Inventory::save(null,$unpricedPartData,$admin);
Inventory::receive($unpricedPart,1,'QA',token(),$admin);
Inventory::allocate($unpricedOrder,$unpricedPart,1,0,$admin);
$pendingRevenue=Orders::revenue($admin,$unpricedDate,$unpricedDate)[0];
check($pendingRevenue['total_amount']===null&&(int)$pendingRevenue['total_pending']===1,'44 harga jual kosong menunda penghitungan meski harga beli terisi');
$pendingRev=Database::one('SELECT revision FROM spare_parts WHERE id=?',[$unpricedPart])['revision'];
Inventory::save($unpricedPart,array_replace($unpricedPartData,['revision'=>$pendingRev,'sale_price'=>'175000']),$admin);
$loss=Orders::revenue($admin,$unpricedDate,$unpricedDate)[0];
check($loss['total_amount']==='-25000.00'&&(int)$loss['total_pending']===0,'44 melengkapi harga jual menghitung selisih negatif');

$legacyDay='2048-05-09';
$legacyOrder=Orders::create(array_replace($netFixture,['submission_key'=>token(),'received_date'=>$legacyDay,'completed_date'=>$legacyDay]),$admin);
$legacyPartData=partData('NET-LEGACY-QA');
$legacyPart=Inventory::save(null,$legacyPartData,$admin);
Inventory::receive($legacyPart,1,'Migrasi harga jual QA',token(),$admin);
Inventory::allocate($legacyOrder,$legacyPart,1,0,$admin);
Database::query('UPDATE service_order_parts SET unit_purchase_price=?,unit_sale_price=NULL WHERE service_order_id=?',['5000',$legacyOrder]);
Database::query('DELETE FROM schema_migrations WHERE version=?',[8]);
Migrations::apply();
$legacyPrices=Database::one('SELECT unit_purchase_price,unit_sale_price FROM service_order_parts WHERE service_order_id=?',[$legacyOrder]);
check($legacyPrices['unit_purchase_price']==='5000.00'&&$legacyPrices['unit_sale_price']==='10000.00'&&Orders::revenue($admin,$legacyDay,$legacyDay)[0]['total_amount']==='140000.00','46 migrasi v8 mengisi harga jual pemakaian lama dan mempertahankan catatan harga beli');
$legacyRevision=Database::one('SELECT revision FROM spare_parts WHERE id=?',[$legacyPart])['revision'];
Inventory::save($legacyPart,array_replace($legacyPartData,['revision'=>$legacyRevision,'sale_price'=>'15000']),$admin);
Migrations::apply();
check(Orders::revenue($admin,$legacyDay,$legacyDay)[0]['total_amount']==='140000.00','46 migrasi ulang mempertahankan harga jual alokasi yang sudah dicatat');
file_put_contents(__DIR__.'/local-stock-revenue-fixtures.json',json_encode(['order'=>$netOrder,'part'=>$netPart,'day'=>$netDay,'sku'=>'NET-QA'],JSON_THROW_ON_ERROR));
