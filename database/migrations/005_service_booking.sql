ALTER TABLE service_orders ADD COLUMN scheduled_at DATETIME NULL AFTER received_date, ADD INDEX idx_service_schedule (scheduled_at);
