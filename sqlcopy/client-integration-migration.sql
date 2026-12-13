-- Run this AFTER importing iskonek_db.sql into PostgreSQL.
-- Adds client registration/profile fields while preserving the existing admin schema.
ALTER TABLE users ADD COLUMN IF NOT EXISTS student_number VARCHAR(40) UNIQUE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS first_name VARCHAR(100);
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_name VARCHAR(100);
ALTER TABLE users ADD COLUMN IF NOT EXISTS contact VARCHAR(30);
ALTER TABLE users ADD COLUMN IF NOT EXISTS program VARCHAR(80);
ALTER TABLE users ADD COLUMN IF NOT EXISTS section VARCHAR(20);
ALTER TABLE reports ADD COLUMN IF NOT EXISTS brand VARCHAR(100);
ALTER TABLE reports ADD COLUMN IF NOT EXISTS item_color VARCHAR(100);
ALTER TABLE reports ADD COLUMN IF NOT EXISTS show_email BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE reports ADD COLUMN IF NOT EXISTS show_contact BOOLEAN NOT NULL DEFAULT FALSE;
CREATE INDEX IF NOT EXISTS idx_reports_user_created ON reports(user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_reports_status_created ON reports(status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_notifications_user_read ON notifications(user_id, is_read, created_at DESC);
