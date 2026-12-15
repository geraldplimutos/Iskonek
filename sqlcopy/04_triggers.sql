-- ISKONEK Requirement 6: Database triggers
-- Run after iskonek_db.sql. This script is safe to run more than once.
-- The application should set app.user_id for each authenticated request.

BEGIN;

-- Resolve the authenticated actor from the connection context. Never trust a
-- role string supplied by PHP; the role is checked against public.users.
CREATE OR REPLACE FUNCTION public.iskonek_current_user_id()
RETURNS integer
LANGUAGE plpgsql
STABLE
AS $$
DECLARE
    v_text text;
    v_id integer;
BEGIN
    v_text := current_setting('app.user_id', true);
    IF v_text IS NULL OR v_text !~ '^[0-9]+$' THEN
        RETURN NULL;
    END IF;

    v_id := v_text::integer;
    PERFORM 1 FROM public.users WHERE user_id = v_id;
    IF NOT FOUND THEN
        RETURN NULL;
    END IF;
    RETURN v_id;
END;
$$;

CREATE OR REPLACE FUNCTION public.iskonek_current_admin_id()
RETURNS integer
LANGUAGE plpgsql
STABLE
AS $$
DECLARE
    v_id integer;
BEGIN
    v_id := public.iskonek_current_user_id();
    IF v_id IS NULL THEN
        RETURN NULL;
    END IF;

    PERFORM 1 FROM public.users WHERE user_id = v_id AND role = 'Admin';
    IF NOT FOUND THEN
        RETURN NULL;
    END IF;
    RETURN v_id;
END;
$$;

-- Keep the existing updated_at trigger/function. This trigger records the
-- initial status and every actual status change in status_history.
CREATE OR REPLACE FUNCTION public.trg_record_report_status_history()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_actor_id integer;
BEGIN
    v_actor_id := public.iskonek_current_user_id();

    IF TG_OP = 'INSERT' THEN
        INSERT INTO public.status_history
            (report_id, changed_by, old_status, new_status, remarks)
        VALUES
            (NEW.report_id, COALESCE(v_actor_id, NEW.user_id), NULL, NEW.status,
             'Initial report status');
        RETURN NEW;
    END IF;

    IF NEW.status IS DISTINCT FROM OLD.status THEN
        INSERT INTO public.status_history
            (report_id, changed_by, old_status, new_status, remarks)
        VALUES
            (NEW.report_id, COALESCE(v_actor_id, NEW.user_id), OLD.status, NEW.status,
             'Report status changed');
    END IF;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_reports_status_history_insert ON public.reports;
CREATE TRIGGER trg_reports_status_history_insert
AFTER INSERT ON public.reports
FOR EACH ROW EXECUTE FUNCTION public.trg_record_report_status_history();

DROP TRIGGER IF EXISTS trg_reports_status_history_update ON public.reports;
CREATE TRIGGER trg_reports_status_history_update
AFTER UPDATE OF status ON public.reports
FOR EACH ROW EXECUTE FUNCTION public.trg_record_report_status_history();

-- Report audit trail. admin_activity_logs is specifically an administrator
-- audit table, so student-created reports are not written into it.
CREATE OR REPLACE FUNCTION public.trg_audit_report_changes()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_admin_id integer;
    v_report_id integer;
    v_activity text;
BEGIN
    v_admin_id := public.iskonek_current_admin_id();
    IF v_admin_id IS NULL THEN
        IF TG_OP = 'DELETE' THEN RETURN OLD; ELSE RETURN NEW; END IF;
    END IF;

    IF TG_OP = 'INSERT' THEN
        v_report_id := NEW.report_id;
        v_activity := 'Created report';
    ELSIF TG_OP = 'UPDATE' THEN
        v_report_id := NEW.report_id;
        v_activity := 'Updated report';
    ELSE
        v_report_id := OLD.report_id;
        v_activity := 'Deleted report';
    END IF;

    INSERT INTO public.admin_activity_logs (admin_id, activity, target_type, target_id)
    VALUES (v_admin_id, v_activity, 'report', v_report_id);

    IF TG_OP = 'DELETE' THEN RETURN OLD; ELSE RETURN NEW; END IF;
END;
$$;

