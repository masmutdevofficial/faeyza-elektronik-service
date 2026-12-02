<?php
$profileId=(int)Orders::get($bookingId,$admin)['customer_id'];
$profileQuery='page=customer&amp;id='.$profileId;
$profileName=Orders::get($bookingId,$admin)['customer_name'];
$profileLink='customer-profile-link" href="';
$adminPages=[
    ['orders',['q'=>'Booking Model QA']],
    ['bookings',['day'=>$bookingDate]],
    ['order',['id'=>$bookingId]],
    ['invoices',['q'=>'Booking Model QA']],
    ['invoice',['id'=>$bookingId]],
];
foreach ($adminPages as [$page,$params]) {
    $result=$bookingAdmin->request($page,'GET',[],$params);
    check($result['code']===200&&preg_match('~'.preg_quote($profileLink,'~').'[^"]*'.preg_quote($profileQuery,'~').'">'.preg_quote(e($profileName),'~').'~',$result['body'])===1&&substr_count($result['body'],'data-page-back ')===1,'45 tautan profil dan tombol kembali pada '.$page);
}
foreach (['admin'=>$bookingAdmin,'konsumen'=>$bookingClient] as $role=>$client) {
    $notaList=$client->request('invoices');
    check($notaList['code']===200
        && str_contains($notaList['body'],'<h1>Nota Service</h1>')
        && preg_match('~<a\b[^>]*href="[^"]*page=invoices"[^>]*>(?:(?!</a>).)*Nota Service(?:(?!</a>).)*</a>~s',$notaList['body'])===1,
        '50 menu dan judul Nota Service untuk '.$role);
}
$profile=$bookingAdmin->request('customer','GET',[],['id'=>$profileId]);
check($profile['code']===200&&str_contains($profile['body'],'Riwayat servis'),'45 profil konsumen menampilkan kontak dan riwayat');
$ownInvoice=$bookingClient->request('invoice','GET',[],['id'=>$bookingId]);
check($ownInvoice['code']===200&&!str_contains($ownInvoice['body'],$profileLink)&&str_contains($ownInvoice['body'],'data-page-back ')&&$bookingClient->request('customer','GET',[],['id'=>$profileId])['code']===403,'45 pelanggan punya tombol kembali tanpa akses profil admin');
$editProfile=$bookingAdmin->request('customer-edit','GET',[],['id'=>$profileId]);
check(preg_match('~data-page-back [^>]*href="[^"]*'.preg_quote($profileQuery,'~').'"~',$editProfile['body'])===1,'45 edit profil memiliki tujuan cadangan ke profilnya');
$guest=new HttpClient();
foreach ([[$guest,'login'],[$guest,'register'],[$guest,'admin-login'],[$bookingAdmin,'parts'],[$bookingClient,'dashboard'],[$bookingAdmin,'route-tidak-ada']] as [$client,$page]) {
    $pageResult=$client->request($page);
    check(in_array($pageResult['code'],[200,404],true)&&substr_count($pageResult['body'],'data-page-back ')===1,'45 tombol kembali tersedia pada '.$page);
}
