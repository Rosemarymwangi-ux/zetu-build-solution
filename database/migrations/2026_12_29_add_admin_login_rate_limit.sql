ALTER TABLE form_rate_limits
    MODIFY form_type ENUM('contact', 'quote', 'admin_login') NOT NULL;
