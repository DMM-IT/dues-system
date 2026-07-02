-- ====================================================================
-- UPGRADE SCRIPT #2 — UAP Mindoro Chapter rebrand + approval workflow
-- Run this on your EXISTING database (local XAMPP or InfinityFree).
-- Safe to run even if you already ran the first upgrade.sql before.
-- ====================================================================

-- 1. Add approval status column, default existing accounts to approved
--    (so current members/admin aren't locked out)
ALTER TABLE users ADD COLUMN status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved';

-- 2. Remove the year level / course column — no longer used
ALTER TABLE users DROP COLUMN course_year;

-- 3. Create the site_settings table (used for the logo upload)
CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value VARCHAR(255)
);

-- 4. Pre-insert the UAP Mindoro Chapter logo
INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('logo', 'uploads/uap_logo.jpg');

-- Done. New registrations from now on will default to 'pending' until
-- an admin approves them (handled in code, not by this script).
