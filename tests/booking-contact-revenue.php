<?php
// Executed by the isolated integration runner after the base fixtures.
Database::query('DELETE FROM login_limits');
$bookingAdmin=new HttpClient();$bookingAdmin->login('08170002466',$password,true);
$bookingClient=new HttpClient();$bookingClient->login('081822233344',$password);
$bookingDate=(new DateTimeImmutable(Clock::today()))->modify('+10 days')->format('Y-m-d');
$nextBookingDay=(new DateTimeImmutable($bookingDate))->modify('+1 day')->format('Y-m-d');
$bookingRoute=['booking'=>'1'];
$bookingForm=$bookingClient->request('service-new','GET',[],$bookingRoute);
check($bookingForm['code']===200&&str_contains($bookingForm['body'],'Jam booking (WIB)')&&str_contains($bookingForm['body'],'name="booking_time"'),'36 form booking membuka kolom tanggal dan jam');
$bookingPayload=fixture(['csrf'=>$bookingClient->form('service-new',$bookingRoute),'model'=>'Booking Model QA','booking_date'=>$bookingDate,'booking_time'=>'09:00']);
$booked=$bookingClient->request('service-new','POST',$bookingPayload,$bookingRoute);
preg_match('/Location:.*[&?]id=(\d+)/i',$booked['headers'],$bookingMatch);$bookingId=(int)($bookingMatch[1]??0);
check($booked['code']===303&&$bookingId&&Orders::get($bookingId,$a)['scheduled_at']===$bookingDate.' 09:00:00','36 pelanggan membuat booking dan invoice melalui HTTP');
check($bookingClient->request('service-new','POST',$bookingPayload,$bookingRoute)['code']===303&&Orders::create($bookingPayload,$a)===$bookingId,'36 retry booking yang sama memakai pesanan semula');
foreach(['06:01','09:00','11:59'] as $time){
    $try=$bookingClient->request('service-new','POST',array_replace($bookingPayload,['submission_key'=>token(),'booking_time'=>$time]),$bookingRoute);
    check($try['code']===422&&str_contains($try['body'],'Jadwal bentrok')&&str_contains($try['body'],'value="'.$time.'"'),'36 bentrok menolak dan mempertahankan masukan '.$time);
}
$bookingSecond=Orders::create(fixture(['booking_date'=>$bookingDate,'booking_time'=>'12:00']),$b);
check(Orders::get($bookingSecond,$b)['scheduled_at']===$bookingDate.' 12:00:00','36 selisih tepat tiga jam diterima pada tanggal yang sama');
foreach([['','09:00'],[$bookingDate,''],[$bookingDate,'25:00'],['2020-01-01','09:00']] as [$day,$time])rejects(fn()=>Orders::create(fixture(['booking_date'=>$day,'booking_time'=>$time]),$b),'36 booking tidak lengkap atau tanggal lampau ditolak');
$bookingLate=Orders::create(fixture(['booking_date'=>$bookingDate,'booking_time'=>'23:00']),$b);
rejects(fn()=>Orders::create(fixture(['booking_date'=>$nextBookingDay,'booking_time'=>'01:59']),$b),'36 jarak tiga jam juga diperiksa lintas tengah malam');
Orders::changeStatus($bookingId,['revision'=>Orders::get($bookingId,$admin)['revision'],'new_status'=>'Dibatalkan','confirm_cancel'=>'1'],$admin);
$bookingReplacement=Orders::create(fixture(['booking_date'=>$bookingDate,'booking_time'=>'09:00']),$b);
check($bookingReplacement>0,'36 slot booking tersedia lagi setelah dibatalkan');
rejects(fn()=>Orders::changeStatus($bookingId,['revision'=>Orders::get($bookingId,$admin)['revision'],'new_status'=>'Diterima'],$admin),'36 membuka kembali booking tidak boleh menimpa slot baru');
Orders::update($bookingId,editData($bookingId,$admin,['status'=>'Diterima','booking_date'=>$bookingDate,'booking_time'=>'15:00']),$admin);
check(Orders::get($bookingId,$admin)['scheduled_at']===$bookingDate.' 15:00:00','36 admin dapat menggeser jam dan membuka booking');
$bookingRaceDate=(new DateTimeImmutable($bookingDate))->modify('+3 days')->format('Y-m-d');
$raceBookings=concurrent([['booking',$aId,0,0,$bookingRaceDate.' 09:00'],['booking',$bId,0,0,$bookingRaceDate.' 11:59']]);
check(count(array_filter($raceBookings,fn($result)=>$result['ok']??false))===1&&count(array_filter($raceBookings,fn($result)=>str_contains($result['error']??'','Jadwal bentrok')))===1,'36 dua booking simultan yang bentrok hanya menyimpan satu pesanan');
$agenda=$bookingAdmin->request('bookings','GET',[],['day'=>$bookingDate]);
check($agenda['code']===200&&str_contains($agenda['body'],'15:00')&&str_contains($agenda['body'],'12:00'),'36 admin melihat agenda booking pada tanggal pilihan');
check($bookingClient->request('bookings')['code']===403&&$bookingClient->request('revenue')['code']===403,'36 agenda admin dan pendapatan tidak dapat dibuka pelanggan');

