-- ISKONEK Requirement 5: PostgreSQL roles with least-privilege GRANT / REVOKE
-- Run as the database owner (postgres) while connected to iskonek_db, AFTER
-- iskonek_db.sql, 02, 03, 04 and 06. Safe to re-run. Changes no data.
-- Re-run this script after re-running 04_triggers.sql (see section 5).
--
-- Application role  -> PostgreSQL group role      -> login role used by PHP
--   Student         -> iskonek_student_role       -> iskonek_student_login
--   Admin (FaMO)    -> iskonek_famo_role          -> iskonek_famo_login
--   not logged in   -> (no group role)            -> iskonek_user (existing login, pre-login work only)
-- Rows in public.users are application accounts; the roles below are database
-- roles. config/db.php maps the first to the second after verifying the role in
-- PostgreSQL. No passwords are set here: see REQ5_SETUP_AND_INTEGRATION.txt.

BEGIN;

-- 1. Roles ------------------------------------------------------------------
DO $$
DECLARE
    r text;
BEGIN
    FOREACH r IN ARRAY ARRAY['iskonek_student_role', 'iskonek_famo_role'] LOOP
        IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = r) THEN
            EXECUTE format('CREATE ROLE %I NOLOGIN', r);
        END IF;
    END LOOP;

    FOREACH r IN ARRAY ARRAY['iskonek_student_login', 'iskonek_famo_login', 'iskonek_user'] LOOP
        IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = r) THEN
            EXECUTE format('CREATE ROLE %I LOGIN', r);   -- no password until you set one
        END IF;
    END LOOP;

    -- No application role may be superuser or create databases/roles or bypass RLS.
    FOREACH r IN ARRAY ARRAY['iskonek_student_role', 'iskonek_famo_role', 'iskonek_student_login',
                             'iskonek_famo_login', 'iskonek_user'] LOOP
        EXECUTE format('ALTER ROLE %I NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS', r);
    END LOOP;
    ALTER ROLE iskonek_student_role NOLOGIN;
    ALTER ROLE iskonek_famo_role NOLOGIN;

    -- Each login gets exactly one group role. iskonek_user gets none, so it can
    -- never SET ROLE into a privileged role.
    EXECUTE 'REVOKE iskonek_student_role, iskonek_famo_role FROM iskonek_user';
    EXECUTE 'REVOKE iskonek_famo_role FROM iskonek_student_login';
    EXECUTE 'REVOKE iskonek_student_role FROM iskonek_famo_login';
    IF NOT pg_has_role('iskonek_student_login', 'iskonek_student_role', 'MEMBER') THEN
        EXECUTE 'GRANT iskonek_student_role TO iskonek_student_login';
    END IF;
    IF NOT pg_has_role('iskonek_famo_login', 'iskonek_famo_role', 'MEMBER') THEN
        EXECUTE 'GRANT iskonek_famo_role TO iskonek_famo_login';
    END IF;

    FOREACH r IN ARRAY ARRAY['iskonek_student_login', 'iskonek_famo_login', 'iskonek_user'] LOOP
        EXECUTE format('GRANT CONNECT ON DATABASE %I TO %I', current_database(), r);
    END LOOP;
END
$$;

-- 2. Reset: remove default/PUBLIC and the old broad grants ----------------------
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL TABLES    IN SCHEMA public FROM PUBLIC, iskonek_user, iskonek_student_role, iskonek_famo_role;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC, iskonek_user, iskonek_student_role, iskonek_famo_role;
REVOKE CREATE ON SCHEMA public FROM iskonek_user, iskonek_student_role, iskonek_famo_role;
GRANT USAGE ON SCHEMA public TO iskonek_user, iskonek_student_role, iskonek_famo_role;

-- Application functions/procedures are callable only where granted below.
-- (Extension functions such as pg_trgm are not touched.)
DO $$
DECLARE
    p record;
BEGIN
    FOR p IN
        SELECT oid::regprocedure AS sig
        FROM pg_proc
        WHERE pronamespace = 'public'::regnamespace
          AND proname ~ '^(fn_|sp_|trg_|iskonek_)'
    LOOP
        EXECUTE format('REVOKE ALL ON ROUTINE %s FROM PUBLIC, iskonek_user, iskonek_student_role, iskonek_famo_role', p.sig);
    END LOOP;
END
$$;

-- Future routines created in public are not executable by PUBLIC; grant them explicitly.
ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE EXECUTE ON FUNCTIONS FROM PUBLIC;

-- 3. Trigger functions run with the owner's rights ------------------------------
-- Students and guests must not be able to write status_history or
-- admin_activity_logs directly, but the triggers must still write them.
ALTER FUNCTION public.trg_record_report_status_history() SECURITY DEFINER SET search_path = public, pg_temp;
ALTER FUNCTION public.trg_audit_report_changes()         SECURITY DEFINER SET search_path = public, pg_temp;
ALTER FUNCTION public.trg_audit_custody_changes()        SECURITY DEFINER SET search_path = public, pg_temp;
ALTER FUNCTION public.trg_audit_user_changes()           SECURITY DEFINER SET search_path = public, pg_temp;

