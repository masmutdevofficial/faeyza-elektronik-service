UPDATE service_orders
SET invoice_number = CONCAT('NS-', SUBSTRING(invoice_number, 5))
WHERE invoice_number REGEXP '^INV-[0-9]{8}-[0-9]{3,}$';
