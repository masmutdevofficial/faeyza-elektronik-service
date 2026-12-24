<?php
declare(strict_types=1);
final class ValidationException extends RuntimeException {}
final class Clock {
    public static function today(): string {
        $test=getenv('TEST_DATE');
        return getenv('APP_ENV')==='testing' && $test && preg_match('/^\d{4}-\d{2}-\d{2}$/D',$test) ? $test : date('Y-m-d');
    }
}
final class Validate {
    public static function password(array $d,string $key='password',int $minimum=0): string {
        $v=$d[$key]??null;
        if(!is_string($v) || !mb_check_encoding($v,'UTF-8') || mb_strlen($v)<$minimum || strlen($v)>72 || str_contains($v,"\0")) throw new ValidationException('Password minimal '.$minimum.' karakter, maksimal 72 byte, dan tidak mengandung karakter null.');
        return $v;
    }
    public static function text(array $d,string $key,int $max=4000,bool $required=true): string {
        $v=$d[$key]??'';
        if (!is_string($v) && !is_numeric($v)) throw new ValidationException('Format '.$key.' tidak valid.');
        $v=trim((string)$v);
        if (($required && $v==='') || mb_strlen($v)>$max) throw new ValidationException('Kolom '.$key.' wajib diisi dan maksimal '.$max.' karakter.');
        return $v;
    }
    public static function phone(mixed $value): string {
        if (!is_string($value)) throw new ValidationException('Nomor HP tidak valid.');
        $v=preg_replace('/[\s().-]/','',trim($value));
        if (str_starts_with($v,'+')) $v=substr($v,1);
        if (str_starts_with($v,'0')) $v='62'.substr($v,1);
        if (!preg_match('/^628[1-9][0-9]{6,10}$/D',$v)) throw new ValidationException('Gunakan nomor HP Indonesia yang valid, misalnya 08170002466.');
        return $v;
    }
    public static function integer(mixed $v,int $min=0,int $max=1000000000): int {
        if ((!is_string($v) && !is_int($v)) || !preg_match('/^\d{1,10}$/D',(string)$v) || (int)$v<$min || (int)$v>$max) throw new ValidationException('Jumlah harus bilangan bulat antara '.$min.' dan '.$max.'.');
        return (int)$v;
    }
    public static function decimal(mixed $v): ?string {
        if ($v===null || $v==='') return null;
        if (!is_scalar($v) || !preg_match('/^\d{1,12}(\.\d{1,2})?$/D',(string)$v)) throw new ValidationException('Biaya harus angka positif atau nol, maksimal 12 digit dan 2 desimal.');
        return (string)$v;
    }
    public static function date(mixed $v,bool $required=false): ?string {
        if (($v===null || $v==='') && !$required) return null;
        if (!is_string($v)) throw new ValidationException('Tanggal tidak valid.');
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
        if (!$date || $date->format('Y-m-d')!==$v || $v<'1900-01-01' || $v>'2199-12-31') throw new ValidationException('Tanggal tidak valid.');
        return $v;
    }
    public static function key(mixed $v): string {
        if (!is_string($v) || !preg_match('/^[a-f0-9]{64}$/D',$v)) throw new ValidationException('Token pengiriman tidak valid. Buka kembali formulir.');
        return $v;
    }
}
final class Auth {
    public const PASSWORD_MIN=6;
    public static function stamp(array $user): string { $version=(int)($user['session_version']??1); return hash('sha256',$user['id'].'|'.$user['phone'].'|'.$user['role'].'|'.$user['password_hash'].($version>1?'|session:'.$version:'')); }
    public static function register(array $d): int {
        $phone=Validate::phone($d['phone']??''); $name=Validate::text($d,'name',150);
        $address=Validate::text($d,'address'); $password=Validate::password($d,'password',self::PASSWORD_MIN);
        try { return Database::tx(function() use($phone,$name,$address,$password) {
            Database::query('INSERT INTO users(phone,password_hash,role) VALUES (?,?,?)',[$phone,password_hash($password,PASSWORD_DEFAULT),'customer']);
            $id=Database::id(); Database::query('INSERT INTO customers(user_id,name,address) VALUES (?,?,?)',[$id,$name,$address]); return $id;
        }); } catch(mysqli_sql_exception $e) { if ($e->getCode()===1062) throw new ValidationException('Nomor HP sudah terdaftar. Hubungi bengkel jika perlu pemulihan akun.'); throw $e; }
    }
    public static function login(string $phone,string $password,string $ip): array {
        // Dua bucket membatasi percobaan per nomor dan per IP, termasuk akun yang belum ada.
        try { $normalized=Validate::phone($phone); } catch(ValidationException) { $normalized='invalid'; }
        $keys=[hash('sha256','phone:'.$normalized),hash('sha256','ip:'.$ip)]; sort($keys);
        $allowed=Database::tx(function() use($keys) {
            $rows=[];
            foreach ($keys as $key) {
                Database::query('INSERT IGNORE INTO login_limits(bucket,attempts,window_started) VALUES (?,0,NOW())',[$key]);
                $r=Database::one('SELECT *,TIMESTAMPDIFF(SECOND,window_started,NOW()) age FROM login_limits WHERE bucket=? FOR UPDATE',[$key]);
                if ((int)$r['age']>=900) { Database::query('UPDATE login_limits SET attempts=0,window_started=NOW() WHERE bucket=?',[$key]); $r['attempts']=0; }
                $rows[$key]=$r;
            }
            foreach ($rows as $r) if ((int)$r['attempts']>=8) return false;
            foreach ($keys as $key) Database::query('UPDATE login_limits SET attempts=attempts+1 WHERE bucket=?',[$key]);
            return true;
        });
        if (!$allowed) throw new ValidationException('Terlalu banyak percobaan login. Coba kembali dalam 15 menit.');
        $u=Database::one('SELECT u.*,c.deleted_at customer_deleted_at FROM users u LEFT JOIN customers c ON c.user_id=u.id WHERE u.phone=?',[$normalized]);
        // Hash dummy menjaga proses verifikasi tetap dilakukan untuk nomor yang tidak terdaftar.
        $hash=$u['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        if (!password_verify($password,$hash) || !$u || ($u['role']==='customer' && $u['customer_deleted_at']!==null)) throw new ValidationException('Nomor HP atau password salah.');
        if (password_needs_rehash($hash,PASSWORD_DEFAULT)) {
            $newHash=password_hash($password,PASSWORD_DEFAULT);
            if (Database::query('UPDATE users SET password_hash=? WHERE id=? AND password_hash=?',[$newHash,$u['id'],$hash])->affected_rows!==1) throw new ValidationException('Akun berubah. Silakan masuk kembali.');
            $u['password_hash']=$newHash;
        }
        // Bucket IP tetap menghitung percobaan agar login sukses tidak mereset proteksi brute force IP.
        Database::query('UPDATE login_limits SET attempts=0 WHERE bucket=?',[hash('sha256','phone:'.$normalized)]);
        return $u;
    }
    public static function admin(array $actor): void { if (($actor['role']??'')!=='admin') throw new ValidationException('Akses admin diperlukan.'); }
}
final class Accounts {
    public static function verifyCurrent(array $actor,array $d): array {
        $user=Database::one('SELECT * FROM users WHERE id=?',[$actor['id']]);
        if (!$user) throw new ValidationException('Akun tidak ditemukan.');
        return Auth::login($user['phone'],Validate::password($d,'current_password',1),$_SERVER['REMOTE_ADDR']??'account-change');
    }
    private static function newPassword(array $d): string {
        $password=Validate::password($d,'new_password',Auth::PASSWORD_MIN);
        if ($password!==Validate::password($d,'password_confirm',Auth::PASSWORD_MIN)) throw new ValidationException('Konfirmasi password tidak sama.');
        return $password;
    }
    public static function changePassword(array $d,array $actor): array {
        $password=self::newPassword($d); $verified=self::verifyCurrent($actor,$d);
        return Database::tx(function() use($verified,$password) {
            $user=Database::one('SELECT * FROM users WHERE id=? FOR UPDATE',[$verified['id']]);
            if (!$user || !hash_equals($verified['password_hash'],$user['password_hash'])) throw new ValidationException('Akun berubah. Silakan masuk kembali.');
            $user['password_hash']=password_hash($password,PASSWORD_DEFAULT);
            Database::query('UPDATE users SET password_hash=? WHERE id=?',[$user['password_hash'],$user['id']]);
            return $user;
        });
    }
    public static function changePhone(array $d,array $actor): array {
        Auth::admin($actor); $phone=Validate::phone($d['phone']??''); $verified=self::verifyCurrent($actor,$d);
        try { return Database::tx(function() use($verified,$phone) {
            $user=Database::one('SELECT * FROM users WHERE id=? FOR UPDATE',[$verified['id']]);
            if (!$user || $user['role']!=='admin' || !hash_equals($verified['password_hash'],$user['password_hash'])) throw new ValidationException('Akun berubah. Silakan masuk kembali.');
            Database::query('UPDATE users SET phone=? WHERE id=?',[$phone,$user['id']]);
            $user['phone']=$phone; return $user;
        }); } catch(mysqli_sql_exception $e) { if ($e->getCode()===1062) throw new ValidationException('Nomor HP sudah digunakan akun lain.'); throw $e; }
    }
    public static function resetCustomerPassword(int $customerId,array $d,array $actor): void {
        Auth::admin($actor); $password=self::newPassword($d); $verified=self::verifyCurrent($actor,$d);
        Database::tx(function() use($customerId,$verified,$password) {
            $admin=Database::one('SELECT * FROM users WHERE id=? FOR UPDATE',[$verified['id']]);
            if (!$admin || $admin['role']!=='admin' || !hash_equals($verified['password_hash'],$admin['password_hash'])) throw new ValidationException('Akun admin berubah. Silakan masuk kembali.');
            $customer=Database::one("SELECT u.id FROM customers c JOIN users u ON u.id=c.user_id WHERE c.id=? AND u.role='customer' AND c.deleted_at IS NULL FOR UPDATE",[$customerId]);
            if (!$customer) throw new ValidationException('Konsumen tidak ditemukan.');
            Database::query('UPDATE users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$customer['id']]);
        });
    }
}
final class Bookings {
    public static function customerVisible(): bool {
        return (int)(Database::one('SELECT customer_booking_visible FROM booking_settings WHERE id=1')['customer_booking_visible']??1)===1;
    }

