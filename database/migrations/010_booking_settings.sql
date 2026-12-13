CREATE TABLE IF NOT EXISTS booking_settings (
 id TINYINT UNSIGNED PRIMARY KEY CHECK (id=1),
 customer_booking_visible TINYINT NOT NULL DEFAULT 1 CHECK (customer_booking_visible IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
