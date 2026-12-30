ALTER TABLE testimonials
    ADD COLUMN name_public TINYINT(1) NOT NULL DEFAULT 0 AFTER customer_name;

ALTER TABLE quote_requests
    ADD COLUMN preferred_start_date DATE NULL AFTER budget;
