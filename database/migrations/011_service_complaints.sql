CREATE TABLE IF NOT EXISTS service_complaints (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 service_order_id BIGINT UNSIGNED NOT NULL,
 submission_key CHAR(64) NOT NULL,
 reason TEXT NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at DATETIME NULL,
 reviewed_by BIGINT UNSIGNED NULL,
 UNIQUE KEY uq_complaint_submission(service_order_id,submission_key),
 INDEX idx_complaint_order(service_order_id,id),
 INDEX idx_complaint_status(status,id),
 FOREIGN KEY (service_order_id) REFERENCES service_orders(id) ON DELETE CASCADE,
 FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