    public static function setCustomerVisible(array $data,array $actor): void {
        Auth::admin($actor);
        $visible=Validate::integer($data['customer_booking_visible']??null,0,1);
        self::transaction(fn()=>Database::query('INSERT INTO booking_settings(id,customer_booking_visible) VALUES (1,?) ON DUPLICATE KEY UPDATE customer_booking_visible=?',[$visible,$visible]));
    }

    public static function fromForm(array $data): ?string {
        $date=Validate::date($data['booking_date']??null);
        $time=Validate::text($data,'booking_time',5,false);
        if ($date===null && $time==='') return null;
        if ($date===null || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$time)) {
            throw new ValidationException('Isi tanggal dan jam booking.');
        }
        return $date.' '.$time.':00';
    }

    public static function transaction(callable $callback): mixed {
        $database=Database::one('SELECT DATABASE() name')['name'];
        $lock='faeyza:booking:'.substr(hash('sha256',$database),0,40);
        if ((int)Database::one('SELECT GET_LOCK(?,5) acquired',[$lock])['acquired']!==1) {
            throw new ValidationException('Jadwal sedang diperbarui. Silakan coba lagi.');
        }
        try { return Database::tx($callback); }
        finally { Database::query('SELECT RELEASE_LOCK(?)',[$lock]); }
    }

