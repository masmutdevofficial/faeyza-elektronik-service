<?php
declare(strict_types=1);

final class ServiceComplaints {
    public const STATUSES = [
        'pending'=>'Menunggu Persetujuan',
        'approved'=>'Disetujui',
        'rejected'=>'Ditolak',
    ];
    public const REASON_LIMIT = 4000;

    public static function canSubmit(array $order): bool {
        $today=Clock::today();
        return Orders::isComplete($order)
            && !empty($order['completed_date']) && $order['completed_date']<=$today
            && !empty($order['warranty_date']) && $order['warranty_date']>=$today;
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
            if (!self::canSubmit($order)) throw new ValidationException('Pengajuan komplain hanya tersedia selama masa garansi servis berlaku.');
            Database::query('INSERT INTO service_complaints(service_order_id,submission_key,reason) VALUES (?,?,?)',[$orderId,$key,$reason]);
        });
    }

    public static function history(int $orderId): array {
        return Database::all('SELECT reason,status,created_at FROM service_complaints WHERE service_order_id=? ORDER BY id DESC',[$orderId]);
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
        if ($updated->affected_rows!==1) throw new ValidationException('Komplain sudah ditinjau atau tidak ditemukan.');
    }
}
