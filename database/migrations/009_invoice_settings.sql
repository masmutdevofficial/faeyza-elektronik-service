ALTER TABLE service_orders
    ADD COLUMN is_paid TINYINT NOT NULL DEFAULT 0 CHECK (is_paid IN (0,1)),
    ADD COLUMN show_invoice_parts TINYINT NOT NULL DEFAULT 1 CHECK (show_invoice_parts IN (0,1)),
    ADD COLUMN show_invoice_part_prices TINYINT NOT NULL DEFAULT 0 CHECK (show_invoice_part_prices IN (0,1));
