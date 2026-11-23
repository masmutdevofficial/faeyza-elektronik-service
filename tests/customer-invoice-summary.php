<?php
// This suite runs through run.php on the isolated testing database.
$syncPhone='081298765501';
$syncUid=Auth::register(['name'=>'Nama Sync Lama','phone'=>$syncPhone,'address'=>'Alamat Sync Lama','password'=>$password]);
$syncOwner=Database::one('SELECT * FROM users WHERE id=?',[$syncUid]);
$syncId=(int)Orders::customer($syncOwner)['id'];
$syncBefore=Orders::summary($admin);
$syncContact=['customer_name'=>'Nama Sync Lama','address'=>'Alamat Sync Lama','contact_phone'=>$syncPhone];
$syncCustomerOrder=Orders::create(fixture($syncContact),$syncOwner);
$syncAdminOrder=Orders::create(fixture($syncContact+['customer_id'=>$syncId,'status'=>'Diterima']),$admin);
$syncFinished=Orders::create(fixture(array_replace($syncContact,['customer_id'=>$syncId,'status'=>'Selesai','completed_date'=>$today,'warranty_date'=>$warranty,'address'=>'Alamat penerimaan khusus','total_cost'=>'150000'])),$admin);
$syncIds=[$syncCustomerOrder,$syncAdminOrder,$syncFinished];
$syncSummary=Orders::summary($admin);
check((int)$syncSummary['new']===(int)$syncBefore['new']+2&&(int)$syncSummary['waiting']===(int)$syncBefore['waiting']+1,'35 servis baru admin dan konsumen masuk Baru, antrean hanya menunggu konfirmasi');
check((int)Orders::summary($syncOwner)['new']===2,'35 ringkasan Baru konsumen dibatasi pada pesanan sendiri');
$syncNewRows=Orders::listing($admin,'Nama Sync Lama','new');
check(array_map('intval',array_column($syncNewRows,'id'))===[$syncAdminOrder,$syncCustomerOrder],'35 filter Baru memuat dua status awal dan mengecualikan Selesai');

Database::query('DELETE FROM login_limits');
$syncAdmin=new HttpClient();$syncAdmin->login('08170002466',$password,true);
$syncClient=new HttpClient();$syncClient->login($syncPhone,$password);
$syncDashboard=$syncAdmin->request('dashboard');
check(str_contains($syncDashboard['body'],'status=new"><p>Baru</p><strong>'.$syncSummary['new'].'</strong>'),'35 kartu Baru menampilkan angka dan tautan filter yang sama');
check(str_contains($syncDashboard['body'],'class="queue-count">'.$syncSummary['waiting'].'</strong>'),'35 jumlah antrean konfirmasi tidak menghitung Diterima');
$syncCardList=$syncAdmin->request('orders','GET',[],['q'=>'Nama Sync Lama','status'=>'new']);
check($syncCardList['code']===200&&str_contains($syncCardList['body'],'value="new" selected')&&str_contains($syncCardList['body'],'>Diterima</span>')&&str_contains($syncCardList['body'],'>Menunggu Konfirmasi</span>')&&!str_contains($syncCardList['body'],'>Selesai</span>'),'35 dropdown dan hasil kartu Baru sesuai');
rejects(fn()=>Orders::changeStatus($syncAdminOrder,['revision'=>Orders::get($syncAdminOrder,$admin)['revision'],'new_status'=>'new'],$admin),'35 Baru berfungsi sebagai filter dan tidak dapat disimpan sebagai status');
Orders::changeStatus($syncAdminOrder,['revision'=>Orders::get($syncAdminOrder,$admin)['revision'],'new_status'=>'Dalam Pengerjaan'],$admin);
check((int)Orders::summary($admin)['new']===(int)$syncSummary['new']-1&&(int)Orders::summary($admin)['working']===(int)$syncSummary['working']&&count(Orders::listing($syncOwner,'','new'))===1,'35 mulai pengerjaan keluar dari Baru dan tetap Dalam proses');

