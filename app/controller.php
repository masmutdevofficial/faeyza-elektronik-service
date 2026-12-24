<?php
declare(strict_types=1);
$page=$_GET['page']??'dashboard';
if (!is_string($page)) abort_page(404);
$routes=['login','admin-login','register','logout','account','contact','bookings','booking-cancel','complaints','complaint-new','complaint-cancel','complaint-delete','revenue','customer-password','customer-delete','customer-restore','invoice-delete','part-delete','part-restore','dashboard','orders','invoices','service-new','service-edit','service-status','order','invoice','invoice-pdf','success','customers','customer','customer-new','customer-edit','parts','part','part-new','part-edit','part-categories'];
if (!in_array($page,$routes,true)) abort_page(404);
$method=$_SERVER['REQUEST_METHOD'];
if (!in_array($method,['GET','POST'],true)) { header('Allow: GET, POST'); abort_page(405); }
$adminRoutes=['bookings','complaints','complaint-delete','revenue','customers','customer','customer-new','customer-edit','customer-password','customer-delete','customer-restore','invoice-delete','part-delete','part-restore','parts','part','part-new','part-edit','part-categories','service-edit','service-status'];
$user=current_user();
if (!in_array($page,['login','admin-login','register'],true)) $user=require_login(in_array($page,$adminRoutes,true)?'admin-login':'login');
if (in_array($page,$adminRoutes,true)) $user=require_admin();
if ($method==='POST' && (!isset($_POST['csrf']) || !is_string($_POST['csrf']) || !hash_equals($_SESSION['csrf'],$_POST['csrf']))) abort_page(419);
$id=isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
$error=''; $data=$method==='POST'?$_POST:[];
if (in_array($page,['login','admin-login','register'],true)) {
    if ($user) redirect('dashboard');
    if ($method==='POST') {
        try {
            if ($page==='register') {
                if (Validate::password($_POST,'password',Auth::PASSWORD_MIN)!==Validate::password($_POST,'password_confirm',Auth::PASSWORD_MIN)) throw new ValidationException('Konfirmasi password tidak sama.');
                $uid=Auth::register($_POST);
                $auth=Database::one('SELECT * FROM users WHERE id=?',[$uid]);
            } else {
                $auth=Auth::login(Validate::text($_POST,'phone',40),Validate::password($_POST,'password',1),$_SERVER['REMOTE_ADDR']??'unknown');
                if ($auth['role']!==($page==='admin-login'?'admin':'customer')) throw new ValidationException('Nomor HP atau password salah.');
                $uid=(int)$auth['id'];
            }
            sign_in($auth); redirect('dashboard');
        } catch(ValidationException $e) { $error=$e->getMessage(); http_response_code(422); }
    }
    render('auth',compact('page','data','error')); return;
}
if ($page==='logout') {
    if ($method!=='POST') { header('Allow: POST'); abort_page(405); }
    $loginPage=$user['role']==='admin'?'admin-login':'login';
    $_SESSION=[];
    $cookie=session_get_cookie_params();
    setcookie(session_name(),'', ['expires'=>time()-42000,'path'=>$cookie['path'],'secure'=>$cookie['secure'],'httponly'=>true,'samesite'=>'Lax']);
    session_destroy(); redirect($loginPage);
}
if ($page==='account') {
    if ($method==='POST') {
        try {
            $action=Validate::text($_POST,'action',30);
            if ($action==='notification-email') {
                if ($user['role']!=='admin') abort_page(403);
                OrderEmail::saveRecipient($_POST,$user);
                flash('Email notifikasi berhasil disimpan.');
                redirect('account');
            }
            if ($action==='customer-booking') {
                if ($user['role']!=='admin') abort_page(403);
                Bookings::setCustomerVisible($_POST,$user);
                flash('Pengaturan booking konsumen berhasil disimpan.');
                redirect('account');
            }
            if ($action==='phone') { if ($user['role']!=='admin') abort_page(403); $updated=Accounts::changePhone($_POST,$user); }
            elseif ($action==='password') $updated=Accounts::changePassword($_POST,$user);
            else throw new ValidationException('Permintaan tidak valid.');
            sign_in($updated);
            flash($action==='phone'?'Nomor HP berhasil diperbarui.':'Password berhasil diperbarui.'); redirect('account');
        } catch(ValidationException $e) { $error=$e->getMessage(); http_response_code(422); }
    }
    $notificationEmail=$user['role']==='admin'?OrderEmail::recipient():null;
    $customerBookingVisible=$user['role']==='admin' && Bookings::customerVisible();
    render('account',compact('data','error','notificationEmail','customerBookingVisible')); return;
}
if ($page==='customer-password') {
    $customer=Database::one("SELECT c.id,c.name,u.phone FROM customers c JOIN users u ON u.id=c.user_id WHERE c.id=? AND u.role='customer' AND c.deleted_at IS NULL",[$id]);
    if (!$customer) abort_page(404);
    if ($method==='POST') {
        try { Accounts::resetCustomerPassword($id,$_POST,$user); flash('Password pelanggan berhasil diperbarui.'); redirect('customer',['id'=>$id]); }
        catch(ValidationException $e) { $error=$e->getMessage(); http_response_code(422); }
    }
    render('customer-password',compact('customer','error')); return;
}
if ($page==='contact') {
    if ($method!=='GET') abort_page(405);
    render('contact'); return;
}
if ($page==='bookings') {
    if ($method!=='GET') abort_page(405);
    try { $day=Validate::date($_GET['day']??null); }
    catch(ValidationException) { abort_page(400); }
    $p=max(1,min(100000,(int)(is_scalar($_GET['p']??1)?($_GET['p']??1):1)));
    $from=($day??Clock::today()).' 00:00:00';
    $range=$day===null?'scheduled_at>=?':'scheduled_at BETWEEN ? AND ?';
    $bounds=$day===null?[$from]:[$from,$day.' 23:59:59'];
    $bookings=Database::all("SELECT * FROM service_orders
        WHERE $range AND status<>'Dibatalkan' ORDER BY scheduled_at,id LIMIT 20 OFFSET ".(($p-1)*20),$bounds);
    render('bookings',compact('day','bookings','p')); return;
}
if ($page==='booking-cancel') {
    $order=Orders::get($id,$user);
    if (!$order || empty($order['scheduled_at'])) abort_page(404);
    if ($method==='POST') {
        try {
            Orders::cancelBooking($id,$_POST,$user);
            flash('Booking dibatalkan.');
            redirect('order',['id'=>$id]);
        } catch(ValidationException $e) {
            $error=$e->getMessage();
            http_response_code(422);
            $order=Orders::get($id,$user);
            if (!$order || empty($order['scheduled_at'])) abort_page(404);
        }
    }
    $canCancel=Orders::canCancelBooking($order,$user);
    if (!$canCancel && !$error) {
        $error=$order['status']==='Dibatalkan'?'Booking sudah dibatalkan.':'Booking ini tidak dapat dibatalkan melalui halaman ini.';
        http_response_code(422);
    }
    render('booking-cancel',compact('order','error','canCancel')); return;
}
if ($page==='complaint-new') {
    if ($user['role']!=='customer') abort_page(403);
    $order=Orders::get($id,$user);
    if (!$order) abort_page(404);
    if ($method==='POST') {
        try {
            ServiceComplaints::submit($id,$_POST,$user);
            flash('Komplain berhasil diajukan dan menunggu persetujuan admin.');
            redirect('order',['id'=>$id]);
        } catch (ValidationException $e) {
            $error=$e->getMessage();
            http_response_code(422);
            $order=Orders::get($id,$user);
            if (!$order) abort_page(404);
        }
    }
    $submissionError=ServiceComplaints::submissionError($order);
    $canSubmit=$submissionError===null;
    if (!$canSubmit && !$error) {
        $error=$submissionError;
        http_response_code(422);
    }
    $submissionKey=$method==='GET' ? token() : ($data['submission_key']??'');
    render('complaint-new',compact('order','data','error','canSubmit','submissionKey')); return;
}
if ($page==='complaint-cancel') {
    if ($user['role']!=='customer') abort_page(403);
    $complaint=ServiceComplaints::forCustomer($id,$user);
    if (!$complaint) abort_page(404);
    if ($method==='POST') {
        try {
            if (($_POST['confirm']??'')!=='1') throw new ValidationException('Centang konfirmasi pembatalan komplain.');
            ServiceComplaints::cancel($id,$user);
            flash('Pengajuan komplain dibatalkan.');
            redirect('order',['id'=>$complaint['service_order_id']]);
        } catch (ValidationException $e) {
            $error=$e->getMessage();
            http_response_code(422);
            $complaint=ServiceComplaints::forCustomer($id,$user);
            if (!$complaint) abort_page(404);
        }
    }
    if ($complaint['status']!=='pending' && !$error) {
        $error=$complaint['status']==='cancelled'?'Pengajuan komplain sudah dibatalkan.':'Hanya komplain yang masih menunggu persetujuan yang dapat dibatalkan.';
        http_response_code(422);
    }
    render('complaint-cancel',compact('complaint','error')); return;
}
if ($page==='complaints' || $page==='complaint-delete') {
    $p=max(1,min(100000,(int)(is_scalar($_GET['p']??1)?($_GET['p']??1):1)));
    if ($page==='complaint-delete') {
        $complaint=ServiceComplaints::rejected($id,$user);
        if (!$complaint) abort_page(404);
        if ($method==='POST') {
            try {
                if (($_POST['confirm']??'')!=='1') throw new ValidationException('Centang konfirmasi penghapusan.');
                RecordDeletion::purgeRejectedComplaint($id,$user);
                if ($p>1 && !ServiceComplaints::listing($p,$user)) $p--;
                flash('Komplain berhasil dihapus.');
                redirect('complaints',['p'=>$p]);
            } catch (ValidationException $e) {
                $error=$e->getMessage();
                http_response_code(422);
            }
        }
        render('complaint-delete',compact('complaint','error','p')); return;
    }
    if ($method==='POST') {
        try {
            ServiceComplaints::review($id,$_POST['decision']??null,$user);
            flash('Komplain '.strtolower(ServiceComplaints::STATUSES[$_POST['decision']]).'.');
            redirect('complaints',['p'=>$p]);
        } catch (ValidationException $e) {
            $error=$e->getMessage();
            http_response_code(422);
        }
    }
    $complaints=ServiceComplaints::listing($p,$user);
    render('complaints',compact('complaints','error','p')); return;
}
if ($page==='revenue') {
    if ($method!=='GET') abort_page(405);
    $year=substr(Clock::today(),0,4);
    $defaultFrom=$year.'-01-01';
    $defaultTo=$year.'-12-31';
    try {
        $from=Validate::date($_GET['from']??null)??$defaultFrom;
        $to=Validate::date($_GET['to']??null)??$defaultTo;
        if ($from>$to) throw new ValidationException('Tanggal mulai harus sebelum atau sama dengan tanggal akhir.');
        $revenue=Orders::revenue($user,$from,$to);
    } catch(ValidationException $e) {
        $from=$from??$defaultFrom; $to=$to??$defaultTo; $revenue=[];
        $error=$e->getMessage(); http_response_code(422);
    }
    render('revenue',compact('from','to','revenue','error')); return;
}
if ($page==='invoice-delete') {
    $order=Orders::get($id,$user); if (!$order) abort_page(404);
    if ($method==='POST') {
        try {
            if (($_POST['confirm']??'')!=='1') throw new ValidationException('Centang konfirmasi penghapusan.');
            RecordDeletion::purgeInvoice($id,Validate::integer($_POST['revision']??'',1),$user);
            flash('Nota service dan data servis berhasil dihapus permanen.'); redirect('invoices');
        } catch(ValidationException $e) { $error=$e->getMessage(); http_response_code(422); }
    }
    render('invoice-delete',compact('order','error')); return;
}
if (in_array($page,['customer-delete','customer-restore','part-delete','part-restore'],true)) {
    $kind=str_starts_with($page,'customer-')?'customer':'part'; $label=$kind==='customer'?'konsumen':'sparepart';
    $table=$kind==='customer'?'customers':'spare_parts';
    $record=Database::one('SELECT * FROM '.$table.' WHERE id=?',[$id]); if (!$record) abort_page(404);
    $restore=str_ends_with($page,'-restore');
    if ($restore && $method!=='POST') abort_page(405);
    if ($method==='POST') {
        try {
            if (!$restore && ($_POST['confirm']??'')!=='1') throw new ValidationException('Centang konfirmasi penghapusan.');
            if ($kind==='customer' && !$restore) {
                $verified=Accounts::verifyCurrent($user,$_POST);
                if ((int)$verified['id']!==(int)$user['id'] || $verified['role']!=='admin') throw new ValidationException('Akun admin berubah. Silakan masuk kembali.');
                RecordDeletion::purgeCustomer($id,$user);
                flash('Akun konsumen beserta seluruh invoice dan data servis berhasil dihapus permanen.'); redirect('customers');
            }
            RecordDeletion::change($kind,$id,!$restore,$user);
            flash(ucfirst($label).($restore?' berhasil dipulihkan.':' dihapus dari daftar aktif.'));
            if ($restore) redirect($kind,['id'=>$id]);
            redirect($kind==='customer'?'customers':'parts',['deleted'=>'1']);
        } catch(ValidationException $e) { $error=$e->getMessage(); http_response_code(422); }
    }
    if ($record['deleted_at']!==null && $kind!=='customer') redirect($kind,['id'=>$id]);
    $invoiceCount=$kind==='customer'?(int)Database::one('SELECT COUNT(*) n FROM service_orders WHERE customer_id=?',[$id])['n']:0;
    render('record-delete',compact('record','kind','label','error','invoiceCount')); return;
}
if ($page==='dashboard') {
    if ($method!=='GET') abort_page(405);
    $stats=Orders::summary($user);
    $admin=$user['role']==='admin';
    $low=$admin ? Database::one('SELECT COUNT(*) n FROM spare_parts WHERE stock>0 AND stock<=minimum_stock AND deleted_at IS NULL')['n'] : null;
    $complaintCount=$admin ? Database::one('SELECT COUNT(*) n FROM service_complaints')['n'] : null;
    $recent=array_slice(Orders::listing($user),0,6);
    $customerBookingVisible=$user['role']==='customer' && Bookings::customerVisible();
    render('dashboard',compact('stats','low','complaintCount','recent','customerBookingVisible')); return;
}
if (in_array($page,['orders','invoices'],true)) {
    if ($method==='POST' && $user['role']!=='admin') abort_page(403);
    try { $q=Validate::text($_GET,'q',150,false); $status=Validate::text($_GET,'status',40,false); } catch(ValidationException) { abort_page(400); }
    if (!Orders::validStatusFilter($status)) abort_page(400);
    $p=max(1,min(100000,(int)(is_scalar($_GET['p']??1)?($_GET['p']??1):1)));
    if ($method==='POST') {
        if (!Orders::get($id,$user)) abort_page(404);
        try {
            Orders::changePayment($id,$_POST,$user);
            flash('Status pembayaran berhasil diperbarui.');
            redirect($page,['q'=>$q,'status'=>$status,'p'=>$p]);
        } catch (ValidationException $e) { $error=$e->getMessage(); http_response_code(422); }
    }
    $orders=Orders::listing($user,$q,$status?:null,$p,$page==='invoices');
    render('orders',compact('orders','page','q','status','p','error')); return;
}
if (in_array($page,['order','invoice','invoice-pdf','success'],true)) {
    if ($method==='POST' && $page!=='invoice') abort_page(405);
    if ($method==='POST' && $user['role']!=='admin') abort_page(403);
    $order=Orders::get($id,$user); if (!$order) abort_page(404);
    if ($method==='POST') {
        try {
            Orders::changePayment($id,$_POST,$user);
            flash('Status pembayaran berhasil diperbarui.');
            redirect('invoice',['id'=>$id]);
        } catch (ValidationException $e) {
            $error=$e->getMessage(); http_response_code(422);
            $order=Orders::get($id,$user); if (!$order) abort_page(404);
        }
    }
    if (in_array($page,['invoice','invoice-pdf'],true)) {
        require ROOT.'/app/InvoicePdf.php';
        $pdfAvailable=InvoicePdf::available();
        $invoiceParts=Database::all('SELECT p.name,sop.quantity,p.unit,sop.unit_sale_price FROM service_order_parts sop JOIN spare_parts p ON p.id=sop.spare_part_id WHERE sop.service_order_id=? AND sop.quantity>0 ORDER BY p.name,p.id',[$id]);
        if ($page==='invoice') { render('invoice',compact('order','invoiceParts','pdfAvailable','error')); return; }
        if (!$pdfAvailable) abort_page(503);
        session_write_close();
        $pdf=InvoicePdf::make($order,$invoiceParts);
        $filename=InvoicePdf::filename($order);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="'.$filename.'"');
        echo $pdf;
        return;
    }
    $parts=[]; $available=[]; $complaints=[];
    if ($user['role']==='admin') {
        $parts=Database::all('SELECT sop.*,p.name,p.sku,p.unit,p.stock,p.deleted_at FROM service_order_parts sop JOIN spare_parts p ON p.id=sop.spare_part_id WHERE sop.service_order_id=? ORDER BY p.name',[$id]);
        $available=Database::all('SELECT p.*,COALESCE(sop.quantity,0) allocated FROM spare_parts p LEFT JOIN service_order_parts sop ON sop.spare_part_id=p.id AND sop.service_order_id=? WHERE p.deleted_at IS NULL AND p.stock>0 ORDER BY p.name',[$id]);
    } else {
        $complaints=ServiceComplaints::history($id);
    }
    render('order',compact('order','page','parts','available','complaints','error')); return;
}
if ($page==='service-status') {
    $statusOrder=Orders::get($id,$user); if (!$statusOrder) abort_page(404);
    $returnTo=($method==='POST'?($_POST['return_to']??'order'):($_GET['return_to']??'order'));
    if (!is_string($returnTo) || !in_array($returnTo,['order','orders','bookings'],true)) abort_page(400);
    $statusBackParams=['id'=>$id]; $statusRouteParams=['id'=>$id,'return_to'=>$returnTo];
    if ($returnTo==='orders') {
        try {
            $returnQuery=Validate::text($_GET,'q',150,false); $returnStatus=Validate::text($_GET,'filter_status',40,false);
            $returnPage=Validate::integer($_GET['p']??1,1,100000);
            if (!Orders::validStatusFilter($returnStatus)) throw new ValidationException('Filter tidak valid.');
        } catch(ValidationException) { abort_page(400); }
        $statusBackParams=['q'=>$returnQuery,'status'=>$returnStatus,'p'=>$returnPage];
        $statusRouteParams+=['q'=>$returnQuery,'filter_status'=>$returnStatus,'p'=>$returnPage];
    }
    if ($returnTo==='bookings') {
        try {
            $returnDay=Validate::date($_GET['day']??null);
            $returnPage=Validate::integer($_GET['p']??1,1,100000);
        } catch(ValidationException) { abort_page(400); }
        $statusBackParams=['day'=>$returnDay,'p'=>$returnPage];
        $statusRouteParams+=$statusBackParams;
    }
    if ($method==='POST') {
        try {
            Orders::changeStatus($id,$_POST,$user);
            flash('Status servis berhasil diperbarui.');
            redirect($returnTo,$statusBackParams);
        } catch(ValidationException $e) { $error=$e->getMessage(); http_response_code(422); }
    } else {
        $data=['new_status'=>$statusOrder['status'],'revision'=>$statusOrder['revision'],'completed_date'=>Orders::isComplete($statusOrder)?$statusOrder['completed_date']:null,'warranty_date'=>Orders::isComplete($statusOrder)?$statusOrder['warranty_date']:null];
    }
    render('service-status',compact('statusOrder','data','returnTo','error','statusBackParams','statusRouteParams')); return;
}
// Penggunaan sparepart dikirim ke service-edit, selalu berotorisasi admin.
if ($page==='service-new' || $page==='service-edit') {
    $editing=$page==='service-edit';
    $bookingRequested=!$editing && ($_GET['booking']??'')==='1';
    $bookingAvailable=$user['role']==='admin' || Bookings::customerVisible();
    if ($bookingRequested && !$bookingAvailable) abort_page(403);
    $order=$editing?Orders::get($id,$user):null;
    if ($editing && !$order) abort_page(404);
    $lockedCustomer=null;
    if ($user['role']==='admin' && !$editing && array_key_exists('customer_id',$_GET)) {
        try { $selectedCustomerId=Validate::integer($_GET['customer_id'],1); }
        catch(ValidationException) { abort_page(400); }
        $lockedCustomer=Database::one('SELECT c.id,c.name,c.address,u.phone FROM customers c JOIN users u ON u.id=c.user_id WHERE c.id=? AND c.deleted_at IS NULL',[$selectedCustomerId]);
        if (!$lockedCustomer) abort_page(404);
    }
    if ($method==='POST') {
        try {
            $action=Validate::text($_POST,'action',30,false);
            if ($editing && $action==='allocate') {
                Inventory::allocate($id,Validate::integer($_POST['part_id']??'',1),Validate::integer($_POST['quantity']??''),Validate::integer($_POST['expected']??''),$user);
                flash('Penggunaan sparepart disimpan. Stok dan histori telah diperbarui.'); redirect('order',['id'=>$id]);
            }
            if ($editing) { Orders::update($id,$_POST,$user); flash('Perubahan servis berhasil disimpan.'); redirect('order',['id'=>$id]); }
            $submission=$_POST;
            if ($bookingRequested) {
                if (Bookings::fromForm($submission)===null) throw new ValidationException('Isi tanggal dan jam booking.');
                $submission['location']='Home Service';
            }
            if ($lockedCustomer) {
                if (array_key_exists('customer_id',$submission) && Validate::integer($submission['customer_id'],1)!==(int)$lockedCustomer['id']) throw new ValidationException('Konsumen pesanan tidak sesuai dengan halaman yang dibuka.');
                $submission['customer_id']=$lockedCustomer['id'];
            }
            $newId=Orders::create($submission,$user); redirect('success',['id'=>$newId]);
        } catch(ValidationException $e) {
            $error=$e->getMessage(); http_response_code(422);
            if ($editing && ($_POST['action']??'')==='allocate') {
                $parts=Database::all('SELECT sop.*,p.name,p.sku,p.unit,p.stock,p.deleted_at FROM service_order_parts sop JOIN spare_parts p ON p.id=sop.spare_part_id WHERE sop.service_order_id=?',[$id]);
                $available=Database::all('SELECT p.*,COALESCE(sop.quantity,0) allocated FROM spare_parts p LEFT JOIN service_order_parts sop ON sop.spare_part_id=p.id AND sop.service_order_id=? WHERE p.deleted_at IS NULL AND p.stock>0 ORDER BY p.name',[$id]);
                render('order',compact('order','page','parts','available','error')); return;
            }
        }
    } else {
        $profile=Orders::customer($user);
        $data=$order??['received_date'=>Clock::today(),'customer_name'=>$profile['name']??'','contact_phone'=>$profile['phone']??'','address'=>$profile['address']??'','location'=>'Bengkel','status'=>'Diterima'];
        $data['submission_key']=token();
        if ($order) $data['accessories']=json_decode($order['accessories'],true);
        if (!empty($order['scheduled_at'])) {
            $data['booking_date']=substr($order['scheduled_at'],0,10);
            $data['booking_time']=substr($order['scheduled_at'],11,5);
        }
    }
    $customers=$user['role']==='admin' && !$editing && !$lockedCustomer?Database::all('SELECT c.id,c.name,c.address,u.phone FROM customers c JOIN users u ON u.id=c.user_id WHERE c.deleted_at IS NULL ORDER BY c.name'):[];
    if ($lockedCustomer) $data['customer_id']=$lockedCustomer['id'];
    if ($user['role']==='admin' && !$editing) {
        foreach($lockedCustomer?[$lockedCustomer]:$customers as $customer) if(($data['customer_id']??'')==$customer['id']) {
            foreach(['customer_name'=>'name','contact_phone'=>'phone','address'=>'address'] as $field=>$source) {
                if (!array_key_exists($field,$data) || (is_string($data[$field]) && trim($data[$field])==='')) $data[$field]=$customer[$source];
            }
            break;
        }
    }
    render('service-form',compact('data','editing','error','id','customers','lockedCustomer','bookingRequested','bookingAvailable')); return;
}
if ($page==='customers') {
    if ($method!=='GET') abort_page(405);
    try { $q=Validate::text($_GET,'q',150,false); } catch(ValidationException) { abort_page(400); }
    $phone=$q; try{$phone=Validate::phone($q);}catch(ValidationException){}
    $p=max(1,min(100000,(int)(is_scalar($_GET['p']??1)?($_GET['p']??1):1)));
    $deleted=($_GET['deleted']??'')==='1';
    $customers=Database::all('SELECT c.*,u.phone,(SELECT COUNT(*) FROM service_orders s WHERE s.customer_id=c.id) total FROM customers c JOIN users u ON u.id=c.user_id WHERE (c.name LIKE ? OR u.phone LIKE ?) AND c.deleted_at IS '.($deleted?'NOT NULL':'NULL').' ORDER BY c.id DESC LIMIT 20 OFFSET '.(($p-1)*20),['%'.$q.'%','%'.$phone.'%']);
    render('customers',compact('customers','q','p','deleted')); return;
}
if (in_array($page,['customer','customer-edit','customer-new'],true)) {
    $editing=$page!=='customer-new';
    $customer=$editing?Database::one('SELECT c.*,u.phone FROM customers c JOIN users u ON u.id=c.user_id WHERE c.id=?',[$id]):null;
    if ($editing && !$customer) abort_page(404);
    if ($editing && $page!=='customer' && $customer['deleted_at']!==null) abort_page(404);
    if ($page==='customer') {
        if ($method!=='GET') abort_page(405);
        $orders=Database::all('SELECT * FROM service_orders WHERE customer_id=? ORDER BY id DESC LIMIT 100',[$id]); render('customer',compact('customer','orders')); return;
    }
    if ($method==='POST') {
        try { $saved=Customers::save($editing?$id:null,$_POST,$user); if (!$editing) $saved=(int)Database::one('SELECT id FROM customers WHERE user_id=?',[$saved])['id']; flash('Informasi konsumen berhasil disimpan.'); redirect('customer',['id'=>$saved]); }
        catch(ValidationException $e) { $error=$e->getMessage(); http_response_code(422); }
    } else $data=$customer??[];
    render('customer-form',compact('data','editing','error','id')); return;
}
if ($page==='part-categories') {
    $category=$id?Database::one('SELECT id,name FROM spare_part_categories WHERE id=?',[$id]):null;
    if ($id && !$category) abort_page(404);
    if ($method==='POST') {
        try {
            if (($_POST['action']??'')==='delete') {
                if (!$category || ($_POST['confirm']??'')!=='1') throw new ValidationException('Centang konfirmasi penghapusan kategori.');
                PartCategories::delete($id,$user);
                flash('Kategori sparepart berhasil dihapus.');
            } else {
                PartCategories::save($id?:null,$_POST,$user);
                flash($id?'Kategori sparepart berhasil diperbarui.':'Kategori sparepart berhasil ditambahkan.');
            }
            redirect('part-categories');
        } catch (ValidationException $e) { $error=$e->getMessage(); http_response_code(422); }
    }
    $categories=PartCategories::listing();
    render('part-categories',compact('categories','category','data','error')); return;
}
if ($page==='parts') {
    if ($method!=='GET') abort_page(405);
    try {
        $q=Validate::text($_GET,'q',150,false);
        $categoryFilter=($_GET['category_id']??'')===''?null:Validate::integer($_GET['category_id'],1);
    } catch(ValidationException) { abort_page(400); }
    $p=max(1,min(100000,(int)(is_scalar($_GET['p']??1)?($_GET['p']??1):1)));
    $deleted=($_GET['deleted']??'')==='1';
    $archived=!$deleted && ($_GET['archived']??'')==='1';
    $low=!$deleted && !$archived && ($_GET['low']??'')==='1';
    $condition=$deleted?'deleted_at IS NOT NULL':('deleted_at IS NULL AND stock'.($archived?'=0':'>0'));
    $like='%'.$q.'%';
    $params=[$like,$like,$like,$like];
    if ($categoryFilter!==null) {
        $condition.=' AND p.category_id=?';
        $params[]=$categoryFilter;
    }
    $parts=Database::all('SELECT p.*,c.name category_name FROM spare_parts p LEFT JOIN spare_part_categories c ON c.id=p.category_id WHERE (p.sku LIKE ? OR p.name LIKE ? OR p.part_type LIKE ? OR p.description LIKE ?) AND '.$condition.($low?' AND stock<=minimum_stock':'').' ORDER BY p.id DESC LIMIT 20 OFFSET '.(($p-1)*20),$params);
    $categories=PartCategories::listing();
    render('parts',compact('parts','q','p','low','deleted','archived','categories','categoryFilter')); return;
}
if (in_array($page,['part','part-new','part-edit'],true)) {
    $editing=$page!=='part-new';
    $part=$editing?Database::one('SELECT p.*,c.name category_name FROM spare_parts p LEFT JOIN spare_part_categories c ON c.id=p.category_id WHERE p.id=?',[$id]):null;
    if ($editing && !$part) abort_page(404);
    if ($editing && $page!=='part' && $part['deleted_at']!==null) abort_page(404);
    if ($method==='POST') {
        try {
            if ($page==='part') {
                $stockAction=Validate::text($_POST,'action',20,false)?:'receive';
                if ($stockAction==='adjust') {
                    Inventory::adjust($id,Validate::integer($_POST['stock_quantity']??''),Validate::integer($_POST['stock_revision']??'',1),Validate::text($_POST,'stock_reason',180),Validate::key($_POST['stock_key']??''),$user);
                    flash('Penyesuaian stok berhasil dicatat.');
                } elseif ($stockAction==='receive') {
                    // Older open forms may still send reason; never convert old supplier notes into a part type.
                    $partType=array_key_exists('part_type',$_POST)?Validate::text($_POST,'part_type',180):null;
                    $receiptReason=$partType??Validate::text($_POST,'reason',180);
                    Inventory::receive($id,Validate::integer($_POST['quantity']??'',1),$receiptReason,Validate::key($_POST['operation_key']??''),$user,$partType);
                    flash('Stok masuk berhasil dicatat.');
                } else throw new ValidationException('Tindakan stok tidak valid.');
                redirect('part',['id'=>$id]);
            }
            $saved=Inventory::save($editing?$id:null,$_POST,$user); flash('Data sparepart berhasil disimpan.'); redirect('part',['id'=>$saved]);
        } catch(ValidationException $e) { $error=$e->getMessage(); http_response_code(422); }
    } else $data=$part??['minimum_stock'=>3,'unit'=>'pcs'];
    if ($page==='part') {
        $p=max(1,min(100000,(int)(is_scalar($_GET['p']??1)?($_GET['p']??1):1)));
        $movements=Database::all('SELECT m.*,s.invoice_number,u.phone actor_phone FROM stock_movements m LEFT JOIN service_orders s ON s.id=m.service_order_id JOIN users u ON u.id=m.actor_id WHERE m.spare_part_id=? ORDER BY m.id DESC LIMIT 20 OFFSET '.(($p-1)*20),[$id]);
        $data['operation_key']??=token(); $data['stock_key']??=token();
        $data['part_type']??=$part['part_type'];
        $data['stock_revision']??=$part['revision']; $data['stock_quantity']??=$part['stock'];
        render('part',compact('part','movements','data','error','p')); return;
    }
    $categories=PartCategories::listing();
    render('part-form',compact('data','editing','error','id','part','categories')); return;
}
abort_page(404);
