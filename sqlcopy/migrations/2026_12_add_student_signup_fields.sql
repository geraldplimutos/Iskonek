-- Current application schema additions. Safe to run after importing iskonek_db.sql.
ALTER TABLE public.users
    ADD COLUMN IF NOT EXISTS student_number character varying(50),
    ADD COLUMN IF NOT EXISTS first_name character varying(100),
    ADD COLUMN IF NOT EXISTS last_name character varying(100),
    ADD COLUMN IF NOT EXISTS contact character varying(30),
    ADD COLUMN IF NOT EXISTS program character varying(100),
    ADD COLUMN IF NOT EXISTS section character varying(50);

ALTER TABLE public.reports
    ADD COLUMN IF NOT EXISTS brand character varying(100),
    ADD COLUMN IF NOT EXISTS item_color character varying(100),
    ADD COLUMN IF NOT EXISTS show_email boolean NOT NULL DEFAULT false,
    ADD COLUMN IF NOT EXISTS show_contact boolean NOT NULL DEFAULT false;

UPDATE public.reports SET status = 'Active' WHERE status = 'Open';
UPDATE public.reports SET status = 'Resolved' WHERE status = 'Completed';
UPDATE public.status_history SET old_status = 'Active' WHERE old_status = 'Open';
UPDATE public.status_history SET new_status = 'Active' WHERE new_status = 'Open';
UPDATE public.status_history SET old_status = 'Resolved' WHERE old_status = 'Completed';
UPDATE public.status_history SET new_status = 'Resolved' WHERE new_status = 'Completed';

ALTER TABLE public.item_custody
    DROP CONSTRAINT IF EXISTS item_custody_report_id_key;
ALTER TABLE public.item_custody
    ADD COLUMN IF NOT EXISTS claimant_name character varying(150),
    ADD COLUMN IF NOT EXISTS claimant_student_id character varying(50),
    ADD COLUMN IF NOT EXISTS claimant_email character varying(254),
    ADD COLUMN IF NOT EXISTS release_remarks text,
    ADD COLUMN IF NOT EXISTS receipt_sent_at timestamp without time zone;
CREATE UNIQUE INDEX IF NOT EXISTS item_custody_one_current_record
    ON public.item_custody (report_id)
    WHERE is_currently_held = true;

CREATE UNIQUE INDEX IF NOT EXISTS users_student_number_unique
    ON public.users (UPPER(student_number))
    WHERE student_number IS NOT NULL AND student_number <> '';

CREATE INDEX IF NOT EXISTS idx_reports_user_created
    ON public.reports (user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_reports_status_created
    ON public.reports (status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_notifications_user_read_created
    ON public.notifications (user_id, is_read, created_at DESC);
