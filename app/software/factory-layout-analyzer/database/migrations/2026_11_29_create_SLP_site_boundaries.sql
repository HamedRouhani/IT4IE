-- One-time migration for the Rev 23.20 usable site boundary step.
-- Apply before deploying the matching PHP files on existing installations.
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
