ALTER TABLE spare_parts ADD COLUMN description VARCHAR(2000) NOT NULL DEFAULT '' AFTER part_type;
