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
    check($owner->request('complaint-new','POST',$post,$params)['code']===303
        && count(ServiceComplaints::history($orderId))===2,'komplain: servis yang sama dapat menerima beberapa pengajuan');

    $list=$administrator->request('complaints');
    check($list['code']===200 && str_contains($list['body'],'Layar kembali gelap &lt;setelah dinyalakan&gt;')
        && str_contains($list['body'],'Suara juga terputus.'),'komplain: admin dapat membaca alasan yang dirender dengan aman');
    $ids=array_column(Database::all('SELECT id FROM service_complaints WHERE service_order_id=? ORDER BY id',[$orderId]),'id');
    $csrf=$administrator->form('complaints');
    check($administrator->request('complaints','POST',['csrf'=>$csrf,'decision'=>'approved'],['id'=>$ids[0]])['code']===303
        && $administrator->request('complaints','POST',['csrf'=>$csrf,'decision'=>'rejected'],['id'=>$ids[1]])['code']===303
        && $administrator->request('complaints','POST',['csrf'=>$csrf,'decision'=>'rejected'],['id'=>$ids[0]])['code']===422,
        'komplain: admin dapat menyetujui dan menolak setiap pengajuan satu kali');
    $history=$owner->request('order','GET',[],$params)['body'];
    check(str_contains($history,'Disetujui') && str_contains($history,'Ditolak')
        && Database::one('SELECT COUNT(*) n FROM service_orders')['n']===$orderCount,'komplain: hasil terlihat di detail servis tanpa membuat tiket');
    $dashboard=$administrator->request('dashboard');
    $complaintCount=Database::one('SELECT COUNT(*) n FROM service_complaints')['n'];
    $card='<a class="stat-card" href="'.e(url('complaints')).'"><p>Komplain</p><strong>'.e($complaintCount).'</strong>';
    check($dashboard['code']===200 && str_contains($dashboard['body'],$card),
        'komplain: kartu ringkasan menghitung pengajuan yang sudah diputuskan dan membuka Daftar Komplain');

    Database::query('UPDATE service_orders SET warranty_date=? WHERE id=?',[$yesterday,$orderId]);
    $post['submission_key']=token();
    $expired=$owner->request('order','GET',[],$params)['body'];
    check(!str_contains($expired,'Ajukan Komplain') && str_contains($expired,'Disetujui')
        && $owner->request('complaint-new','POST',$post,$params)['code']===422
        && count(ServiceComplaints::history($orderId))===2,'komplain: server menolak pengajuan baru setelah garansi kedaluwarsa dan riwayat tetap terlihat');
})();
