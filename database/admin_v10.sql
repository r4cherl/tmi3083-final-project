-- Select the project database in phpMyAdmin before running this file.
-- Applies to the original FusionConnect MariaDB schema.

-- 1. Allow telephone and walk-in bookings without creating fake members.
ALTER TABLE reservations
    MODIFY user_id INT NULL,
    MODIFY status ENUM('pending','approved','rejected','cancelled','arrived','completed','no_show') NOT NULL DEFAULT 'pending',
    ADD COLUMN IF NOT EXISTS guest_name VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS guest_phone VARCHAR(22) NULL,
    ADD COLUMN IF NOT EXISTS booking_source VARCHAR(20) NOT NULL DEFAULT 'Website',
    ADD COLUMN IF NOT EXISTS duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 90,
    ADD INDEX IF NOT EXISTS idx_booking_date (reserve_date, reserve_time);

-- 2. Archived ingredients keep their original ID.
ALTER TABLE ingredients
    ADD COLUMN IF NOT EXISTS archived TINYINT(1) NOT NULL DEFAULT 0;

-- 3. Keep one settings row for this restaurant and preserve later edits.
CREATE TABLE IF NOT EXISTS admin_booking_settings (
    id TINYINT PRIMARY KEY,
    opens TIME NOT NULL,
    closes TIME NOT NULL,
    step_minutes SMALLINT NOT NULL,
    duration_minutes SMALLINT NOT NULL,
    capacity INT NOT NULL,
    closed_days VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO admin_booking_settings
VALUES (1, '10:00', '22:00', 30, 90, 30, '');