DROP TRIGGER IF EXISTS trg_reports_audit ON public.reports;
CREATE TRIGGER trg_reports_audit
AFTER INSERT OR UPDATE OR DELETE ON public.reports
FOR EACH ROW EXECUTE FUNCTION public.trg_audit_report_changes();

-- Custody audit trail. received_by/released_by provide a safe fallback when
-- a custody action is executed outside a normal authenticated web request.
CREATE OR REPLACE FUNCTION public.trg_audit_custody_changes()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_admin_id integer;
    v_target_id integer;
    v_activity text;
BEGIN
    v_admin_id := public.iskonek_current_admin_id();

    IF TG_OP = 'INSERT' THEN
        IF v_admin_id IS NULL THEN
            SELECT user_id INTO v_admin_id FROM public.users
            WHERE user_id = NEW.received_by AND role = 'Admin';
        END IF;
        v_target_id := NEW.custody_id;
        v_activity := 'Added item to FaMO custody';
    ELSIF TG_OP = 'UPDATE' THEN
        IF v_admin_id IS NULL THEN
            SELECT user_id INTO v_admin_id FROM public.users
            WHERE user_id = COALESCE(NEW.released_by, NEW.received_by) AND role = 'Admin';
        END IF;
        v_target_id := NEW.custody_id;
        IF OLD.is_currently_held IS TRUE AND NEW.is_currently_held IS FALSE THEN
            v_activity := 'Released item from FaMO custody';
        ELSE
            v_activity := 'Updated FaMO custody record';
        END IF;
    ELSE
        IF v_admin_id IS NULL THEN
            SELECT user_id INTO v_admin_id FROM public.users
            WHERE user_id = OLD.received_by AND role = 'Admin';
        END IF;
        v_target_id := OLD.custody_id;
        v_activity := 'Deleted FaMO custody record';
    END IF;

    IF v_admin_id IS NOT NULL THEN
        INSERT INTO public.admin_activity_logs (admin_id, activity, target_type, target_id)
        VALUES (v_admin_id, v_activity, 'custody', v_target_id);
    END IF;

    IF TG_OP = 'DELETE' THEN RETURN OLD; ELSE RETURN NEW; END IF;
END;
$$;

DROP TRIGGER IF EXISTS trg_item_custody_audit ON public.item_custody;
CREATE TRIGGER trg_item_custody_audit
AFTER INSERT OR UPDATE OR DELETE ON public.item_custody
FOR EACH ROW EXECUTE FUNCTION public.trg_audit_custody_changes();

-- User-management audit trail. A user cannot be the actor for their own
-- deletion because the audit table's admin_id foreign key must remain valid.
CREATE OR REPLACE FUNCTION public.trg_audit_user_changes()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_admin_id integer;
    v_target_id integer;
    v_activity text;
BEGIN
    v_admin_id := public.iskonek_current_admin_id();
    IF TG_OP = 'INSERT' THEN
        v_target_id := NEW.user_id;
        v_activity := 'Created user account';
    ELSIF TG_OP = 'UPDATE' THEN
        v_target_id := NEW.user_id;
        v_activity := 'Updated user account';
    ELSE
        v_target_id := OLD.user_id;
        v_activity := 'Deleted user account';
    END IF;

    IF v_admin_id IS NOT NULL THEN
        IF TG_OP = 'DELETE' THEN
            IF v_admin_id <> OLD.user_id THEN
                INSERT INTO public.admin_activity_logs (admin_id, activity, target_type, target_id)
                VALUES (v_admin_id, v_activity, 'user', v_target_id);
            END IF;
        ELSE
            INSERT INTO public.admin_activity_logs (admin_id, activity, target_type, target_id)
            VALUES (v_admin_id, v_activity, 'user', v_target_id);
        END IF;
    END IF;

    IF TG_OP = 'DELETE' THEN RETURN OLD; ELSE RETURN NEW; END IF;
END;
$$;

DROP TRIGGER IF EXISTS trg_users_audit ON public.users;
CREATE TRIGGER trg_users_audit
AFTER INSERT OR UPDATE OR DELETE ON public.users
FOR EACH ROW EXECUTE FUNCTION public.trg_audit_user_changes();

COMMIT;

-- Existing trigger retained from iskonek_db.sql:
-- trg_reports_updated_at -> update_timestamp_column()
