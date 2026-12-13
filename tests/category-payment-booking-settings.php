<?php
$categoryPage='part-categories';
$categoryCsrf=$bookingAdmin->form($categoryPage);
$createCategory=['csrf'=>$categoryCsrf,'name'=>'Modul Uji Kategori'];
check($bookingAdmin->request($categoryPage,'POST',$createCategory)['code']===303,'kategori sparepart dapat dibuat dari menu admin');
check($bookingAdmin->request($categoryPage,'POST',$createCategory)['code']===422,'kategori duplikat ditolak');
$categoryId=Database::one('SELECT id FROM spare_part_categories WHERE name=?',[$createCategory['name']])['id'];
$categoryParams=['id'=>$categoryId];
$renameCategory=['csrf'=>$categoryCsrf,'name'=>'Modul Daya Uji'];
check($bookingAdmin->request($categoryPage,'POST',$renameCategory,$categoryParams)['code']===303,'kategori sparepart dapat diganti namanya');
check($bookingClient->request($categoryPage)['code']===403,'konsumen tidak dapat membuka pengelolaan kategori');

$categorizedPart=partData('CATEGORY-QA')+['category_id'=>$categoryId,'csrf'=>$categoryCsrf];
check($bookingAdmin->request('part-new','POST',$categorizedPart)['code']===303,'form tambah sparepart menerima kategori');
$categorizedRow=Database::one('SELECT id,category_id,revision FROM spare_parts WHERE sku=?',[$categorizedPart['sku']]);
$categoryPartParams=['id'=>$categorizedRow['id']];
$categoryList=$bookingAdmin->request('parts','GET',[],['archived'=>'1','category_id'=>$categoryId]);
check((int)$categorizedRow['category_id']===(int)$categoryId
    && str_contains($categoryList['body'],'Kapasitor CATEGORY-QA')
    && !str_contains($categoryList['body'],'Kapasitor NET-QA')
    && str_contains($bookingAdmin->request('part','GET',[],$categoryPartParams)['body'],'Modul Daya Uji'),'kategori tersimpan, tampil pada detail, dan memfilter arsip stok');
$categoryEdit=['csrf'=>$categoryCsrf,'revision'=>$categorizedRow['revision'],'category_id'=>'']+$categorizedPart;
check($bookingAdmin->request('part-edit','POST',$categoryEdit,$categoryPartParams)['code']===303
    && Database::one('SELECT category_id FROM spare_parts WHERE id=?',[$categorizedRow['id']])['category_id']===null,'kategori sparepart dapat dikosongkan melalui edit');
$categoryEdit['revision']++;
$categoryEdit['category_id']=$categoryId;
check($bookingAdmin->request('part-edit','POST',$categoryEdit,$categoryPartParams)['code']===303,'kategori dapat dipasang kembali melalui edit');
$deleteCategory=['csrf'=>$categoryCsrf,'action'=>'delete'];
check($bookingAdmin->request($categoryPage,'POST',$deleteCategory,$categoryParams)['code']===422,'penghapusan kategori memerlukan konfirmasi');
check($bookingAdmin->request($categoryPage,'POST',$deleteCategory+['confirm'=>'1'],$categoryParams)['code']===303
    && Database::one('SELECT category_id FROM spare_parts WHERE id=?',[$categorizedRow['id']])===['category_id'=>null],'hapus kategori melepas relasi dan menjaga sparepart');

$payable=Orders::create(fixture(['customer_id'=>Orders::customer($a)['id'],'status'=>'Diterima','total_cost'=>'50000']),$admin);
$payableOrder=Orders::get($payable,$admin);
$payableDetails=['id'=>$payable];
$payableList=['id'=>$payable,'q'=>$payableOrder['invoice_number'],'status'=>'Diterima','p'=>1];
$paymentPost=['csrf'=>$categoryCsrf,'revision'=>$payableOrder['revision'],'is_paid'=>'1'];
$paymentListResponse=$bookingAdmin->request('invoices','GET',[],$payableList);
check(str_contains($paymentListResponse['body'],'Tandai sudah dibayar')
    && !str_contains($bookingAdmin->request('service-edit','GET',[],$payableDetails)['body'],'name="is_paid"'),'pengaturan pembayaran tersedia di daftar nota tanpa membuka edit servis');
$paidResponse=$bookingAdmin->request('invoices','POST',$paymentPost,$payableList);
$paidOrder=Orders::get($payable,$admin);
check($paidResponse['code']===303 && str_contains($paidResponse['headers'],'status=Diterima')
    && (int)$paidOrder['is_paid']===1 && $paidOrder['status']===$payableOrder['status']
    && $paidOrder['total_cost']===$payableOrder['total_cost'],'tandai dibayar dari daftar nota, pertahankan filter dan data servis');
$undoPayment=['csrf'=>$categoryCsrf,'revision'=>$paidOrder['revision'],'is_paid'=>'0'];
check($bookingAdmin->request('invoice','POST',['revision'=>$payableOrder['revision']]+$undoPayment,$payableDetails)['code']===422
    && (int)Orders::get($payable,$admin)['is_paid']===1,'perubahan pembayaran dari revisi lama ditolak');
