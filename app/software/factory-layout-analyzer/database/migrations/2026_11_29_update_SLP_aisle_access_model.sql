-- Rev 23.30: classify fixed site zones and store user-defined clear width.
-- Apply once to existing installations after 2026_11_29_create_SLP_site_obstacles.sql
-- and before deploying the matching PHP files.
ALTER TABLE SLP_site_obstacles
    ADD COLUMN zone_type ENUM('obstacle','aisle','entrance','exit') NOT NULL DEFAULT 'obstacle' AFTER name,
    ADD COLUMN required_clear_width_m DECIMAL(10,2) NULL AFTER width_m;

