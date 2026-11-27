<?php
// Dipanggil setelah fixture booking, hanya pada database testing.
$adminEmail='notifikasi@example.test';
$adminEmailForm=$bookingAdmin->request('account');
check($adminEmailForm['code']===200&&str_contains($adminEmailForm['body'],'name="notification_email"')&&OrderEmail::recipient()===null,'43 pengaturan email tampil untuk admin dan bawaan nonaktif');
$emailSettings=['csrf'=>$bookingAdmin->form('account'),'action'=>'notification-email','notification_email'=>$adminEmail];
check($bookingAdmin->request('account','POST',array_diff_key($emailSettings,['csrf'=>true]))['code']===419,'43 pengaturan email dilindungi CSRF');
check($bookingAdmin->request('account','POST',array_replace($emailSettings,['notification_email'=>"email@example.test\r\nCc: orang@example.test"]))['code']===422&&OrderEmail::recipient()===null,'43 alamat email tidak valid ditolak');
check($bookingClient->request('account','POST',array_replace($emailSettings,['csrf'=>$bookingClient->form('account')]))['code']===403&&!str_contains($bookingClient->request('account')['body'],'name="notification_email"'),'43 pelanggan tidak bisa membuka atau menyimpan pengaturan email');
check($bookingAdmin->request('account','POST',$emailSettings)['code']===303&&str_contains($bookingAdmin->request('account')['body'],$adminEmail),'43 alamat penerima tersimpan di pengaturan admin');

$mailOrderPayload=fixture(['csrf'=>$bookingClient->form('service-new'),'model'=>'Antrean email QA']);
$submittedForMail=$bookingClient->request('service-new','POST',$mailOrderPayload);
preg_match('/Location:.*[&?]id=(\d+)/i',$submittedForMail['headers'],$mailOrderMatch);
$mailOrderId=(int)($mailOrderMatch[1]??0);
check($submittedForMail['code']===303&&$mailOrderId>0&&Database::one('SELECT service_order_id FROM order_email_notifications WHERE service_order_id=?',[$mailOrderId])!==null,'43 pengajuan pelanggan berhasil tanpa SMTP dan membuat antrean');
check($bookingClient->request('service-new','POST',$mailOrderPayload)['code']===303&&(int)Database::one('SELECT COUNT(*) n FROM order_email_notifications')['n']===1,'43 kirim ulang pesanan tidak menggandakan email');

$mailBookingDate=(new DateTimeImmutable(Clock::today()))->modify('+30 days')->format('Y-m-d');
$mailBookingId=Orders::create(fixture(['booking_date'=>$mailBookingDate,'booking_time'=>'13:05','location'=>'Home Service']),$a);
check(Database::one('SELECT service_order_id FROM order_email_notifications WHERE service_order_id=?',[$mailBookingId])!==null,'43 booking pelanggan juga membuat antrean email');
$adminMailOrder=Orders::create(fixture(['customer_id'=>Orders::customer($a)['id'],'status'=>'Diterima']),$admin);
check(Database::one('SELECT service_order_id FROM order_email_notifications WHERE service_order_id=?',[$adminMailOrder])===null,'43 servis yang dibuat oleh admin tidak mengantrikan email');

$cancelledMailOrder=Orders::create(fixture(),$a);
RecordDeletion::purgeInvoice($cancelledMailOrder,(int)Orders::get($cancelledMailOrder,$admin)['revision'],$admin);
check(Database::one('SELECT service_order_id FROM order_email_notifications WHERE service_order_id=?',[$cancelledMailOrder])===null,'43 hapus permanen order juga membersihkan antreannya');
check($bookingAdmin->request('account','POST',array_replace($emailSettings,['notification_email'=>'']))['code']===303&&OrderEmail::recipient()===null,'43 admin dapat menonaktifkan notifikasi');
$disabledMailOrder=Orders::create(fixture(),$a);
check(Database::one('SELECT service_order_id FROM order_email_notifications WHERE service_order_id=?',[$disabledMailOrder])===null,'43 pengajuan saat nonaktif tidak menambah antrean');
OrderEmail::saveRecipient(['notification_email'=>$adminEmail],$admin);
file_put_contents(__DIR__.'/local-order-email-fixtures.json',json_encode(['order'=>$mailOrderId,'booking'=>$mailBookingId],JSON_THROW_ON_ERROR));
