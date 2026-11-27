CREATE TABLE IF NOT EXISTS email_notification_settings (
 id TINYINT UNSIGNED PRIMARY KEY,
 recipient_email VARCHAR(254) NULL,
 CONSTRAINT chk_email_notification_settings CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
