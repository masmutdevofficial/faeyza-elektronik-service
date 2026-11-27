CREATE TABLE IF NOT EXISTS order_email_notifications (
 service_order_id BIGINT UNSIGNED PRIMARY KEY,
 sent_at DATETIME NULL,
 next_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 KEY ix_order_email_pending(sent_at,next_attempt_at,service_order_id),
 FOREIGN KEY (service_order_id) REFERENCES service_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