$bookingInvoice=Orders::get($bookingId,$admin)['invoice_number'];
$invoiceHtml=$bookingAdmin->request('invoice','GET',[],['id'=>$bookingId])['body'];
$customerInvoiceHtml=$bookingClient->request('invoice','GET',[],['id'=>$bookingId])['body'];
check(str_contains($invoiceHtml,'https://wa.me/6281811122233?text=')&&str_contains($invoiceHtml,'Invoice%20'.rawurlencode($bookingInvoice))&&str_contains($invoiceHtml,'Jadwal booking'),'36 invoice admin membuka draf WhatsApp ke nomor kontak yang tepat');
check(str_contains($customerInvoiceHtml,'https://wa.me/?text=')&&$bookingClient->request('invoice','GET',[],['id'=>$bookingSecond])['code']===404,'36 pelanggan bisa berbagi invoice sendiri dan invoice lain tetap tertutup');
$contactHtml=$bookingClient->request('contact');
check($contactHtml['code']===200&&str_contains($contactHtml['body'],'tel:+628170002466')&&str_contains($contactHtml['body'],'https://wa.me/628170002466'),'36 halaman kontak punya tautan telepon dan WhatsApp bengkel');
check($bookingClient->request('orders','GET',[],['q'=>'Booking Model QA'])['code']===200&&count(Orders::listing($a,'Booking Model QA'))===1&&Orders::listing($b,'Booking Model QA')===[],'36 pencarian tipe/model perangkat tetap dibatasi pada pemilik');
check(str_contains($bookingAdmin->request('order','GET',[],['id'=>$bookingId])['body'],'tel:+6281811122233'),'36 kontak pelanggan bisa ditelepon dari detail servis admin');

$descriptionPart=Inventory::save(null,partData('DESCRIPTION-QA')+['description'=>'Komponen <uji-cetak>'],$admin);
check(str_contains($bookingAdmin->request('part','GET',[],['id'=>$descriptionPart])['body'],'Komponen &lt;uji-cetak&gt;'),'36 keterangan sparepart tersimpan dan di-escape');
$descriptionRevision=Database::one('SELECT revision FROM spare_parts WHERE id=?',[$descriptionPart])['revision'];
Inventory::save($descriptionPart,partData('DESCRIPTION-QA')+['revision'=>$descriptionRevision,'description'=>'Keterangan revisi QA'],$admin);
check(str_contains($bookingAdmin->request('parts','GET',[],['q'=>'Keterangan revisi QA'])['body'],'Kapasitor DESCRIPTION-QA'),'36 keterangan sparepart yang diedit dapat dicari');

$revenueDate='2035-02-10';$revenueOwner=(int)Orders::customer($b)['id'];
foreach([['Selesai','150000.25'],['Sudah Diambil','25000.50'],['Selesai','0'],['Selesai',null],['Dalam Pengerjaan','80000'],['Dibatalkan','90000']] as [$status,$cost]){
    Orders::create(fixture(['customer_id'=>$revenueOwner,'status'=>$status,'received_date'=>$revenueDate,'completed_date'=>$revenueDate,'total_cost'=>$cost]),$admin);
}
$revenueRows=Orders::revenue($admin,$revenueDate,$revenueDate);
check(count($revenueRows)===1&&(int)$revenueRows[0]['total_services']===3&&$revenueRows[0]['total_amount']==='175000.75','36 pendapatan menjumlah biaya final DECIMAL dan menghitung nol tanpa NULL');
check(Orders::revenue($admin,'2035-02-11','2035-02-11')===[],'36 pendapatan membatasi periode tanggal selesai');
$revenueHtml=$bookingAdmin->request('revenue','GET',[],['from'=>$revenueDate,'to'=>$revenueDate]);
check($revenueHtml['code']===200&&str_contains($revenueHtml['body'],'Rp175.000,75'),'36 halaman pendapatan menampilkan total Rupiah');
check($bookingAdmin->request('revenue','GET',[],['from'=>'2035-02-11','to'=>$revenueDate])['code']===422,'36 periode pendapatan terbalik ditolak');
file_put_contents(__DIR__.'/local-booking-fixtures.json',json_encode(['id'=>$bookingId,'day'=>$bookingDate,'part'=>$descriptionPart,'revenue_date'=>$revenueDate],JSON_THROW_ON_ERROR));