-- 4. Grants -------------------------------------------------------------------
-- 4a. iskonek_user: NOT-LOGGED-IN connection only (browse, login lookup,
--     sign-up/verify, password reset, and the role lookup in config/db.php).
GRANT SELECT, INSERT ON public.users TO iskonek_user;
GRANT UPDATE (full_name, password_hash, role, account_status, first_name, last_name, contact, program, section)
    ON public.users TO iskonek_user;
GRANT USAGE ON SEQUENCE public.users_user_id_seq TO iskonek_user;
GRANT SELECT ON public.reports, public.categories TO iskonek_user;
GRANT SELECT (report_id, is_currently_held) ON public.item_custody TO iskonek_user;
GRANT EXECUTE ON FUNCTION public.fn_browse_reports, public.fn_category_ids TO iskonek_user;

-- 4b. Student (iskonek_student_role): browse, own reports, notifications.
--     password_hash is not readable by students.
GRANT SELECT (user_id, full_name, institutional_email, role, account_status, created_at,
              student_number, first_name, last_name, contact, program, section)
    ON public.users TO iskonek_student_role;
GRANT SELECT, INSERT ON public.reports TO iskonek_student_role;          -- post a report (sp_create_report)
GRANT UPDATE (status) ON public.reports TO iskonek_student_role;         -- mark done / reopen (sp_set_report_status)
GRANT SELECT, INSERT ON public.categories TO iskonek_student_role;       -- sp_create_report adds a missing category
GRANT SELECT (report_id, is_currently_held) ON public.item_custody TO iskonek_student_role;
GRANT SELECT, INSERT ON public.notifications TO iskonek_student_role;
GRANT UPDATE (is_read) ON public.notifications TO iskonek_student_role;
GRANT USAGE ON SEQUENCE public.reports_report_id_seq, public.categories_category_id_seq,
                        public.notifications_notification_id_seq TO iskonek_student_role;
GRANT EXECUTE ON FUNCTION public.fn_browse_reports, public.fn_category_ids, public.fn_unread_count
    TO iskonek_student_role;
GRANT EXECUTE ON PROCEDURE public.sp_create_report, public.sp_set_report_status TO iskonek_student_role;

-- 4c. FaMO / Admin (iskonek_famo_role): everything the admin pages do.
GRANT SELECT, INSERT ON public.users TO iskonek_famo_role;
GRANT UPDATE (full_name, institutional_email, password_hash, role, account_status)
    ON public.users TO iskonek_famo_role;
GRANT SELECT, INSERT, DELETE ON public.reports TO iskonek_famo_role;     -- existing admin "delete report"
GRANT UPDATE (item_name, report_type, description, location, date_occurred, photo_path,
              status, brand, item_color, category_id)
    ON public.reports TO iskonek_famo_role;
GRANT SELECT, INSERT ON public.categories TO iskonek_famo_role;
GRANT SELECT, INSERT ON public.item_custody TO iskonek_famo_role;
GRANT UPDATE (is_currently_held, released_by, released_at, claimant_name, claimant_student_id,
              claimant_email, release_remarks, receipt_sent_at)
    ON public.item_custody TO iskonek_famo_role;
GRANT SELECT, INSERT, DELETE ON public.notifications TO iskonek_famo_role;
GRANT UPDATE (user_id, report_id, message, is_read) ON public.notifications TO iskonek_famo_role;
GRANT SELECT ON public.status_history TO iskonek_famo_role;              -- rows are written by trigger only
GRANT SELECT, INSERT ON public.admin_activity_logs TO iskonek_famo_role; -- append-only: no UPDATE/DELETE
GRANT USAGE ON SEQUENCE public.users_user_id_seq, public.reports_report_id_seq,
                        public.categories_category_id_seq, public.item_custody_custody_id_seq,
                        public.notifications_notification_id_seq, public.admin_activity_logs_log_id_seq
    TO iskonek_famo_role;
GRANT EXECUTE ON FUNCTION public.fn_report_statistics, public.fn_custody_statistics, public.fn_unread_count,
                          public.fn_category_ids, public.fn_browse_reports, public.fn_report_summary
    TO iskonek_famo_role;
GRANT EXECUTE ON PROCEDURE public.sp_create_report, public.sp_update_report, public.sp_set_report_status,
                           public.sp_add_custody, public.sp_release_custody, public.sp_create_notification,
                           public.sp_update_notification, public.sp_delete_notification
    TO iskonek_famo_role;
-- category_keywords is not used by the application: no role has access to it.

COMMIT;

-- 5. Notes
-- * Re-running 04_triggers.sql resets the SECURITY DEFINER setting of the trigger
--   functions (CREATE OR REPLACE). Re-run this script afterwards.
-- * Do NOT run the old "GRANT ... ON ALL TABLES ... TO iskonek_user" step of
--   tutorial/iskonek_user tutorial.txt again; it would undo this script.
-- * Check afterwards (as postgres):
--     SELECT grantee, table_name, privilege_type FROM information_schema.role_table_grants
--      WHERE grantee LIKE 'iskonek%' ORDER BY grantee, table_name;
