<?php
declare(strict_types=1);

final class ServiceComplaints {
    public const STATUSES = [
        'pending'=>'Menunggu Persetujuan',
        'approved'=>'Disetujui',
        'rejected'=>'Ditolak',
        'cancelled'=>'Dibatalkan',
    ];
    public const REASON_LIMIT = 4000;

    public static function submissionError(array $order): ?string {
        if (!Orders::hasActiveWarranty($order)) return 'Pengajuan komplain hanya tersedia selama masa garansi servis berlaku.';
        if (Database::one("SELECT id FROM service_complaints WHERE service_order_id=? AND status='pending' LIMIT 1",[$order['id']])) {
            return 'Masih ada komplain yang menunggu persetujuan untuk servis ini.';
        }
        return null;
    }

    public static function submit(int $orderId,array $data,array $actor): void {
        if ($actor['role']!=='customer') throw new ValidationException('Hanya konsumen yang dapat mengajukan komplain.');
        $key=Validate::key($data['submission_key']??null);
        $reason=Validate::text($data,'reason',self::REASON_LIMIT,false);
        if ($reason==='' || !mb_check_encoding($reason,'UTF-8')) {
            throw new ValidationException('Isi alasan komplain yang valid.');
        }

        Database::tx(function () use ($orderId,$actor,$key,$reason) {
            $order=Orders::get($orderId,$actor,true);
            if (!$order) throw new ValidationException('Servis tidak ditemukan.');
            if (Database::one('SELECT id FROM service_complaints WHERE service_order_id=? AND submission_key=?',[$orderId,$key])) return;
            // Kunci baris servis di atas menserialisasi pengajuan baru untuk servis yang sama.
            $error=self::submissionError($order);
            if ($error!==null) throw new ValidationException($error);
            Database::query('INSERT INTO service_complaints(service_order_id,submission_key,reason) VALUES (?,?,?)',[$orderId,$key,$reason]);
        });
    }

    public static function history(int $orderId): array {
        return Database::all('SELECT id,reason,status,created_at FROM service_complaints WHERE service_order_id=? ORDER BY id DESC',[$orderId]);
    }

    public static function forCustomer(int $id,array $actor): ?array {
        if ($actor['role']!=='customer') return null;
        return Database::one('SELECT c.reason,c.status,c.service_order_id,s.invoice_number
            FROM service_complaints c
            JOIN service_orders s ON s.id=c.service_order_id
            JOIN customers owner ON owner.id=s.customer_id
            WHERE c.id=? AND owner.user_id=? AND owner.deleted_at IS NULL',[$id,$actor['id']]);
    }

    public static function cancel(int $id,array $actor): void {
        if ($actor['role']!=='customer') throw new ValidationException('Hanya konsumen yang dapat membatalkan pengajuan komplain.');
        $updated=Database::query("UPDATE service_complaints c
            JOIN service_orders s ON s.id=c.service_order_id
            JOIN customers owner ON owner.id=s.customer_id
            SET c.status='cancelled'
            WHERE c.id=? AND owner.user_id=? AND owner.deleted_at IS NULL AND c.status='pending'",[$id,$actor['id']]);
        if ($updated->affected_rows===1) return;
        if ((self::forCustomer($id,$actor)['status']??null)==='cancelled') return;
        throw new ValidationException('Hanya komplain yang masih menunggu persetujuan yang dapat dibatalkan.');
    }

    public static function listing(int $page,array $actor): array {
        Auth::admin($actor);
        return Database::all('SELECT c.id,c.service_order_id,c.reason,c.status,c.created_at,c.reviewed_at,s.invoice_number,s.item_name,s.customer_name
            FROM service_complaints c JOIN service_orders s ON s.id=c.service_order_id
            ORDER BY c.status,c.id DESC LIMIT 20 OFFSET '.(($page-1)*20));
    }

    public static function rejected(int $id,array $actor): ?array {
        Auth::admin($actor);
        return Database::one("SELECT c.reason,s.invoice_number,s.customer_name
            FROM service_complaints c JOIN service_orders s ON s.id=c.service_order_id
            WHERE c.id=? AND c.status='rejected'",[$id]);
    }

    public static function review(int $id,mixed $decision,array $actor): void {
        Auth::admin($actor);
        if (!in_array($decision,['approved','rejected'],true)) throw new ValidationException('Keputusan komplain tidak valid.');
        $updated=Database::query("UPDATE service_complaints SET status=?,reviewed_by=?,reviewed_at=CURRENT_TIMESTAMP WHERE id=? AND status='pending'",
            [$decision,$actor['id'],$id]);
        if ($updated->affected_rows!==1) throw new ValidationException('Komplain ini sudah tidak menunggu persetujuan.');
    }
}