check($bookingClient->request('invoice','POST',['csrf'=>$bookingClient->form('orders')]+$undoPayment,$payableDetails)['code']===403,'konsumen tidak dapat mengubah pembayaran');
check(str_contains($bookingAdmin->request('invoice','GET',[],$payableDetails)['body'],'Tandai belum dibayar')
    && $bookingAdmin->request('invoice','POST',$undoPayment,$payableDetails)['code']===303
    && str_contains($bookingClient->request('invoice','GET',[],$payableDetails)['body'],'payment-unpaid'),'tandai belum dibayar dari detail nota dan tampil ke konsumen');
$withoutCost=Orders::create(fixture(),$a);
check($bookingAdmin->request('invoice','POST',['revision'=>1]+$paymentPost,['id'=>$withoutCost])['code']===422,'nota tanpa total biaya tidak dapat ditandai dibayar');

$servicePaymentPage=$bookingAdmin->request('orders','GET',[],$payableList);
check($servicePaymentPage['code']===200
    && str_contains($servicePaymentPage['body'],'name="is_paid" value="1"')
    && str_contains($servicePaymentPage['body'],'page=orders&amp;id='.$payable)
    && str_contains($servicePaymentPage['body'],'Tandai sudah dibayar'),'aksi pembayaran tersedia pada daftar Servis');
$servicePayment=['csrf'=>$categoryCsrf,'revision'=>Orders::get($payable,$admin)['revision'],'is_paid'=>'1'];
$servicePaidResponse=$bookingAdmin->request('orders','POST',$servicePayment,$payableList);
$servicePaid=Orders::get($payable,$admin);
check($servicePaidResponse['code']===303
    && str_contains($servicePaidResponse['headers'],'page=orders&q='.rawurlencode($payableOrder['invoice_number']).'&status=Diterima&p=1')
    && (int)$servicePaid['is_paid']===1 && $servicePaid['status']===$payableOrder['status']
    && $servicePaid['total_cost']===$payableOrder['total_cost'],'tandai dibayar dari daftar Servis dan kembali ke filter awal');
$serviceUndo=['revision'=>$servicePaid['revision'],'is_paid'=>'0'];
check(!str_contains($bookingClient->request('orders','GET',[],$payableList)['body'],'name="is_paid"')
    && $bookingClient->request('orders','POST',['csrf'=>$bookingClient->form('orders')]+$serviceUndo,$payableList)['code']===403,
    'aksi pembayaran dari daftar Servis khusus admin');
check(str_contains($bookingAdmin->request('orders','GET',[],$payableList)['body'],'Tandai belum dibayar')
    && $bookingAdmin->request('orders','POST',['csrf'=>$categoryCsrf]+$serviceUndo,$payableList)['code']===303
    && (int)Orders::get($payable,$admin)['is_paid']===0,'tandai belum dibayar dari daftar Servis');
check($bookingAdmin->request('orders','POST',['revision'=>1]+$paymentPost,['id'=>$withoutCost])['code']===422,
    'daftar Servis menolak pembayaran dengan total biaya kosong');

$bookingSetting=['action'=>'customer-booking','customer_booking_visible'=>'0'];
$customerCsrf=$bookingClient->form('account');
check(str_contains($bookingClient->request('dashboard')['body'],'Booking servis')
    && $bookingClient->request('account','POST',['csrf'=>$customerCsrf]+$bookingSetting)['code']===403,'menu booking tampil secara default dan pengaturannya khusus admin');
check($bookingAdmin->request('account','POST',['csrf'=>$categoryCsrf]+$bookingSetting)['code']===303
    && !str_contains($bookingClient->request('dashboard')['body'],'Booking servis')
    && !str_contains($bookingClient->request('service-new')['body'],'name="booking_date"')
    && $bookingClient->request('service-new','GET',[],['booking'=>'1'])['code']===403,'admin dapat menyembunyikan menu, kolom jadwal, dan akses booking langsung untuk konsumen');
$newBookingDate=(new DateTimeImmutable(Clock::today()))->modify('+365 days')->format('Y-m-d');
$scheduledFields=['booking_date'=>$newBookingDate,'booking_time'=>'12:00'];
$scheduledRequest=['csrf'=>$customerCsrf]+fixture($scheduledFields);
check($bookingClient->request('service-new','POST',$scheduledRequest)['code']===422
    && $bookingClient->request('service-new','POST',['csrf'=>$customerCsrf]+fixture())['code']===303
    && $bookingAdmin->request('service-new','GET',[],['booking'=>'1'])['code']===200,'penjadwalan terselubung ditolak, pengajuan biasa dan booking admin tetap tersedia');
check($bookingAdmin->request('account','POST',['csrf'=>$categoryCsrf,'customer_booking_visible'=>'1']+$bookingSetting)['code']===303
    && str_contains($bookingClient->request('dashboard')['body'],'Booking servis')
    && $bookingClient->request('service-new','POST',$scheduledRequest,['booking'=>'1'])['code']===303,'admin dapat menampilkan menu dan mengaktifkan kembali booking konsumen');
