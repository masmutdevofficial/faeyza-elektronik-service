ALTER TABLE spare_parts
 ADD COLUMN category_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_spare_part_category FOREIGN KEY (category_id) REFERENCES spare_part_categories(id) ON DELETE SET NULL;
