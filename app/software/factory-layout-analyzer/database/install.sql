-- Factory Layout Analyzer: project setup and production calendar, development status.
-- Core project setup and production calendar (T in P-Q-R-S-T).
CREATE TABLE IF NOT EXISTS SLP_projects (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    project_code VARCHAR(24) NULL,
    title VARCHAR(180) NOT NULL,
    facility_name VARCHAR(180) NULL,
    industry VARCHAR(120) NULL,
    site_location VARCHAR(180) NULL,
    scope_description TEXT NULL,
    planning_case ENUM('unspecified','greenfield','expansion','reconfiguration','relocation','decommissioning') NOT NULL DEFAULT 'unspecified',
    planning_horizon_years SMALLINT UNSIGNED NULL,
    decision_objective VARCHAR(1000) NULL,
    planning_assumptions TEXT NULL,
    hard_constraints TEXT NULL,
    baseline_sources TEXT NULL,
    planning_period ENUM('day','week','month','year') NOT NULL DEFAULT 'month',
    shifts_per_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
    hours_per_shift DECIMAL(4,2) NOT NULL DEFAULT 8.00,
    working_days_per_week TINYINT UNSIGNED NOT NULL DEFAULT 5,
    status ENUM('draft','active','completed','archived') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_SLP_projects_user_code (user_id, project_code),
    KEY idx_SLP_projects_user_status (user_id, status, updated_at, id),
    CONSTRAINT chk_SLP_projects_shifts CHECK (shifts_per_day BETWEEN 1 AND 4),
    CONSTRAINT chk_SLP_projects_hours CHECK (hours_per_shift > 0 AND hours_per_shift <= 24),
    CONSTRAINT chk_SLP_projects_workdays CHECK (working_days_per_week BETWEEN 1 AND 7)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rectangular usable planning envelope; excludes areas unavailable to layout blocks.
CREATE TABLE IF NOT EXISTS SLP_site_boundaries (
    project_id BIGINT UNSIGNED NOT NULL,
    usable_length_m DECIMAL(10,2) NOT NULL,
    usable_width_m DECIMAL(10,2) NOT NULL,
    evidence VARCHAR(500) NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (project_id),
    CONSTRAINT fk_SLP_site_boundaries_project FOREIGN KEY (project_id)
        REFERENCES SLP_projects (id) ON DELETE CASCADE,
    CONSTRAINT chk_SLP_site_boundaries_length CHECK (usable_length_m > 0),
    CONSTRAINT chk_SLP_site_boundaries_width CHECK (usable_width_m > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fixed rectangular keep-out zones inside the usable site envelope.
CREATE TABLE IF NOT EXISTS SLP_site_obstacles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(180) NOT NULL,
    zone_type ENUM('obstacle','aisle','entrance','exit') NOT NULL DEFAULT 'obstacle',
    x_m DECIMAL(10,2) NOT NULL,
    y_m DECIMAL(10,2) NOT NULL,
    length_m DECIMAL(10,2) NOT NULL,
    width_m DECIMAL(10,2) NOT NULL,
    required_clear_width_m DECIMAL(10,2) NULL,
    evidence VARCHAR(500) NOT NULL,
    notes VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_SLP_site_obstacles_project (project_id, id),
    CONSTRAINT fk_SLP_site_obstacles_project FOREIGN KEY (project_id)
        REFERENCES SLP_projects (id) ON DELETE CASCADE,
    CONSTRAINT chk_SLP_site_obstacles_x CHECK (x_m >= 0),
    CONSTRAINT chk_SLP_site_obstacles_y CHECK (y_m >= 0),
    CONSTRAINT chk_SLP_site_obstacles_length CHECK (length_m > 0),
    CONSTRAINT chk_SLP_site_obstacles_width CHECK (width_m > 0),
    CONSTRAINT chk_SLP_site_obstacles_clear_width CHECK (required_clear_width_m IS NULL OR required_clear_width_m > 0),
    CONSTRAINT chk_SLP_site_obstacles_route_clear_width CHECK (zone_type = 'obstacle' OR required_clear_width_m IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Auditable snapshots of generated block-layout alternatives.
CREATE TABLE IF NOT EXISTS SLP_layout_options (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(180) NOT NULL,
    option_label VARCHAR(120) NOT NULL,
    snapshot_json LONGTEXT NOT NULL,
    notes VARCHAR(2000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_SLP_layout_options_project (project_id, created_at, id),
    CONSTRAINT fk_SLP_layout_options_project FOREIGN KEY (project_id)
        REFERENCES SLP_projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Qualitative activity relationship chart (REL): code plus an auditable reason.
CREATE TABLE IF NOT EXISTS SLP_activity_relationships (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    area_a VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    area_b VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    closeness_code ENUM('A','E','I','O','U','X') NOT NULL,
    reason VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_SLP_activity_relationships_pair (project_id, area_a, area_b),
    KEY idx_SLP_activity_relationships_project_code (project_id, closeness_code, id),
    CONSTRAINT fk_SLP_activity_relationships_project FOREIGN KEY (project_id)
        REFERENCES SLP_projects (id) ON DELETE CASCADE,
    CONSTRAINT chk_SLP_activity_relationships_distinct CHECK (area_a <> area_b)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Directed material handling observations for From-To analysis.
CREATE TABLE IF NOT EXISTS SLP_material_flows (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    from_area VARCHAR(180) NOT NULL,
    to_area VARCHAR(180) NOT NULL,
    load_moves DECIMAL(14,4) NOT NULL,
    flow_period ENUM('day','week','month','year') NOT NULL,
    evidence VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_SLP_material_flows_directed_pair (project_id, from_area, to_area),
    KEY idx_SLP_material_flows_project_period (project_id, flow_period, id),
    CONSTRAINT fk_SLP_material_flows_project FOREIGN KEY (project_id)
        REFERENCES SLP_projects (id) ON DELETE CASCADE,
    CONSTRAINT chk_SLP_material_flows_distinct CHECK (from_area <> to_area),
    CONSTRAINT chk_SLP_material_flows_nonnegative CHECK (load_moves >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product families and production quantities (P and Q in SLP).
CREATE TABLE IF NOT EXISTS SLP_products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    product_code VARCHAR(40) NULL,
    name VARCHAR(180) NOT NULL,
    production_quantity DECIMAL(14,4) NOT NULL,
    production_unit VARCHAR(40) NOT NULL,
    notes VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_SLP_products_project_code (project_id, product_code),
    KEY idx_SLP_products_project (project_id, id),
    CONSTRAINT fk_SLP_products_project FOREIGN KEY (project_id)
        REFERENCES SLP_projects (id) ON DELETE CASCADE,
    CONSTRAINT chk_SLP_products_quantity CHECK (production_quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ordered process routes (R in SLP), scoped to a product family.
CREATE TABLE IF NOT EXISTS SLP_route_steps (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id BIGINT UNSIGNED NOT NULL,
    step_no SMALLINT UNSIGNED NOT NULL,
    area_name VARCHAR(180) NOT NULL,
    activity_type ENUM('operation','inspection','transport','storage','delay') NOT NULL DEFAULT 'operation',
    description VARCHAR(500) NULL,
    notes VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_SLP_route_steps_product_order (product_id, step_no),
    KEY idx_SLP_route_steps_product (product_id, step_no, id),
    CONSTRAINT fk_SLP_route_steps_product FOREIGN KEY (product_id)
        REFERENCES SLP_products (id) ON DELETE CASCADE,
    CONSTRAINT chk_SLP_route_steps_order CHECK (step_no BETWEEN 1 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Supporting services and preliminary area requirements (S in SLP).
CREATE TABLE IF NOT EXISTS SLP_support_services (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(180) NOT NULL,
    category ENUM('storage','maintenance','quality','utilities','office','welfare','safety','shipping','other') NOT NULL DEFAULT 'other',
    requirement_level ENUM('required','preferred','optional') NOT NULL DEFAULT 'required',
    area_m2 DECIMAL(12,3) NULL,
    area_basis VARCHAR(500) NULL,
    notes VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_SLP_support_services_project (project_id, requirement_level, id),
    CONSTRAINT fk_SLP_support_services_project FOREIGN KEY (project_id)
        REFERENCES SLP_projects (id) ON DELETE CASCADE,
    CONSTRAINT chk_SLP_support_services_area CHECK (area_m2 IS NULL OR area_m2 > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preliminary net area estimates for production activity areas in SLP routes.
CREATE TABLE IF NOT EXISTS SLP_production_area_spaces (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    area_name VARCHAR(180) NOT NULL,
    area_m2 DECIMAL(12,3) NOT NULL,
    area_basis VARCHAR(500) NOT NULL,
    notes VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_SLP_production_area_spaces_project_area (project_id, area_name),
    KEY idx_SLP_production_area_spaces_project (project_id, id),
    CONSTRAINT fk_SLP_production_area_spaces_project FOREIGN KEY (project_id)
        REFERENCES SLP_projects (id) ON DELETE CASCADE,
    CONSTRAINT chk_SLP_production_area_spaces_area CHECK (area_m2 > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO software
    (name, slug, description, version, demo_url, features, tech_stack, db_config,
     module_path, route_prefix, icon_class, requires_license, status, download_count,
     is_active, entry_point, config_json)
VALUES
    ('Factory Layout Analyzer', 'factory-layout-analyzer',
     'مدیریت پروژهٔ چیدمان کارخانه و تقویم تولید، به‌همراه مرکز آموزش طراحی نظام‌مند چیدمان (SLP).',
     '0.5.0', '/software/factory-layout-analyzer/',
     '["ساخت، ویرایش، مشاهده و حذف امن پروژه‌های شخصی","ثبت محصول و خانوادهٔ محصول و مقدار تولید دوره‌ای P-Q با واحد مستقل","ثبت و مرتب‌سازی امن توالی فعالیت‌های هر محصول برای ورودی R","ثبت خدمات پشتیبان S با سطح الزام، برآورد فضا و مبنای مستند","ثبت جریان جهت‌دار مواد و ماتریس From-To با دوره و منبع داده","ثبت کدهای A/E/I/O/U/X برای روابط فعالیت‌ها با الزام ثبت دلیل","ثبت نیاز فضای خالص فعالیت‌های تولیدی به تفکیک بخش و مبنای قابل‌ردیابی","ثبت دورهٔ مبنای تولید و تقویم شیفت‌ها به‌عنوان ورودی‌های T","مرکز آموزش SLP از داده‌های P-Q-R-S-T تا ارزیابی چیدمان بلوکی","درس جریان مواد و شاخص بار-فاصله با کنترل واحدها","آموزش کدهای رابطهٔ فعالیت‌ها به‌همراه ثبت دلیل","مثال عددی، خطاهای رایج و خودآزمایی در هر درس"]',
     '["PHP 8.2", "MySQL 8", "Bootstrap 5", "Vanilla JavaScript"]',
     '{"prefix":"SLP_","tables":["projects","products","route_steps","support_services","activity_relationships","material_flows","production_area_spaces","site_boundaries","site_obstacles","layout_options"]}',
     'app/software/factory-layout-analyzer', 'factory-layout-analyzer', 'fas fa-industry', 0,
     'development', 0, 1, 'app/software/factory-layout-analyzer/index.php',
     '{"module_path":"app/software/factory-layout-analyzer","db_prefix":"SLP_","sidebar_enabled":true,"theme":"factory-layout-analyzer","color":"#1D4ED8","accent":"#F4B942"}')
ON DUPLICATE KEY UPDATE
    name = VALUES(name), description = VALUES(description), version = VALUES(version),
    demo_url = VALUES(demo_url), features = VALUES(features), tech_stack = VALUES(tech_stack),
    db_config = VALUES(db_config), module_path = VALUES(module_path),
    route_prefix = VALUES(route_prefix), icon_class = VALUES(icon_class),
    status = 'development', is_active = 1, entry_point = VALUES(entry_point),
    config_json = VALUES(config_json);