    public static function requireAvailable(string $schedule,int $exclude=0,bool $requireFuture=true): void {
        $now=Clock::today().' '.date('H:i:00');
        if ($requireFuture && $schedule<$now) throw new ValidationException('Pilih tanggal dan jam booking yang belum lewat.');
        $start=new DateTimeImmutable($schedule);
        $after=$start->modify('-3 hours')->format('Y-m-d H:i:s');
        $before=$start->modify('+3 hours')->format('Y-m-d H:i:s');
        $conflict=Database::one("SELECT id FROM service_orders WHERE scheduled_at>? AND scheduled_at<? AND status<>'Dibatalkan' AND id<>? LIMIT 1",[$after,$before,$exclude]);
        if ($conflict) throw new ValidationException('Jadwal bentrok. Pilih jam atau tanggal lain dengan selisih minimal 3 jam.');
    }
}
final class Orders {
    public const COMPLETED_STATUSES=['Selesai','Sudah Diambil'];
    public const WARRANTY_FILTER='warranty';
    public const STATUS_GROUPS=[
        'new'=>['Menunggu Konfirmasi','Diterima'],
        'working'=>['Menunggu Konfirmasi','Diterima','Dalam Pengerjaan','Menunggu Sparepart'],
        'done'=>self::COMPLETED_STATUSES,
    ];
    public const STATUSES=['Menunggu Konfirmasi','Diterima','Dalam Pengerjaan','Menunggu Sparepart','Selesai','Sudah Diambil','Dibatalkan'];
    public const ITEMS=['TV','Speaker Aktif Bluetooth','Amplifier','Mixer Audio','Kipas Angin','Laptop','STB','Home Theatre'];
    public const BRANDS=['SONY','LG','Samsung','Sharp','Polytron','Coocaa','Aqua','Toshiba','Panasonic','Philips'];
    public const ACCESSORIES=['Kabel Power','Remote','Adaptor / Charger','Battery','Bracket'];
    public static function customer(array $actor): ?array { return Database::one('SELECT c.*,u.phone FROM customers c JOIN users u ON u.id=c.user_id WHERE c.user_id=? AND c.deleted_at IS NULL',[$actor['id']]); }
    public static function isComplete(array $order): bool { return in_array($order['status']??'',self::COMPLETED_STATUSES,true); }
    public static function hasActiveWarranty(array $order): bool {
        $today=Clock::today();
        return self::isComplete($order)
            && !empty($order['completed_date']) && $order['completed_date']<=$today
            && !empty($order['warranty_date']) && $order['warranty_date']>=$today;
    }
    private static function activeWarrantyFilter(): array {
        $today=Clock::today();
        $statuses=implode(',',array_fill(0,count(self::COMPLETED_STATUSES),'?'));
        return ["s.status IN ($statuses) AND s.completed_date<=? AND s.warranty_date>=?",[...self::COMPLETED_STATUSES,$today,$today]];
    }
    public static function validStatusFilter(string $status): bool {
        return $status==='' || $status===self::WARRANTY_FILTER || isset(self::STATUS_GROUPS[$status]) || in_array($status,self::STATUSES,true);
    }
    public static function get(int $id,array $actor,bool $lock=false): ?array {
        $sql='SELECT s.*,c.user_id FROM service_orders s JOIN customers c ON c.id=s.customer_id WHERE s.id=?'; $p=[$id];
        if ($actor['role']!=='admin') { $sql.=' AND c.user_id=? AND c.deleted_at IS NULL'; $p[]=$actor['id']; }
        return Database::one($sql.($lock?' FOR UPDATE':''),$p);
    }
    private static function fields(array $d): array {
        $fields=[]; $fields['received_date']=Validate::date($d['received_date']??'',true);
        foreach (['customer_name'=>150,'address'=>4000,'model'=>120,'complaint'=>4000] as $key=>$max) $fields[$key]=Validate::text($d,$key,$max);
        $fields['contact_phone']=Validate::phone($d['contact_phone']??'');
        foreach (['item_name'=>self::ITEMS,'brand'=>self::BRANDS] as $key=>$options) {
            $v=Validate::text($d,$key,120);
            if ($v==='Lainnya') $v=Validate::text($d,$key.'_custom',120);
            elseif (!in_array($v,$options,true)) throw new ValidationException('Pilihan '.$key.' tidak valid. Gunakan Lainnya untuk pilihan khusus.');
            $fields[$key]=$v;
        }
        $fields['serial_number']=Validate::text($d,'serial_number',150,false);
        $fields['notes']=Validate::text($d,'notes',4000,false);
        $fields['location']=Validate::text($d,'location',30);
        if (!in_array($fields['location'],['Bengkel','Home Service'],true)) throw new ValidationException('Lokasi pengerjaan tidak valid.');
        $access=$d['accessories']??[];
        if (!is_array($access) || count($access)>6) throw new ValidationException('Kelengkapan tidak valid.');
        foreach ($access as $v) if (!is_string($v) || !in_array($v,array_merge(self::ACCESSORIES,['Lainnya']),true)) throw new ValidationException('Kelengkapan tidak valid.');
        if (in_array('Lainnya',$access,true)) { $access=array_values(array_diff($access,['Lainnya'])); $access[]=Validate::text($d,'accessories_custom',200); }
        $fields['accessories']=json_encode(array_values(array_unique($access)),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        return $fields;
    }
    private static function completionFields(array $d,string $receivedDate): array {
        $status=Validate::text($d,'status',40);
        if (!in_array($status,self::STATUSES,true)) throw new ValidationException('Status tidak valid.');
        $complete=self::isComplete(['status'=>$status]);
        $done=$complete?Validate::date($d['completed_date']??null):null; $warranty=$complete?Validate::date($d['warranty_date']??null):null;
        if ($complete && !$done) throw new ValidationException('Tanggal selesai wajib untuk servis selesai/diambil.');
        if ($done && $done<$receivedDate) throw new ValidationException('Tanggal selesai tidak boleh sebelum tanggal masuk.');
        if ($warranty && (!$done || $warranty<$done)) throw new ValidationException('Garansi harus setelah atau sama dengan tanggal selesai.');
        return ['status'=>$status,'completed_date'=>$done,'warranty_date'=>$warranty];
    }
    private static function adminFields(array $d,array $fields): array {
        $values=self::completionFields($d,$fields['received_date']);
        $values+=['total_cost'=>Validate::decimal($d['total_cost']??null),'technician_notes'=>Validate::text($d,'technician_notes',4000,false)];
        foreach (['is_paid','show_invoice_parts','show_invoice_part_prices'] as $key) {
            if (array_key_exists($key,$d)) $values[$key]=Validate::integer($d[$key],0,1);
        }
        if (array_key_exists('show_workshop_signature',$d)) {
            $visible=Validate::integer($d['show_workshop_signature'],0,1);
            if (self::isComplete($values)) $values['show_workshop_signature']=$visible;
        }
        return $values;
    }
    private static function validatePayment(array $fields): void {
        if (!empty($fields['is_paid']) && $fields['total_cost']===null) {
            throw new ValidationException('Isi total biaya sebelum menandai nota sudah dibayar.');
        }
    }
    public static function signatureVisible(array $order): bool {
        return self::isComplete($order) && (int)($order['show_workshop_signature']??1)===1;
    }
    public static function create(array $d,array $actor): int {
        if ($actor['role']!=='admin') foreach(['total_cost','status','completed_date','warranty_date','technician_notes','invoice_number','role','customer_id','show_workshop_signature','is_paid','show_invoice_parts','show_invoice_part_prices'] as $key) if (array_key_exists($key,$d)) throw new ValidationException('Kolom khusus admin tidak boleh dikirim konsumen.');
        $key=Validate::key($d['submission_key']??'');
        if ($actor['role']==='admin') {
            $customer=Database::one('SELECT c.id,c.name,c.address,u.phone FROM customers c JOIN users u ON u.id=c.user_id WHERE c.id=? AND c.deleted_at IS NULL',[Validate::integer($d['customer_id']??'',1)]);
            if (!$customer) throw new ValidationException('Konsumen tidak ditemukan.');
            foreach(['customer_name'=>'name','contact_phone'=>'phone','address'=>'address'] as $field=>$source) {
                if (!array_key_exists($field,$d) || (is_string($d[$field]) && trim($d[$field])==='')) $d[$field]=$customer[$source];
            }
        }
        $fields=self::fields($d);
        if ($actor['role']==='admin') {
            $fields+=self::adminFields($d,$fields);
            self::validatePayment($fields);
        } else { $customer=self::customer($actor); $fields+=['status'=>'Menunggu Konfirmasi','completed_date'=>null,'warranty_date'=>null,'total_cost'=>null,'technician_notes'=>'']; }
        if (!$customer) throw new ValidationException('Akun konsumen tidak ditemukan.');
        $schedule=Bookings::fromForm($d);
        $save=function() use($customer,$key,$fields,$schedule,$actor) {
            // Lock pemilik juga menserialisasi retry token pengiriman untuk konsumen yang sama.
            $owner=Database::one('SELECT id,deleted_at FROM customers WHERE id=? FOR UPDATE',[$customer['id']]);
            if (!$owner || $owner['deleted_at']!==null) throw new ValidationException('Konsumen tidak aktif.');
            $existing=Database::one('SELECT id FROM service_orders WHERE customer_id=? AND submission_key=?',[$customer['id'],$key]);
            if ($existing) return (int)$existing['id'];
            if ($schedule!==null && $actor['role']==='customer' && !Bookings::customerVisible()) {
                throw new ValidationException('Booking servis sedang dinonaktifkan.');
            }
            if ($schedule!==null && $fields['status']!=='Dibatalkan') Bookings::requireAvailable($schedule);
            $date=Clock::today();
            Database::query('INSERT IGNORE INTO invoice_sequences(business_date,last_number) VALUES (?,0)',[$date]);
            $seq=Database::one('SELECT last_number FROM invoice_sequences WHERE business_date=? FOR UPDATE',[$date]);
            $number=(int)$seq['last_number']+1;
            Database::query('UPDATE invoice_sequences SET last_number=? WHERE business_date=?',[$number,$date]);
            $invoice='NS-'.str_replace('-','',$date).'-'.str_pad((string)$number,3,'0',STR_PAD_LEFT);
            $values=['customer_id'=>$customer['id'],'invoice_number'=>$invoice,'issued_on'=>$date,'submission_key'=>$key,'scheduled_at'=>$schedule]+$fields;
            Database::query('INSERT INTO service_orders('.implode(',',array_keys($values)).') VALUES ('.implode(',',array_fill(0,count($values),'?')).')',array_values($values));
            $orderId=Database::id();
            if ($actor['role']==='customer') OrderEmail::enqueue($orderId);
            return $orderId;
        };
        return $schedule===null?Database::tx($save):Bookings::transaction($save);
    }
    public static function update(int $id,array $d,array $actor): void {
        Auth::admin($actor); $fields=self::fields($d); $fields+=self::adminFields($d,$fields);
        $revision=Validate::integer($d['revision']??'',1);
        $scheduleSubmitted=array_key_exists('booking_date',$d)||array_key_exists('booking_time',$d);
        $schedule=$scheduleSubmitted?Bookings::fromForm($d):null;
        Bookings::transaction(function() use($id,$fields,$revision,$actor,$scheduleSubmitted,$schedule) {
            $order=Database::one('SELECT * FROM service_orders WHERE id=? FOR UPDATE',[$id]);
            if (!$order) throw new ValidationException('Servis tidak ditemukan.');
            if ((int)$order['revision']!==$revision) throw new ValidationException('Data servis telah berubah. Muat ulang halaman sebelum menyimpan.');
            $newSchedule=$scheduleSubmitted?$schedule:$order['scheduled_at'];
            $rescheduled=$newSchedule!==$order['scheduled_at'];
            if ($newSchedule!==null && $fields['status']!=='Dibatalkan' && ($rescheduled || $order['status']==='Dibatalkan')) {
                Bookings::requireAvailable($newSchedule,$id,$rescheduled);
            }
            self::validatePayment($fields+$order);
            $fields['scheduled_at']=$newSchedule;
            self::returnCancelledParts($order,$fields['status'],$actor);
            $sets=implode(',',array_map(fn($k)=>$k.'=?',array_keys($fields)));
            Database::query('UPDATE service_orders SET '.$sets.',revision=revision+1 WHERE id=?',[...array_values($fields),$id]);
        });
    }
    private static function returnCancelledParts(array $order,string $status,array $actor): void {
        if ($status!=='Dibatalkan' || $order['status']==='Dibatalkan') return;
        $parts=Database::all('SELECT * FROM service_order_parts WHERE service_order_id=? AND quantity>0 ORDER BY spare_part_id',[$order['id']]);
        foreach ($parts as $part) Inventory::allocateLocked((int)$order['id'],(int)$part['spare_part_id'],0,$actor,'Pengembalian: servis dibatalkan');
    }
    public static function changePayment(int $id,array $data,array $actor): void {
        Auth::admin($actor);
        $paid=Validate::integer($data['is_paid']??null,0,1);
        $revision=Validate::integer($data['revision']??null,1);
        Database::tx(function () use($id,$paid,$revision) {
            $order=Database::one('SELECT is_paid,total_cost,revision FROM service_orders WHERE id=? FOR UPDATE',[$id]);
            if (!$order) throw new ValidationException('Nota Service tidak ditemukan.');
            if ((int)$order['is_paid']===$paid) return;
            if ((int)$order['revision']!==$revision) throw new ValidationException('Data servis telah berubah. Periksa nota sebelum mengubah pembayaran.');
            self::validatePayment(['is_paid'=>$paid]+$order);
            Database::query('UPDATE service_orders SET is_paid=?,revision=revision+1 WHERE id=?',[$paid,$id]);
        });
    }
    private static function saveStatusLocked(array $order,array $fields,array $actor): void {
        self::returnCancelledParts($order,$fields['status'],$actor);
        Database::query('UPDATE service_orders SET status=?,completed_date=?,warranty_date=?,revision=revision+1 WHERE id=?',[
            $fields['status'],$fields['completed_date'],$fields['warranty_date'],$order['id'],
        ]);
    }
    public static function canCancelBooking(array $order,array $actor): bool {
        if (empty($order['scheduled_at']) || self::isComplete($order) || $order['status']==='Dibatalkan') return false;
        if ($actor['role']==='admin') return true;
        if ($actor['role']!=='customer' || (int)$order['user_id']!==(int)$actor['id'] || !in_array($order['status'],['Menunggu Konfirmasi','Diterima'],true)) return false;
        return Database::one('SELECT spare_part_id FROM service_order_parts WHERE service_order_id=? AND quantity>0 LIMIT 1',[$order['id']])===null;
    }
    public static function cancelBooking(int $id,array $data,array $actor): void {
        if (($data['confirm']??null)!=='1') throw new ValidationException('Centang konfirmasi pembatalan booking.');
        $revision=Validate::integer($data['revision']??null,1);
        Bookings::transaction(function() use($id,$revision,$actor) {
            $order=self::get($id,$actor,true);
            if (!$order || empty($order['scheduled_at'])) throw new ValidationException('Booking tidak ditemukan.');
            if ($order['status']==='Dibatalkan') return;
            if ((int)$order['revision']!==$revision) throw new ValidationException('Data booking telah berubah. Periksa kembali sebelum membatalkan.');
            if (!self::canCancelBooking($order,$actor)) throw new ValidationException('Booking ini tidak dapat dibatalkan melalui halaman ini.');
            self::saveStatusLocked($order,['status'=>'Dibatalkan','completed_date'=>null,'warranty_date'=>null],$actor);
        });
    }
    public static function changeStatus(int $id,array $d,array $actor): void {
        Auth::admin($actor);
        if (array_diff(array_keys($d),['csrf','revision','new_status','completed_date','warranty_date','confirm_cancel','return_to'])) throw new ValidationException('Permintaan ubah status memuat kolom yang tidak diizinkan.');
        $revision=Validate::integer($d['revision']??'',1);
        Bookings::transaction(function() use($id,$d,$actor,$revision) {
            $order=Database::one('SELECT * FROM service_orders WHERE id=? FOR UPDATE',[$id]);
            if (!$order) throw new ValidationException('Servis tidak ditemukan.');
            if ((int)$order['revision']!==$revision) throw new ValidationException('Data servis telah berubah. Muat ulang sebelum mengubah status.');
            $fields=self::completionFields(['status'=>$d['new_status']??'','completed_date'=>$d['completed_date']??null,'warranty_date'=>$d['warranty_date']??null],$order['received_date']);
            if ($order['scheduled_at']!==null && $order['status']==='Dibatalkan' && $fields['status']!=='Dibatalkan') {
                Bookings::requireAvailable($order['scheduled_at'],$id,false);
            }
            if ($fields['status']==='Dibatalkan' && $order['status']!=='Dibatalkan' && ($d['confirm_cancel']??'')!=='1') throw new ValidationException('Konfirmasi pembatalan servis dan pengembalian stok diperlukan.');
            self::saveStatusLocked($order,$fields,$actor);
        });
    }
    public static function summary(array $actor): array {
        [$activeWarranty,$params]=self::activeWarrantyFilter();
        $counts=[
            "COALESCE(SUM(s.status='Menunggu Konfirmasi'),0) waiting",
            "COALESCE(SUM(s.status='Dibatalkan'),0) cancelled",
            "COUNT(CASE WHEN $activeWarranty THEN 1 END) warranty",
        ];
        foreach (self::STATUS_GROUPS as $group=>$statuses) {
            $placeholders=implode(',',array_fill(0,count($statuses),'?'));
            $counts[]="COALESCE(SUM(s.status IN ($placeholders)),0) AS `$group`";
            array_push($params,...$statuses);
        }
        $where='c.deleted_at IS NULL';
        if ($actor['role']!=='admin') { $where.=' AND c.user_id=?'; $params[]=$actor['id']; }
        return Database::one('SELECT COUNT(*) total,'.implode(',',$counts).' FROM service_orders s JOIN customers c ON c.id=s.customer_id WHERE '.$where,$params);
    }
    public static function revenue(array $actor,string $from,string $to): array {
        Auth::admin($actor);
        return Database::all("WITH priced AS (
            SELECT s.id,COALESCE(s.completed_date,s.received_date) AS report_date,s.total_cost,
                COALESCE(SUM(p.quantity*p.unit_sale_price),0) AS sparepart_sales,
                SUM(CASE WHEN p.quantity>0 AND p.unit_sale_price IS NULL THEN 1 ELSE 0 END) AS missing_prices
            FROM service_orders s
            LEFT JOIN service_order_parts p ON p.service_order_id=s.id AND p.quantity>0
            WHERE s.is_paid=1 AND s.total_cost IS NOT NULL
                AND COALESCE(s.completed_date,s.received_date) BETWEEN ? AND ?
            GROUP BY s.id,s.completed_date,s.received_date,s.total_cost
        ), monthly AS (
            SELECT DATE_FORMAT(report_date,'%Y-%m') AS revenue_month,
                COUNT(*) AS services,
                SUM(CASE WHEN missing_prices=0 THEN total_cost-sparepart_sales END) AS amount,
                SUM(CASE WHEN missing_prices=0 THEN sparepart_sales ELSE 0 END) AS sparepart_sales,
                SUM(missing_prices>0) AS pending
            FROM priced GROUP BY revenue_month
        )
        SELECT monthly.*,SUM(services) OVER () AS total_services,SUM(amount) OVER () AS total_amount,
            SUM(sparepart_sales) OVER () AS total_sparepart_sales,SUM(pending) OVER () AS total_pending
        FROM monthly ORDER BY revenue_month",[$from,$to]);
    }
    public static function listing(array $actor,string $query='',?string $status=null,int $page=1,bool $includeArchived=false): array {
        $where=[]; $params=[];
        if ($actor['role']!=='admin') { $where[]='c.user_id=? AND c.deleted_at IS NULL'; $params[]=$actor['id']; }
        elseif (!$includeArchived) $where[]='c.deleted_at IS NULL';
        if ($query!=='') {
            $search='%'.$query.'%'; $phone=$query;
            try { $phone=Validate::phone($query); } catch(ValidationException) {}
            $numberSearch='%'.preg_replace('/^INV-(?=\d)/i','NS-',$query).'%';
            array_push($params,$numberSearch,$search,'%'.$phone.'%','%'.$phone.'%',$search,$search,$search);
            $currentName=$actor['role']==='admin'?' OR c.name LIKE ?':'';
            $where[]='(s.invoice_number LIKE ? OR s.customer_name LIKE ? OR s.contact_phone LIKE ? OR u.phone LIKE ? OR s.item_name LIKE ? OR s.brand LIKE ? OR s.model LIKE ?'.$currentName.')';
            if ($currentName!=='') $params[]=$search;
        }
        if ($status===self::WARRANTY_FILTER) {
            [$activeWarranty,$warrantyParams]=self::activeWarrantyFilter();
            $where[]=$activeWarranty;
            array_push($params,...$warrantyParams);
        } elseif ($status) {
            if (!self::validStatusFilter($status)) throw new ValidationException('Filter status tidak valid.');
            $statuses=self::STATUS_GROUPS[$status]??[$status];
            $where[]='s.status IN ('.implode(',',array_fill(0,count($statuses),'?')).')';
            array_push($params,...$statuses);
        }
        return Database::all('SELECT s.* FROM service_orders s JOIN customers c ON c.id=s.customer_id JOIN users u ON u.id=c.user_id'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY s.id DESC LIMIT 20 OFFSET '.(($page-1)*20),$params);
    }
}
final class Customers {
    public static function save(?int $id,array $d,array $actor): int {
        Auth::admin($actor);
        if ($id===null) return Auth::register($d);
        $name=Validate::text($d,'name',150); $phone=Validate::phone($d['phone']??''); $address=Validate::text($d,'address');
        $syncInvoices=Validate::integer($d['sync_invoices']??0,0,1)===1;
        try { Database::tx(function() use($id,$name,$phone,$address,$syncInvoices) {
            $c=Database::one('SELECT * FROM customers WHERE id=? AND deleted_at IS NULL FOR UPDATE',[$id]);
            if (!$c) throw new ValidationException('Konsumen tidak ditemukan.');
            Database::query('UPDATE customers SET name=?,address=? WHERE id=?',[$name,$address,$id]);
            Database::query('UPDATE users SET phone=? WHERE id=?',[$phone,$c['user_id']]);
            $invoiceFields=[];
            if ($syncInvoices || $name!==$c['name']) $invoiceFields['customer_name']=$name;
            if ($syncInvoices || $address!==$c['address']) $invoiceFields['address']=$address;
            if (!$invoiceFields) return;

            $assignments=[];
            $differences=[];
            foreach ($invoiceFields as $column=>$value) {
                $assignments[]="$column=?";
                $differences[]="BINARY $column <> BINARY ?";
            }
            $values=array_values($invoiceFields);
            // Prevent open service forms from overwriting the propagated contact with stale data.
            Database::query('UPDATE service_orders SET '.implode(',',$assignments).',revision=revision+1 WHERE customer_id=? AND ('.implode(' OR ',$differences).')',[...$values,$id,...$values]);
        }); } catch(mysqli_sql_exception $e) { if($e->getCode()===1062) throw new ValidationException('Nomor HP sudah digunakan akun lain.'); throw $e; }
        return $id;
    }
}
final class PartCategories {
    public static function listing(): array {
        return Database::all('SELECT id,name FROM spare_part_categories ORDER BY name,id');
    }

    public static function save(?int $id,array $data,array $actor): void {
        Auth::admin($actor);
        $name=Validate::text(['nama kategori'=>$data['name']??''],'nama kategori',120);
        try {
            if ($id===null) {
                Database::query('INSERT INTO spare_part_categories(name) VALUES (?)',[$name]);
                return;
            }
            $update=Database::query('UPDATE spare_part_categories SET name=? WHERE id=?',[$name,$id]);
            if (!$update->affected_rows && !Database::one('SELECT id FROM spare_part_categories WHERE id=?',[$id])) {
                throw new ValidationException('Kategori sparepart tidak ditemukan.');
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode()===1062) throw new ValidationException('Nama kategori sparepart sudah digunakan.');
            throw $e;
        }
    }

    public static function delete(int $id,array $actor): void {
        Auth::admin($actor);
        $deleted=Database::query('DELETE FROM spare_part_categories WHERE id=?',[$id]);
        if (!$deleted->affected_rows) throw new ValidationException('Kategori sparepart tidak ditemukan.');
    }
}
final class Inventory {
    public static function save(?int $id,array $d,array $actor): int {
        Auth::admin($actor);
        $fields=['sku'=>Validate::text($d,'sku',60),'name'=>Validate::text($d,'name',150),'part_type'=>array_key_exists('part_type',$d)?Validate::text($d,'part_type',180,false):null,'minimum_stock'=>Validate::integer($d['minimum_stock']??''),'unit'=>Validate::text($d,'unit',30),'purchase_price'=>Validate::decimal($d['purchase_price']??null),'sale_price'=>Validate::decimal($d['sale_price']??null)];
        $description=array_key_exists('description',$d)?Validate::text($d,'description',2000,false):null;
        $categorySubmitted=array_key_exists('category_id',$d);
        $category=$categorySubmitted && $d['category_id']!==''?Validate::integer($d['category_id'],1):null;
        try {
            if ($id) {
                $rev=Validate::integer($d['revision']??'',1);
                Database::tx(function() use($fields,$description,$categorySubmitted,$category,$id,$rev) {
                    $s=Database::query('UPDATE spare_parts SET sku=?,name=?,part_type=COALESCE(?,part_type),minimum_stock=?,unit=?,purchase_price=?,sale_price=?,description=COALESCE(?,description),category_id=IF(?,?,category_id),revision=revision+1 WHERE id=? AND revision=? AND deleted_at IS NULL',[...array_values($fields),$description,(int)$categorySubmitted,$category,$id,$rev]);
                    if (!$s->affected_rows) throw new ValidationException('Data sparepart berubah atau tidak ditemukan. Muat ulang halaman.');
                    if ($fields['sale_price']!==null) {
                        Database::query('UPDATE service_order_parts SET unit_sale_price=? WHERE spare_part_id=? AND quantity>0 AND unit_sale_price IS NULL',[$fields['sale_price'],$id]);
                    }
                });
                return $id;
            }
            $fields['part_type']??='';
            Database::query('INSERT INTO spare_parts(sku,name,part_type,minimum_stock,unit,purchase_price,sale_price,description,category_id) VALUES (?,?,?,?,?,?,?,?,?)',[...array_values($fields),$description??'',$category]);
            return Database::id();
        } catch(mysqli_sql_exception $e) {
            if ($e->getCode()===1062) throw new ValidationException('SKU sudah digunakan. Gunakan kode unik.');
            if ($e->getCode()===1452) throw new ValidationException('Kategori sparepart tidak ditemukan. Pilih kategori yang tersedia.');
            self::stockDatabaseError($e);
        }
    }
    public static function receive(int $partId,int $quantity,string $reason,string $key,array $actor,?string $partType=null): void {
        Auth::admin($actor); Validate::integer($quantity,1); Validate::key($key); $reason=Validate::text(['reason'=>$reason],'reason',180);
        if ($partType!==null) { $partType=Validate::text(['tipe sparepart'=>$partType],'tipe sparepart',180); $reason='Tipe sparepart: '.$partType; }
        Database::tx(function() use($partId,$quantity,$reason,$key,$actor,$partType) {
            $part=Database::one('SELECT * FROM spare_parts WHERE id=? FOR UPDATE',[$partId]);
            if (!$part) throw new ValidationException('Sparepart tidak ditemukan.');
            if ($part['deleted_at']!==null) throw new ValidationException('Pulihkan sparepart sebelum menambah stok.');
            $previous=Database::one('SELECT * FROM stock_movements WHERE operation_key=?',[$key]);
            if ($previous) {
                if ($partType!==null && ((int)$previous['spare_part_id']!==$partId || (int)$previous['actor_id']!==(int)$actor['id'] || (int)$previous['delta']!==$quantity || $previous['service_order_id']!==null || $previous['reason']!=='Stok masuk: '.$reason)) throw new ValidationException('Permintaan stok masuk tidak sesuai. Muat ulang halaman.');
                return;
            }
            $balance=(int)$part['stock']+$quantity;
            if ($balance>1000000000) throw new ValidationException('Stok melampaui batas.');
            Database::query('UPDATE spare_parts SET stock=?,part_type=COALESCE(?,part_type),revision=revision+1 WHERE id=?',[$balance,$partType,$partId]);
            Database::query('INSERT INTO stock_movements(spare_part_id,actor_id,delta,balance_after,reason,operation_key) VALUES (?,?,?,?,?,?)',[$partId,$actor['id'],$quantity,$balance,'Stok masuk: '.$reason,$key]);
        });
    }
    public static function adjust(int $partId,int $quantity,int $revision,string $reason,string $key,array $actor): void {
        Auth::admin($actor); Validate::integer($quantity); Validate::integer($revision,1); Validate::key($key);
        $reason=Validate::text(['reason'=>$reason],'reason',180);
        try { Database::tx(function() use($partId,$quantity,$revision,$reason,$key,$actor) {
            $part=Database::one('SELECT * FROM spare_parts WHERE id=? FOR UPDATE',[$partId]);
            if (!$part) throw new ValidationException('Sparepart tidak ditemukan.');
            if ($part['deleted_at']!==null) throw new ValidationException('Pulihkan sparepart sebelum menyesuaikan stok.');
            $previous=Database::one('SELECT * FROM stock_movements WHERE operation_key=?',[$key]);
            $description='Penyesuaian stok: '.$reason;
            if ($previous) {
                $previousReason=$description.' ('.((int)$previous['balance_after']-(int)$previous['delta']).' → '.$quantity.')';
                if ((int)$previous['spare_part_id']!==$partId || (int)$previous['actor_id']!==(int)$actor['id'] || $previous['service_order_id']!==null || (int)$previous['balance_after']!==$quantity || $previous['reason']!==$previousReason) throw new ValidationException('Permintaan stok tidak sesuai. Muat ulang halaman.');
                return;
            }
            if ((int)$part['revision']!==$revision) throw new ValidationException('Stok atau data sparepart sudah berubah. Muat ulang halaman sebelum menyesuaikan stok.');
            $old=(int)$part['stock']; $delta=$quantity-$old;
            if (!$delta) throw new ValidationException('Stok baru masih sama dengan stok tersedia.');
            Database::query('UPDATE spare_parts SET stock=?,revision=revision+1 WHERE id=?',[$quantity,$partId]);
            Database::query('INSERT INTO stock_movements(spare_part_id,actor_id,delta,balance_after,reason,operation_key) VALUES (?,?,?,?,?,?)',[$partId,$actor['id'],$delta,$quantity,$description.' ('.$old.' → '.$quantity.')',$key]);
        }); } catch(mysqli_sql_exception $e) { if ($e->getCode()===1062) throw new ValidationException('Permintaan stok sudah digunakan. Muat ulang halaman.'); throw $e; }
    }
    public static function allocate(int $orderId,int $partId,int $quantity,int $expected,array $actor): void {
        Auth::admin($actor); Validate::integer($quantity); Validate::integer($expected);
        try { Database::tx(function() use($orderId,$partId,$quantity,$expected,$actor) {
            $order=Database::one('SELECT * FROM service_orders WHERE id=? FOR UPDATE',[$orderId]);
            if (!$order) throw new ValidationException('Servis tidak ditemukan.');
            if ($order['status']==='Dibatalkan') throw new ValidationException('Servis dibatalkan. Buka kembali status servis sebelum mengalokasikan sparepart.');
            $allocation=Database::one('SELECT quantity FROM service_order_parts WHERE service_order_id=? AND spare_part_id=?',[$orderId,$partId]);
            $old=(int)($allocation['quantity']??0);
            // Retry pengiriman kuantitas sama bersifat idempotent; perubahan stale ditolak.
            if ($old===$quantity) return;
            if ($old!==$expected) throw new ValidationException('Alokasi telah berubah. Muat ulang halaman.');
            self::allocateLocked($orderId,$partId,$quantity,$actor,'Penyesuaian penggunaan servis');
        }); } catch(mysqli_sql_exception $e) { self::stockDatabaseError($e); }
    }
    private static function stockDatabaseError(mysqli_sql_exception $e): never {
        if (in_array($e->getCode(),[1054,1146],true)) throw new ValidationException('Skema persediaan belum lengkap. Hubungi pengelola untuk menjalankan migrasi database.');
        if (in_array($e->getCode(),[1142,1143],true)) throw new ValidationException('Izin database untuk menyimpan persediaan belum tersedia. Hubungi pengelola.');
        throw $e;
    }
    public static function allocateLocked(int $orderId,int $partId,int $quantity,array $actor,string $reason): void {
        // Dipanggil hanya di transaksi setelah row service_orders dikunci.
        $part=Database::one('SELECT * FROM spare_parts WHERE id=? FOR UPDATE',[$partId]);
        if (!$part) throw new ValidationException('Sparepart tidak ditemukan.');
        $usage=Database::one('SELECT * FROM service_order_parts WHERE service_order_id=? AND spare_part_id=? FOR UPDATE',[$orderId,$partId]);
        $old=(int)($usage['quantity']??0); $delta=$old-$quantity; $balance=(int)$part['stock']+$delta;
        if ($part['deleted_at']!==null && $delta<0) throw new ValidationException('Sparepart sudah dihapus. Pulihkan sebelum menambah penggunaan.');
        if (!$delta) return;
        if ($balance<0) throw new ValidationException('Stok tidak cukup. Tersedia '.$part['stock'].' '.$part['unit'].'.');
        if ($balance>1000000000) throw new ValidationException('Stok melampaui batas.');
        $unitPrice=$old>0?($usage['unit_sale_price']??$part['sale_price']):$part['sale_price'];
        Database::query('INSERT INTO service_order_parts(service_order_id,spare_part_id,quantity,unit_sale_price)
            VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE quantity=?,unit_sale_price=?',[$orderId,$partId,$quantity,$unitPrice,$quantity,$unitPrice]);
        Database::query('UPDATE spare_parts SET stock=?,revision=revision+1 WHERE id=?',[$balance,$partId]);
        Database::query('INSERT INTO stock_movements(spare_part_id,service_order_id,actor_id,delta,balance_after,reason,operation_key) VALUES (?,?,?,?,?,?,?)',[$partId,$orderId,$actor['id'],$delta,$balance,$reason.' ('.$old.' → '.$quantity.')',token()]);
    }
}
