-- Save generated layout alternatives as immutable, traceable snapshots (Rev 23.22).
-- Apply after SLP_projects exists and before deploying the matching PHP files.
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