$syncParams=['id'=>$syncId];
$syncEdit=['csrf'=>$syncAdmin->form('customer-edit',$syncParams),'name'=>'Nama Sync Baru','phone'=>$syncPhone,'address'=>'Alamat Sync Baru'];
$syncOldOrders=array_map(fn($id)=>Orders::get($id,$admin),$syncIds);
$syncStale=editData($syncFinished,$admin);
$syncForeignBefore=Orders::get($ob,$admin);
check($syncClient->request('customer-edit','POST',array_replace($syncEdit,['csrf'=>$syncClient->form('dashboard')]),$syncParams)['code']===403,'35 konsumen tidak dapat menyinkronkan invoice lewat endpoint admin');
check($syncAdmin->request('customer-edit','POST',array_replace($syncEdit,['csrf'=>'bad']),$syncParams)['code']===419,'35 perubahan kontak dan sinkronisasi dilindungi CSRF');
$duplicatePhone=Database::one('SELECT phone FROM users WHERE id=?',[$b['id']])['phone'];
check($syncAdmin->request('customer-edit','POST',array_replace($syncEdit,['phone'=>$duplicatePhone]),$syncParams)['code']===422&&Orders::customer($syncOwner)['name']==='Nama Sync Lama'&&Orders::get($syncFinished,$admin)===$syncOldOrders[2],'35 nomor duplikat membatalkan edit profil dan invoice');
check($syncAdmin->request('customer-edit','POST',$syncEdit,$syncParams)['code']===303,'35 edit profil melalui HTTP menyinkronkan seluruh invoice pelanggan');
foreach($syncIds as $i=>$id){
    $updated=Orders::get($id,$admin);$old=$syncOldOrders[$i];
    check($updated['customer_name']==='Nama Sync Baru'&&$updated['address']==='Alamat Sync Baru'&&(int)$updated['revision']===(int)$old['revision']+1,'35 nama dan alamat tersimpan pada invoice '.($i+1));
    unset($updated['customer_name'],$updated['address'],$updated['revision'],$updated['updated_at'],$old['customer_name'],$old['address'],$old['revision'],$old['updated_at']);
    check($updated===$old,'35 rincian selain nama dan alamat tetap sama pada invoice '.($i+1));
    foreach([$syncAdmin,$syncClient] as $session){
        $invoice=$session->request('invoice','GET',[],['id'=>$id]);
        check($invoice['code']===200&&str_contains($invoice['body'],'Nama Sync Baru')&&str_contains($invoice['body'],'Alamat Sync Baru'),'35 invoice menampilkan kontak terbaru kepada pembaca berhak');
    }
}
check(Orders::get($ob,$admin)===$syncForeignBefore&&Orders::get($ob,$syncOwner)===null,'35 invoice konsumen lain tidak berubah dan akses tetap dibatasi');
rejects(fn()=>Orders::update($syncFinished,$syncStale,$admin),'35 tab edit servis lama tidak bisa menimpa data kontak yang baru disinkronkan');

// Simulate an earlier invoice whose contact snapshot differs from the current profile.
Orders::update($syncFinished,editData($syncFinished,$admin,['customer_name'=>'Nama invoice khusus','address'=>'Alamat invoice khusus']),$admin);
check(count(Orders::listing($admin,'Nama Sync Baru',null,1,true))===3,'35 pencarian admin memakai nama profil meski invoice memakai nama berbeda');
$syncSaved=Orders::get($syncFinished,$admin);
check($syncAdmin->request('customer-edit','POST',$syncEdit,$syncParams)['code']===303&&Orders::get($syncFinished,$admin)===$syncSaved,'35 simpan profil tanpa perubahan dan tanpa opsi menjaga kontak khusus invoice');
check($syncAdmin->request('customer-edit','POST',$syncEdit+['sync_invoices'=>'1'],$syncParams)['code']===303&&Orders::get($syncFinished,$admin)['address']==='Alamat Sync Baru'&&Orders::get($syncFinished,$admin)['customer_name']==='Nama Sync Baru','35 opsi penyelarasan memperbaiki invoice lama walau profil telah benar');
RecordDeletion::change('customer',$syncId,true,$admin);
check(Orders::listing($admin,'Nama Sync Baru','new')===[]&&(int)Orders::summary($syncOwner)['new']===0,'35 konsumen arsip dikecualikan dari kartu dan daftar Baru');
RecordDeletion::change('customer',$syncId,false,$admin);
file_put_contents(__DIR__.'/local-customer-invoice-fixtures.json',json_encode(['customer_id'=>$syncId,'orders'=>$syncIds],JSON_THROW_ON_ERROR));
