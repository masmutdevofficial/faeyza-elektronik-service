UPDATE service_order_parts sop
JOIN spare_parts p ON p.id=sop.spare_part_id
SET sop.unit_purchase_price=p.purchase_price
WHERE sop.quantity>0 AND sop.unit_purchase_price IS NULL AND p.purchase_price IS NOT NULL;
