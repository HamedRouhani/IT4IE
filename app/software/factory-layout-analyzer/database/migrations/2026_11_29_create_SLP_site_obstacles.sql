-- Add documented rectangular keep-out zones for Rev 23.21.
-- Apply after the SLP_projects table exists and before deploying matching PHP files.
CREATE TABLE IF NOT EXISTS SLP_site_obstacles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(180) NOT NULL,
    x_m DECIMAL(10,2) NOT NULL,
    y_m DECIMAL(10,2) NOT NULL,
    length_m DECIMAL(10,2) NOT NULL,
    width_m DECIMAL(10,2) NOT NULL,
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
    CONSTRAINT chk_SLP_site_obstacles_width CHECK (width_m > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
