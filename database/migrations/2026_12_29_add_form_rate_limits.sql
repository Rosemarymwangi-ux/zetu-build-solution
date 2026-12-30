CREATE TABLE IF NOT EXISTS form_rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    client_hash CHAR(64) NOT NULL,
    form_type ENUM('contact', 'quote') NOT NULL,
    window_started_at DATETIME NOT NULL,
    attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    last_success_at DATETIME NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_form_rate_limits_client_form (client_hash, form_type),
    KEY idx_form_rate_limits_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
