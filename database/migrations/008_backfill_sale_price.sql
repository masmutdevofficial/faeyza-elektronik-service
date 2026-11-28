UPDATE service_order_parts sop
JOIN spare_parts p ON p.id=sop.spare_part_id
SET sop.unit_sale_price=p.sale_price
WHERE sop.quantity>0 AND sop.unit_sale_price IS NULL AND p.sale_price IS NOT NULL;
