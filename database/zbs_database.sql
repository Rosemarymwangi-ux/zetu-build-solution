CREATE DATABASE IF NOT EXISTS zbs_database
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE zbs_database;

CREATE TABLE IF NOT EXISTS admins (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin', 'editor') NOT NULL DEFAULT 'admin',
    status ENUM('active', 'disabled') NOT NULL DEFAULT 'active',
    last_login_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_email (email),
    KEY idx_admins_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(170) NOT NULL,
    summary VARCHAR(500) NOT NULL,
    description TEXT NULL,
    key_activities JSON NULL,
    customer_benefits JSON NULL,
    image_path VARCHAR(255) NULL,
    status ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'published',
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_services_slug (slug),
    KEY idx_services_status_sort (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    service_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL,
    summary VARCHAR(500) NOT NULL,
    description TEXT NULL,
    location VARCHAR(180) NULL,
    started_on DATE NULL,
    completed_on DATE NULL,
    cover_image_path VARCHAR(255) NULL,
    status ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_projects_slug (slug),
    KEY idx_projects_service (service_id),
    KEY idx_projects_status_dates (status, completed_on),
    CONSTRAINT fk_projects_service
        FOREIGN KEY (service_id) REFERENCES services (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_images (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(255) NULL,
    caption VARCHAR(500) NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_project_images_project_sort (project_id, sort_order),
    CONSTRAINT fk_project_images_project
        FOREIGN KEY (project_id) REFERENCES projects (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gallery (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NULL,
    service_id BIGINT UNSIGNED NULL,
    image_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(255) NOT NULL,
    caption VARCHAR(500) NULL,
    status ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_gallery_project (project_id),
    KEY idx_gallery_service (service_id),
    KEY idx_gallery_status_sort (status, sort_order),
    CONSTRAINT fk_gallery_project
        FOREIGN KEY (project_id) REFERENCES projects (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_gallery_service
        FOREIGN KEY (service_id) REFERENCES services (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS testimonials (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_name VARCHAR(150) NOT NULL,
    name_public TINYINT(1) NOT NULL DEFAULT 0,
    role_or_company VARCHAR(180) NULL,
    quote TEXT NOT NULL,
    rating TINYINT UNSIGNED NULL,
    status ENUM('pending', 'published', 'hidden') NOT NULL DEFAULT 'pending',
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_testimonials_status_sort (status, sort_order),
    CONSTRAINT chk_testimonials_rating CHECK (rating IS NULL OR rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enquiries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NULL,
    subject VARCHAR(200) NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'in_progress', 'responded', 'closed', 'spam') NOT NULL DEFAULT 'new',
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_enquiries_status_created (status, created_at),
    KEY idx_enquiries_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quote_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    service_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    project_location VARCHAR(180) NULL,
    project_type VARCHAR(150) NULL,
    budget DECIMAL(13,2) NULL,
    preferred_start_date DATE NULL,
    details TEXT NOT NULL,
    status ENUM('new', 'in_progress', 'quoted', 'accepted', 'declined', 'closed', 'spam') NOT NULL DEFAULT 'new',
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_quote_requests_service (service_id),
    KEY idx_quote_requests_status_created (status, created_at),
    KEY idx_quote_requests_email (email),
    CONSTRAINT fk_quote_requests_service
        FOREIGN KEY (service_id) REFERENCES services (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_quote_requests_budget CHECK (budget IS NULL OR budget >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(120) NOT NULL,
    setting_value TEXT NULL,
    setting_type ENUM('text', 'email', 'phone', 'url', 'json') NOT NULL DEFAULT 'text',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_site_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cookie_consents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visitor_hash CHAR(64) NOT NULL,
    consent_version VARCHAR(40) NOT NULL,
    preferences JSON NOT NULL,
    consented_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_cookie_consents_visitor_time (visitor_hash, consented_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    status ENUM('pending', 'subscribed', 'unsubscribed') NOT NULL DEFAULT 'pending',
    confirmation_token_hash CHAR(64) NULL,
    subscribed_at DATETIME NULL,
    unsubscribed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_newsletter_email (email),
    KEY idx_newsletter_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id BIGINT UNSIGNED NULL,
    action VARCHAR(120) NOT NULL,
    entity_type VARCHAR(100) NULL,
    entity_id BIGINT UNSIGNED NULL,
    details JSON NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activity_logs_admin_created (admin_id, created_at),
    KEY idx_activity_logs_entity (entity_type, entity_id),
    CONSTRAINT fk_activity_logs_admin
        FOREIGN KEY (admin_id) REFERENCES admins (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS form_rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    client_hash CHAR(64) NOT NULL,
    form_type ENUM('contact', 'quote', 'admin_login') NOT NULL,
    window_started_at DATETIME NOT NULL,
    attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    last_success_at DATETIME NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_form_rate_limits_client_form (client_hash, form_type),
    KEY idx_form_rate_limits_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO services (name, slug, summary, description, key_activities, customer_benefits, status, sort_order) VALUES
    (
        'Building Construction', 'building-construction',
        'Construction support for residential and commercial building projects.',
        'Building work for residential and commercial projects, organized around the agreed scope, site conditions and project information. The service can cover coordination of construction stages from site preparation through structural, masonry and finishing work, as defined for each project.',
        JSON_ARRAY(
            'Review the agreed scope, site conditions and available project information.',
            'Coordinate the construction stages included in the agreed work.',
            'Carry out building tasks across the specified structural, masonry and finishing stages.',
            'Discuss site questions and scope changes with the client.'
        ),
        JSON_ARRAY(
            'A coordinated approach to the parts of the build included in your brief.',
            'Work planned around your project requirements and site conditions.',
            'Clear conversations about progress and potential scope changes.'
        ),
        'published', 1
    ),
    (
        'Foundations and Structural Works', 'foundations-structural-works',
        'Foundation and structural work for a sound, durable build.',
        'Foundation and structural works undertaken to the project information, specified materials and responsible technical direction provided for the build, where applicable. The work scope is clarified before starting, with design and technical approvals remaining with the professionals appointed for the project where required.',
        JSON_ARRAY(
            'Review available project information and clarify the agreed foundation or structural scope.',
            'Prepare excavation, formwork or reinforcement for included works as specified.',
            'Carry out foundation and structural tasks identified in the project scope.',
            'Raise site conditions and technical questions with the client or responsible professional.'
        ),
        JSON_ARRAY(
            'Structural work discussed against project-specific information and requirements.',
            'Clear communication about site conditions that may affect the agreed scope.',
            'Coordination of included foundation and structural activities with related work stages.'
        ),
        'published', 2
    ),
    (
        'Masonry and Blockwork', 'masonry-blockwork',
        'Masonry and blockwork for new builds, extensions and related projects.',
        'Masonry and blockwork services for walls, partitions and other elements included in a new build, extension or repair. The work is organized around the agreed layout, materials and finish for the project.',
        JSON_ARRAY(
            'Prepare work areas and set out masonry elements against the agreed project information.',
            'Lay blocks or bricks for walls, partitions and other included elements.',
            'Complete joints, edges and related masonry details as specified.',
            'Discuss material, layout or site questions before they affect the agreed work.'
        ),
        JSON_ARRAY(
            'Masonry tasks scoped to the layout and needs of your project.',
            'A clear understanding of the included wall, partition and repair work.',
            'Coordination with connected construction stages and finishing work.'
        ),
        'published', 3
    ),
    (
        'Renovations and Extensions', 'renovations-extensions',
        'Renovation and extension work to improve or expand existing spaces.',
        'Renovation, alteration and extension work planned around the existing building, the areas involved and the client''s priorities. The agreed scope identifies the work to be carried out and any known constraints before the work proceeds.',
        JSON_ARRAY(
            'Discuss the existing space, intended changes and priority areas.',
            'Agree which repairs, alterations or extension tasks are included.',
            'Coordinate construction work with the existing building and occupied areas as agreed.',
            'Communicate discoveries or scope questions that arise during the work.'
        ),
        JSON_ARRAY(
            'A scope shaped around the existing space and your intended improvements.',
            'Clear discussion of included work and changes before proceeding.',
            'Construction support coordinated with the practical needs of the property.'
        ),
        'published', 4
    ),
    (
        'Terrazzo Works', 'terrazzo-works',
        'Terrazzo flooring and related finishing work.',
        'Terrazzo installation and finishing for construction and renovation projects. Preparation, material selection and the finish are discussed against the surface condition and requirements of the space.',
        JSON_ARRAY(
            'Review the work area and discuss the specified terrazzo finish.',
            'Prepare the substrate for the terrazzo work included in the project.',
            'Install, finish or polish terrazzo surfaces as agreed.',
            'Complete the work-area clean-up and handover for the finished surface.'
        ),
        JSON_ARRAY(
            'Finishing choices discussed in relation to the space and project scope.',
            'A clearly defined sequence from surface preparation through finishing.',
            'Terrazzo work coordinated with other floor and finishing activities.'
        ),
        'published', 5
    ),
    (
        'Painting', 'painting',
        'Interior and exterior painting for new and existing buildings.',
        'Interior and exterior painting for new construction, renovation and maintenance work. Surface preparation, paint selection and application are planned around the surface condition, location and finish agreed for the project.',
        JSON_ARRAY(
            'Review surfaces and clarify the required preparation and finish.',
            'Protect adjacent areas and prepare surfaces included in the work.',
            'Apply specified primer and paint coats to the agreed areas.',
            'Check completed surfaces and discuss any touch-ups within the agreed scope.'
        ),
        JSON_ARRAY(
            'Preparation and finish selected to suit the project requirements.',
            'Clear identification of the rooms, surfaces or exterior areas included.',
            'Painting coordinated with other renovation and finishing work.'
        ),
        'published', 6
    ),
    (
        'Slab Construction', 'slab-construction',
        'Construction of slabs as part of building and structural projects.',
        'Slab construction carried out to the project dimensions, drawings and specifications provided for the work. The agreed scope may cover preparation, formwork, reinforcement, concrete placement and finishing as required for the project.',
        JSON_ARRAY(
            'Review the slab area, dimensions and available project information.',
            'Prepare the base, formwork and reinforcement for the included slab work.',
            'Coordinate concrete placement and surface finishing as specified.',
            'Discuss curing, access and the next work stage with the client.'
        ),
        JSON_ARRAY(
            'Slab activities coordinated around project drawings and site requirements.',
            'A defined scope for preparation, placement and finishing tasks.',
            'Clear communication about sequencing and access to the work area.'
        ),
        'published', 7
    ),
    (
        'Construction Labour Supply', 'construction-labour-supply',
        'Construction labour support for projects and work stages.',
        'Construction labour support arranged for tasks and work stages identified by the client. The number of workers, duties, timing and coordination arrangements are discussed and agreed to match the project requirements.',
        JSON_ARRAY(
            'Discuss the tasks, timing and work areas that need labour support.',
            'Agree the duties and coordination arrangements for the requested work.',
            'Provide labour support for the agreed construction activities.',
            'Communicate changes to work priorities or site requirements.'
        ),
        JSON_ARRAY(
            'Labour support requested for specific project tasks and stages.',
            'Clear discussion of duties, timing and coordination before work starts.',
            'Support that can be arranged around the project''s changing work sequence.'
        ),
        'published', 8
    )
ON DUPLICATE KEY UPDATE
    key_activities = COALESCE(services.key_activities, VALUES(key_activities)),
    customer_benefits = COALESCE(services.customer_benefits, VALUES(customer_benefits));

INSERT INTO site_settings (setting_key, setting_value, setting_type) VALUES
    ('company_name', 'Zetu Build Solutions', 'text'),
    ('company_tagline', 'Building With Integrity', 'text'),
    ('company_location', 'Gatundu, Kiambu County, Kenya', 'text'),
    ('company_phone', '+254 729 802 256', 'phone'),
    ('company_whatsapp', '+254729802256', 'phone')
ON DUPLICATE KEY UPDATE
    setting_value = VALUES(setting_value),
    setting_type = VALUES(setting_type);