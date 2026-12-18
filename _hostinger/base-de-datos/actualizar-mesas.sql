-- Para instalaciones anteriores a los pedidos de mesa y la numeración diaria.
ALTER TABLE orders
    MODIFY COLUMN fulfillment ENUM('pickup','delivery','dine_in') NOT NULL,
    ADD COLUMN table_number TINYINT UNSIGNED DEFAULT NULL,
    ADD COLUMN business_date DATE DEFAULT NULL,
    ADD COLUMN daily_number INT UNSIGNED DEFAULT NULL,
    ADD UNIQUE KEY branch_daily_number (branch_code, business_date, daily_number);
