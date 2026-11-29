-- One-time migration for the Rev 23.19 project planning baseline.
-- Apply once to existing installations before deploying the matching PHP files.
-- Existing records are marked unspecified instead of guessing their project type.
ALTER TABLE SLP_projects
    ADD COLUMN planning_case ENUM('unspecified','greenfield','expansion','reconfiguration','relocation','decommissioning') NOT NULL DEFAULT 'unspecified',
    ADD COLUMN planning_horizon_years SMALLINT UNSIGNED NULL,
    ADD COLUMN decision_objective VARCHAR(1000) NULL,
    ADD COLUMN planning_assumptions TEXT NULL,
    ADD COLUMN hard_constraints TEXT NULL,
    ADD COLUMN baseline_sources TEXT NULL;
