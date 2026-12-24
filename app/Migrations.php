<?php
declare(strict_types=1);
final class Migrations {
    public static function apply(): void {
        if (PHP_SAPI!=='cli') throw new RuntimeException('Migrasi hanya melalui CLI.');
        $db=Database::one('SELECT DATABASE() name')['name'];
        $lock='faeyza:migrate:'.substr(hash('sha256',(string)$db),0,40);
        if ((int)Database::one('SELECT GET_LOCK(?,30) acquired',[$lock])['acquired']!==1) throw new RuntimeException('Migrasi sedang berjalan.');
        try {
            $column=Database::one('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',['service_orders','show_workshop_signature']);
            if (!$column) Database::connection()->query(file_get_contents(ROOT.'/database/migrations/002_workshop_signature.sql'));
            Database::query('INSERT IGNORE INTO schema_migrations(version) VALUES (?)',[2]);
            $sessionColumn=Database::one('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',['users','session_version']);
            if (!$sessionColumn) Database::connection()->query(file_get_contents(ROOT.'/database/migrations/003_user_sessions.sql'));
            foreach(['customers'=>'customer','spare_parts'=>'part'] as $table=>$file) {
                $column=Database::one('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',[$table,'deleted_at']);
                if (!$column) Database::connection()->query(file_get_contents(ROOT.'/database/migrations/003_'.$file.'_archive.sql'));
                Database::one('SELECT deleted_at,deleted_by FROM '.$table.' LIMIT 1');
            }
            Database::connection()->query(file_get_contents(ROOT.'/database/migrations/003_record_events.sql'));
            Database::query('INSERT IGNORE INTO schema_migrations(version) VALUES (?)',[3]);
            $partType=Database::one('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',['spare_parts','part_type']);
            if (!$partType) Database::connection()->query(file_get_contents(ROOT.'/database/migrations/004_part_type.sql'));
            Database::query('INSERT IGNORE INTO schema_migrations(version) VALUES (?)',[4]);
            foreach ([['service_orders','scheduled_at','005_service_booking.sql'],['spare_parts','description','005_part_description.sql']] as [$table,$column,$file]) {
                $exists=Database::one('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',[$table,$column]);
                if (!$exists) Database::connection()->query(file_get_contents(ROOT.'/database/migrations/'.$file));
            }
            Database::query('INSERT IGNORE INTO schema_migrations(version) VALUES (?)',[5]);
            foreach (['006_email_notification_settings.sql','006_order_email_notifications.sql'] as $file) {
                Database::connection()->query(file_get_contents(ROOT.'/database/migrations/'.$file));
            }
            Database::query('INSERT IGNORE INTO schema_migrations(version) VALUES (?)',[6]);
            $unitCost=Database::one('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',['service_order_parts','unit_purchase_price']);
            if (!$unitCost) Database::connection()->query(file_get_contents(ROOT.'/database/migrations/007_service_part_purchase_price.sql'));
            if (!Database::one('SELECT version FROM schema_migrations WHERE version=?',[7])) {
                Database::connection()->query(file_get_contents(ROOT.'/database/migrations/007_backfill_purchase_price.sql'));
                Database::query('INSERT INTO schema_migrations(version) VALUES (?)',[7]);
            }
            $unitSalePrice=Database::one('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',['service_order_parts','unit_sale_price']);
            if (!$unitSalePrice) Database::connection()->query(file_get_contents(ROOT.'/database/migrations/008_service_part_sale_price.sql'));
            if (!Database::one('SELECT version FROM schema_migrations WHERE version=?',[8])) {
                Database::connection()->query(file_get_contents(ROOT.'/database/migrations/008_backfill_sale_price.sql'));
                Database::query('INSERT INTO schema_migrations(version) VALUES (?)',[8]);
            }
            if (!Database::one('SELECT version FROM schema_migrations WHERE version=?',[9])) {
                $settings=Database::one('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',['service_orders','is_paid']);
                if (!$settings) Database::connection()->query(file_get_contents(ROOT.'/database/migrations/009_invoice_settings.sql'));
                Database::tx(function () {
                    Database::connection()->query(file_get_contents(ROOT.'/database/migrations/009_nota_numbers.sql'));
                    Database::query('INSERT INTO schema_migrations(version) VALUES (?)',[9]);
                });
            }
            if (!Database::one('SELECT version FROM schema_migrations WHERE version=?',[10])) {
                foreach (['010_spare_part_categories.sql','010_booking_settings.sql'] as $file) {
                    Database::connection()->query(file_get_contents(ROOT.'/database/migrations/'.$file));
                }
                $category=Database::one('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',['spare_parts','category_id']);
                if (!$category) Database::connection()->query(file_get_contents(ROOT.'/database/migrations/010_spare_part_category_link.sql'));
                Database::query('INSERT INTO schema_migrations(version) VALUES (?)',[10]);
            }
            if (!Database::one('SELECT version FROM schema_migrations WHERE version=?',[11])) {
                Database::connection()->query(file_get_contents(ROOT.'/database/migrations/011_service_complaints.sql'));
                Database::query('INSERT INTO schema_migrations(version) VALUES (?)',[11]);
            }
            if (!Database::one('SELECT version FROM schema_migrations WHERE version=?',[12])) {
                $status=Database::one("SELECT COLUMN_TYPE AS type FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_complaints' AND COLUMN_NAME='status'");
                if (!str_contains($status['type']??'',"'cancelled'")) {
                    Database::connection()->query(file_get_contents(ROOT.'/database/migrations/012_service_complaint_cancellation.sql'));
                }
                Database::query('INSERT INTO schema_migrations(version) VALUES (?)',[12]);
            }
        } finally { Database::query('SELECT RELEASE_LOCK(?)',[$lock]); }
    }
}
