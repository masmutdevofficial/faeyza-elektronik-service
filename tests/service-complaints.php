<?php
declare(strict_types=1);

(function (): void {
    Database::query('DELETE FROM login_limits');
    $password=bin2hex(random_bytes(12));
    $adminPhone='6281310701101';
    Database::query('INSERT INTO users(phone,password_hash,role) VALUES (?,?,?)',[$adminPhone,password_hash($password,PASSWORD_DEFAULT),'admin']);
    $admin=Database::one('SELECT * FROM users WHERE id=?',[Database::id()]);
    $ownerPhone='081310701102';
    $otherPhone='081310701103';
    $ownerId=Auth::register(['name'=>'Pemilik servis uji komplain','phone'=>$ownerPhone,'address'=>'Jakarta','password'=>$password]);
    Auth::register(['name'=>'Konsumen lain uji komplain','phone'=>$otherPhone,'address'=>'Jakarta','password'=>$password]);
    $today=date('Y-m-d');
    $yesterday=date('Y-m-d',strtotime('-1 day'));
    $customerId=Orders::customer(['id'=>$ownerId])['id'];
    $orderId=Orders::create(fixture([
        'customer_id'=>$customerId,'contact_phone'=>$ownerPhone,'received_date'=>$yesterday,'status'=>'Sudah Diambil',
        'completed_date'=>$yesterday,'warranty_date'=>$today,
    ]),$admin);
    $params=['id'=>$orderId];
    $owner=new HttpClient();
    $other=new HttpClient();
    $administrator=new HttpClient();
    $loggedIn=$owner->login($ownerPhone,$password)['code']===303
        && $other->login($otherPhone,$password)['code']===303
        && $administrator->login($adminPhone,$password,true)['code']===303;
    check($loggedIn,'komplain: ketiga akun uji berhasil masuk');
    if (!$loggedIn) return;

    $form=$owner->request('complaint-new','GET',[],$params);
    $detail=$owner->request('order','GET',[],$params);
    preg_match('~<div class="button-group">(.*?)</div>~s',$detail['body'],$actions);
    check($form['code']===200 && $detail['code']===200
        && preg_match('~>Ajukan Komplain</a>\s*<a\b[^>]*>Cetak Nota Service~',$actions[1]??'')===1
        && substr_count($detail['body'],'>Ajukan Komplain</a>')===1,
        'komplain: satu tombol pengajuan berada di sebelah tombol cetak pada hari terakhir garansi');
    check($other->request('complaint-new','GET',[],$params)['code']===404
        && $owner->request('complaints')['code']===403
        && $administrator->request('complaint-new','GET',[],$params)['code']===403,'komplain: formulir dan daftar mengikuti hak akses akun');
    preg_match('/name="submission_key" value="([a-f0-9]+)"/',$form['body'],$key);
    $post=['csrf'=>$owner->form('complaint-new',$params),'submission_key'=>$key[1]??'','reason'=>''];
    check($owner->request('complaint-new','POST',$post,$params)['code']===422,'komplain: alasan wajib diisi');

    $post['reason']='Layar kembali gelap <setelah dinyalakan>';
    $orderCount=Database::one('SELECT COUNT(*) n FROM service_orders')['n'];
    check($owner->request('complaint-new','POST',$post,$params)['code']===303
        && $owner->request('complaint-new','POST',$post,$params)['code']===303
        && count(ServiceComplaints::history($orderId))===1,'komplain: kirim ulang formulir yang sama tidak menduplikasi pengajuan');
    $post['submission_key']=token();
    $post['reason']='Suara juga terputus.';
    $blockedForm=$owner->request('complaint-new','GET',[],$params);
    $blockedPost=$owner->request('complaint-new','POST',$post,$params);
    $pendingDetail=$owner->request('order','GET',[],$params)['body'];
    check($blockedForm['code']===422 && !str_contains($blockedForm['body'],'name="submission_key"')
        && $blockedPost['code']===422 && str_contains($blockedPost['body'],'Masih ada komplain yang menunggu persetujuan')
        && !str_contains($pendingDetail,'>Ajukan Komplain</a>') && count(ServiceComplaints::history($orderId))===1,
        'komplain: tombol dan server memblokir pengajuan kedua selama pengajuan pertama masih menunggu');

    $list=$administrator->request('complaints');
    check($list['code']===200 && str_contains($list['body'],'Layar kembali gelap &lt;setelah dinyalakan&gt;'),
        'komplain: admin dapat membaca alasan yang dirender dengan aman');
    $firstId=(int)(ServiceComplaints::history($orderId)[0]['id']??0);
    $reviewUrl=preg_quote(e(url('complaints',['id'=>$firstId,'p'=>1])),'~');
    preg_match_all('~<form\b[^>]*action="'.$reviewUrl.'"[^>]*>(.*?)</form>~s',$list['body'],$reviewForms);
    check(count($reviewForms[1])===2
        && str_contains($reviewForms[1][0],'<input type="hidden" name="decision" value="approved">')
        && str_contains($reviewForms[1][1],'<input type="hidden" name="decision" value="rejected">'),
        'komplain: setiap form review membawa keputusan meskipun tombol submit dinonaktifkan');
    $csrf=$administrator->form('complaints');
    $deleteApproved=['id'=>$firstId,'p'=>1];
    $deleteForm=['csrf'=>$csrf,'confirm'=>'1'];
    check(!str_contains($list['body'],e(url('complaint-delete',$deleteApproved)))
        && $administrator->request('complaint-delete','POST',$deleteForm,$deleteApproved)['code']===404,
        'komplain: pengajuan menunggu persetujuan tidak dapat dihapus');
    rejects(fn()=>RecordDeletion::purgeRejectedComplaint($firstId,$admin),
        'komplain: operasi hapus menolak pengajuan yang masih menunggu persetujuan');
    check($administrator->request('complaints','POST',['csrf'=>$csrf,'decision'=>'approved'],['id'=>$firstId])['code']===303
        && $owner->request('complaint-new','POST',$post,$params)['code']===303
        && array_column(ServiceComplaints::history($orderId),'status')===['pending','approved'],
        'komplain: servis bisa menerima pengajuan berikutnya setelah komplain disetujui');
    $ids=array_column(Database::all('SELECT id FROM service_complaints WHERE service_order_id=? ORDER BY id',[$orderId]),'id');
    $deleteRejected=['id'=>$ids[1],'p'=>1];
    check($administrator->request('complaints','POST',['csrf'=>$csrf,'decision'=>'rejected'],['id'=>$ids[1]])['code']===303
        && $administrator->request('complaints','POST',['csrf'=>$csrf,'decision'=>'rejected'],['id'=>$firstId])['code']===422
        && $owner->request('complaint-new','GET',[],$params)['code']===200,
        'komplain: admin dapat menyetujui dan menolak setiap pengajuan satu kali');
    $history=$owner->request('order','GET',[],$params)['body'];
    check(str_contains($history,'Disetujui') && str_contains($history,'Ditolak')
        && Database::one('SELECT COUNT(*) n FROM service_orders')['n']===$orderCount,'komplain: hasil terlihat di detail servis tanpa membuat tiket');
    $dashboard=$administrator->request('dashboard');
    $complaintCount=Database::one('SELECT COUNT(*) n FROM service_complaints')['n'];
    $card='<a class="stat-card" href="'.e(url('complaints')).'"><p>Komplain</p><strong>'.e($complaintCount).'</strong>';
    check($dashboard['code']===200 && str_contains($dashboard['body'],$card),
        'komplain: kartu ringkasan menghitung pengajuan yang sudah diputuskan dan membuka Daftar Komplain');
    $cancelPayload=['csrf'=>$post['csrf'],'confirm'=>'1'];
    check($owner->request('complaint-cancel','POST',$cancelPayload,['id'=>$ids[0]])['code']===422
        && $owner->request('complaint-cancel','POST',$cancelPayload,['id'=>$ids[1]])['code']===422,
        'komplain: keputusan yang sudah disetujui atau ditolak tidak dapat dibatalkan');

    $warrantyCount=(int)Orders::summary($admin)['warranty'];
    $warrantyUrl=url('orders',['status'=>Orders::WARRANTY_FILTER]);
    $warrantyCard='<a class="stat-card" href="'.e($warrantyUrl).'"><p>Bergaransi</p><strong>'.e($warrantyCount).'</strong>';
    $invoiceNumber=Orders::get($orderId,$admin)['invoice_number'];
    $warrantyFilter=['status'=>Orders::WARRANTY_FILTER,'q'=>$invoiceNumber];
    $warrantyList=$administrator->request('orders','GET',[],$warrantyFilter);
    check($warrantyCount>=1 && str_contains($dashboard['body'],$warrantyCard)
        && $warrantyList['code']===200 && str_contains($warrantyList['body'],'value="'.Orders::WARRANTY_FILTER.'" selected')
        && str_contains($warrantyList['body'],'>'.e($invoiceNumber).'</a>'),
        'garansi: kartu membuka filter yang masih memuat servis pada hari terakhir garansi');

    Database::query('UPDATE service_orders SET warranty_date=? WHERE id=?',[$yesterday,$orderId]);
    $expiredWarrantyList=$administrator->request('orders','GET',[],$warrantyFilter);
    check((int)Orders::summary($admin)['warranty']===$warrantyCount-1 && $expiredWarrantyList['code']===200
        && str_contains($expiredWarrantyList['body'],'Servis tidak ditemukan'),
        'garansi: servis kedaluwarsa keluar dari hitungan dan daftar Bergaransi');
    $post['submission_key']=token();
    $expired=$owner->request('order','GET',[],$params)['body'];
    check(!str_contains($expired,'Ajukan Komplain') && str_contains($expired,'Disetujui')
        && $owner->request('complaint-new','POST',$post,$params)['code']===422
        && count(ServiceComplaints::history($orderId))===2,'komplain: server menolak pengajuan baru setelah garansi kedaluwarsa dan riwayat tetap terlihat');

    $reviewedList=$administrator->request('complaints')['body'];
    check(str_contains($reviewedList,e(url('complaint-delete',$deleteRejected)))
        && !str_contains($reviewedList,e(url('complaint-delete',$deleteApproved)))
        && $administrator->request('complaint-delete','POST',$deleteForm,$deleteApproved)['code']===404,
        'komplain: tombol Hapus hanya ditampilkan untuk pengajuan Ditolak');
    rejects(fn()=>RecordDeletion::purgeRejectedComplaint((int)$ids[0],$admin),
        'komplain: operasi hapus menolak pengajuan yang sudah disetujui');
    $confirmPage=$administrator->request('complaint-delete','GET',[],$deleteRejected);
    check($confirmPage['code']===200 && str_contains($confirmPage['body'],$post['reason'])
        && count(ServiceComplaints::history($orderId))===2
        && $administrator->request('complaint-delete','POST',['csrf'=>$csrf],$deleteRejected)['code']===422,
        'komplain: membuka konfirmasi tidak menghapus dan penghapusan wajib dikonfirmasi');
    check($owner->request('complaint-delete','POST',['csrf'=>$post['csrf'],'confirm'=>'1'],$deleteRejected)['code']===403
        && $administrator->request('complaint-delete','POST',['confirm'=>'1'],$deleteRejected)['code']===419,
        'komplain: penghapusan dilindungi hak akses admin dan CSRF');
    $deleted=$administrator->request('complaint-delete','POST',$deleteForm,$deleteRejected);
    $remaining=ServiceComplaints::history($orderId);
    $afterDelete=$owner->request('order','GET',[],$params);
    $listAfterDelete=$administrator->request('complaints');
    check($deleted['code']===303 && str_contains($deleted['headers'],'page=complaints')
        && array_column($remaining,'status')===['approved']
        && !str_contains($afterDelete['body'],$post['reason']) && str_contains($afterDelete['body'],'Disetujui')
        && !str_contains($listAfterDelete['body'],$post['reason'])
        && Database::one('SELECT COUNT(*) n FROM service_orders')['n']===$orderCount,
        'komplain: admin menghapus pengajuan Ditolak dari daftar dan riwayat tanpa menghapus servis asal');

    $cancelOrderId=Orders::create(fixture([
        'customer_id'=>$customerId,'contact_phone'=>$ownerPhone,'received_date'=>$yesterday,'status'=>'Selesai',
        'completed_date'=>$yesterday,'warranty_date'=>$today,
    ]),$admin);
    $cancelOrderParams=['id'=>$cancelOrderId];
    $reason='Uji pengajuan yang dibatalkan konsumen';
    $cancelSubmission=$owner->request('complaint-new','POST',[
        'csrf'=>$post['csrf'],'submission_key'=>token(),'reason'=>$reason,
    ],$cancelOrderParams);
    $pending=ServiceComplaints::history($cancelOrderId)[0]??null;
    check($cancelSubmission['code']===303 && $pending && $pending['status']==='pending',
        'komplain: pengajuan baru tersedia untuk uji pembatalan');
    if (!$pending) return;

    $cancelParams=['id'=>$pending['id']];
    $cancelUrl=e(url('complaint-cancel',$cancelParams));
    $pendingHistory=$owner->request('order','GET',[],$cancelOrderParams)['body'];
    $confirm=$owner->request('complaint-cancel','GET',[],$cancelParams);
    check(str_contains($pendingHistory,$cancelUrl) && $confirm['code']===200 && str_contains($confirm['body'],$reason)
        && ServiceComplaints::history($cancelOrderId)[0]['status']==='pending',
        'komplain: tombol pembatalan membuka konfirmasi tanpa mengubah status');
    $otherCsrf=$other->form('dashboard');
    check($other->request('complaint-cancel','POST',['csrf'=>$otherCsrf,'confirm'=>'1'],$cancelParams)['code']===404
        && $administrator->request('complaint-cancel','GET',[],$cancelParams)['code']===403
        && $owner->request('complaint-cancel','POST',['confirm'=>'1'],$cancelParams)['code']===419
        && $owner->request('complaint-cancel','POST',['csrf'=>$post['csrf']],$cancelParams)['code']===422,
        'komplain: pembatalan membutuhkan akun pemilik, CSRF, dan konfirmasi');

    Database::query('UPDATE service_orders SET warranty_date=? WHERE id=?',[$yesterday,$cancelOrderId]);
    $cancelled=$owner->request('complaint-cancel','POST',$cancelPayload,$cancelParams);
    $cancelledHistory=$owner->request('order','GET',[],$cancelOrderParams)['body'];
    check($cancelled['code']===303 && str_contains($cancelled['headers'],'page=order&id='.$cancelOrderId)
        && $owner->request('complaint-cancel','POST',$cancelPayload,$cancelParams)['code']===303
        && array_column(ServiceComplaints::history($cancelOrderId),'status')===['cancelled']
        && str_contains($cancelledHistory,'>Dibatalkan</span>') && !str_contains($cancelledHistory,$cancelUrl)
        && Orders::get($cancelOrderId,$admin)['status']==='Selesai',
        'komplain: pembatalan idempoten tersimpan di riwayat meski garansi habis dan hanya mengubah pengajuan');
    $cancelledList=$administrator->request('complaints');
    check($cancelledList['code']===200 && str_contains($cancelledList['body'],$reason)
        && str_contains($cancelledList['body'],'>Dibatalkan</span>')
        && $administrator->request('complaints','POST',['csrf'=>$csrf,'decision'=>'approved'],$cancelParams)['code']===422
        && $administrator->request('complaint-delete','POST',$deleteForm,$cancelParams)['code']===404,
        'komplain: pembatalan terlihat bagi admin dan pengajuan tidak dapat diputuskan atau dihapus sebagai penolakan');
    Database::query('UPDATE service_orders SET warranty_date=? WHERE id=?',[$today,$cancelOrderId]);
    check($owner->request('complaint-new','GET',[],$cancelOrderParams)['code']===200,
        'komplain: pengajuan yang dibatalkan membuka kembali formulir selama garansi aktif');
    $race=concurrent([
        ['complaint-submit',$ownerId,$cancelOrderId,0,token()],
        ['complaint-submit',$ownerId,$cancelOrderId,0,token()],
    ]);
    check(count(array_filter($race,fn($result)=>$result['ok']??false))===1
        && count(array_filter($race,fn($result)=>str_contains($result['error']??'','komplain yang menunggu persetujuan')))===1
        && array_column(ServiceComplaints::history($cancelOrderId),'status')===['pending','cancelled'],
        'komplain: dua pengajuan bersamaan hanya menyimpan satu komplain menunggu persetujuan');
})();
