-- ISKONEK Requirement 4: PostgreSQL stored procedures (Create / Update / Delete)
-- Run after iskonek_db.sql, 03_functions.sql and 04_triggers.sql.
-- Safe to re-run: only CREATE OR REPLACE PROCEDURE. Changes no data and never
-- touches the generated reports. Status history and admin audit logging are
-- still done by the Requirement 6 triggers, so the procedures do not repeat them.
-- The application sets app.user_id before calling these (see admin/includes/auth.php
-- and createReport()/setReportStatus() in client/includes/repository.php).

BEGIN;

-- ---------------------------------------------------------------------------
-- CREATE: report (student form and admin "create report" modal)
-- Finds or creates the category, inserts the report, then either opens a FaMO
-- custody record (admin-created Found item) or notifies the student and admins.
-- ---------------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE public.sp_create_report(
    p_user_id       integer,
    p_category_name varchar,
    p_report_type   varchar,
    p_item_name     varchar,
    p_description   text,
    p_date_occurred date,
    p_location      varchar,
    p_photo_path    varchar,
    p_brand         varchar,
    p_item_color    varchar,
    p_show_email    boolean,
    p_show_contact  boolean,
    p_admin_created boolean,
    INOUT p_report_id integer DEFAULT NULL
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_category_id integer;
    v_status      varchar(30);
BEGIN
    IF NOT EXISTS (SELECT 1 FROM public.users WHERE user_id = p_user_id) THEN
        RAISE EXCEPTION 'User % does not exist.', p_user_id;
    END IF;
    IF p_report_type NOT IN ('Lost', 'Found') THEN
        RAISE EXCEPTION 'Report type must be Lost or Found.';
    END IF;
    IF btrim(COALESCE(p_category_name, '')) = '' OR btrim(COALESCE(p_item_name, '')) = ''
       OR btrim(COALESCE(p_description, '')) = '' OR btrim(COALESCE(p_location, '')) = '' THEN
        RAISE EXCEPTION 'Category, item name, description and location are required.';
    END IF;
    IF p_date_occurred IS NULL OR p_date_occurred > CURRENT_DATE THEN
        RAISE EXCEPTION 'Date occurred must be today or earlier.';
    END IF;

    SELECT category_id INTO v_category_id
    FROM public.categories
    WHERE LOWER(category_name) = LOWER(p_category_name)
    LIMIT 1;

    IF v_category_id IS NULL THEN
        INSERT INTO public.categories (category_name, description)
        VALUES (p_category_name, 'Client-submitted category')
        RETURNING category_id INTO v_category_id;
    END IF;

    v_status := CASE WHEN p_admin_created AND p_report_type = 'Found' THEN 'In Custody' ELSE 'Active' END;

    INSERT INTO public.reports (
        user_id, category_id, report_type, item_name, description,
        date_occurred, location, photo_path, status, brand, item_color,
        show_email, show_contact
    )
    VALUES (
        p_user_id, v_category_id, p_report_type, p_item_name, p_description,
        p_date_occurred, p_location, p_photo_path, v_status, p_brand, p_item_color,
        COALESCE(p_show_email, FALSE), COALESCE(p_show_contact, FALSE)
    )
    RETURNING report_id INTO p_report_id;

    IF p_admin_created AND p_report_type = 'Found' THEN
        INSERT INTO public.item_custody (report_id, received_by) VALUES (p_report_id, p_user_id);
    ELSIF NOT p_admin_created THEN
        INSERT INTO public.notifications (user_id, report_id, message)
        VALUES (p_user_id, p_report_id,
                format('Your %s report "%s" was posted.', p_report_type, p_item_name));

        INSERT INTO public.notifications (user_id, report_id, message)
        SELECT user_id, p_report_id, format('New %s report: %s.', p_report_type, p_item_name)
        FROM public.users
        WHERE role = 'Admin' AND account_status = 'Active';
    END IF;
END;
$$;

-- ---------------------------------------------------------------------------
-- UPDATE: report details (admin Edit Report modal)
-- Updates the report; if the status changed, notifies the owner; if it moved a
-- Found report to In Custody with no open custody record, opens one.
-- ---------------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE public.sp_update_report(
    p_report_id     integer,
    p_admin_id      integer,
    p_category_id   integer,
    p_report_type   varchar,
    p_item_name     varchar,
    p_description   text,
    p_date_occurred date,
    p_location      varchar,
    p_photo_path    varchar,
    p_status        varchar,
    p_brand         varchar,
    p_item_color    varchar
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_old_status varchar(30);
    v_held       boolean;
BEGIN
    IF NOT EXISTS (SELECT 1 FROM public.users WHERE user_id = p_admin_id AND role = 'Admin') THEN
        RAISE EXCEPTION 'Only an administrator can update a report.';
    END IF;
    IF p_status NOT IN ('Active', 'In Custody', 'Resolved', 'Archived') THEN
        RAISE EXCEPTION 'Invalid report status: %.', p_status;
    END IF;
    IF p_report_type NOT IN ('Lost', 'Found') OR (p_report_type = 'Lost' AND p_status = 'In Custody') THEN
        RAISE EXCEPTION 'Invalid report type/status combination.';
    END IF;
    IF btrim(COALESCE(p_item_name, '')) = '' OR btrim(COALESCE(p_description, '')) = ''
       OR btrim(COALESCE(p_location, '')) = '' OR p_date_occurred IS NULL OR p_date_occurred > CURRENT_DATE THEN
        RAISE EXCEPTION 'Item name, description, location and a valid date are required.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM public.categories WHERE category_id = p_category_id) THEN
        RAISE EXCEPTION 'Category % does not exist.', p_category_id;
    END IF;

    SELECT status INTO v_old_status FROM public.reports WHERE report_id = p_report_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Report % does not exist.', p_report_id;
    END IF;

    UPDATE public.reports
    SET item_name = p_item_name, report_type = p_report_type, description = p_description,
        location = p_location, date_occurred = p_date_occurred, photo_path = p_photo_path,
        status = p_status, brand = p_brand, item_color = p_item_color, category_id = p_category_id
    WHERE report_id = p_report_id;

    IF p_status IS DISTINCT FROM v_old_status THEN
        INSERT INTO public.notifications (user_id, report_id, message)
        SELECT user_id, report_id,
               'Your report status was updated to '
               || CASE WHEN p_status = 'In Custody' THEN 'At FaMO' ELSE p_status END || '.'
        FROM public.reports WHERE report_id = p_report_id;
    END IF;

    SELECT EXISTS (SELECT 1 FROM public.item_custody
                   WHERE report_id = p_report_id AND is_currently_held = TRUE) INTO v_held;

    IF p_status = 'In Custody' AND p_report_type = 'Found' AND NOT v_held THEN
        INSERT INTO public.item_custody (report_id, received_by) VALUES (p_report_id, p_admin_id);
    END IF;
END;
$$;

-- ---------------------------------------------------------------------------
-- UPDATE: report status only (archive/restore, student mark done/active,
-- custody add/reopen). Optionally notifies the report owner.
-- ---------------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE public.sp_set_report_status(
    p_report_id    integer,
    p_new_status   varchar,
    p_notification text DEFAULT NULL
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_user_id integer;
BEGIN
    IF p_new_status NOT IN ('Active', 'Open', 'In Custody', 'Resolved', 'Completed', 'Claimed', 'Archived') THEN
        RAISE EXCEPTION 'Invalid report status: %.', p_new_status;
    END IF;

    SELECT user_id INTO v_user_id FROM public.reports WHERE report_id = p_report_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Report % does not exist.', p_report_id;
    END IF;

    -- The status-history and updated_at triggers fire from this UPDATE.
    UPDATE public.reports SET status = p_new_status WHERE report_id = p_report_id;

    IF p_notification IS NOT NULL AND btrim(p_notification) <> '' THEN
        INSERT INTO public.notifications (user_id, report_id, message)
        VALUES (v_user_id, p_report_id, p_notification);
    END IF;
END;
$$;

-- ---------------------------------------------------------------------------
-- CREATE: FaMO custody record for a Found report (Item Custody > Add Custody)
-- Returns the new custody_id and moves the report to In Custody.
-- ---------------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE public.sp_add_custody(
    p_report_id integer,
    p_admin_id  integer,
    INOUT p_custody_id integer DEFAULT NULL
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_type   varchar(20);
    v_status varchar(30);
BEGIN
    IF NOT EXISTS (SELECT 1 FROM public.users WHERE user_id = p_admin_id AND role = 'Admin') THEN
        RAISE EXCEPTION 'Only an administrator can add a custody record.';
    END IF;

    SELECT report_type, status INTO v_type, v_status
    FROM public.reports WHERE report_id = p_report_id FOR UPDATE;
    IF NOT FOUND OR v_type <> 'Found' THEN
        RAISE EXCEPTION 'Only a valid Found report can be added to FaMO custody.';
    END IF;
    IF EXISTS (SELECT 1 FROM public.item_custody WHERE report_id = p_report_id AND is_currently_held = TRUE) THEN
        RAISE EXCEPTION 'This item already has an active FaMO custody record.';
    END IF;

    INSERT INTO public.item_custody (report_id, received_by)
    VALUES (p_report_id, p_admin_id)
    RETURNING custody_id INTO p_custody_id;

    IF v_status <> 'In Custody' THEN
        UPDATE public.reports SET status = 'In Custody' WHERE report_id = p_report_id;
    END IF;
END;
$$;

-- ---------------------------------------------------------------------------
-- UPDATE: release a held custody item to its claimant (Item Custody > Claim)
-- Closes the custody record, resolves the report and notifies the owner.
-- ---------------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE public.sp_release_custody(
    p_custody_id          integer,
    p_admin_id            integer,
    p_released_at         date,
    p_claimant_name       varchar,
    p_claimant_student_id varchar,
    p_claimant_email      varchar,
    p_release_remarks     text DEFAULT NULL
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_report_id integer;
    v_status    varchar(30);
    v_item      varchar(150);
BEGIN
    IF NOT EXISTS (SELECT 1 FROM public.users WHERE user_id = p_admin_id AND role = 'Admin') THEN
        RAISE EXCEPTION 'Only an administrator can release an item.';
    END IF;
    IF btrim(COALESCE(p_claimant_name, '')) = '' OR btrim(COALESCE(p_claimant_student_id, '')) = ''
       OR btrim(COALESCE(p_claimant_email, '')) = '' THEN
        RAISE EXCEPTION 'Claimant name, student ID and email are required.';
    END IF;
    IF p_released_at IS NULL OR p_released_at > CURRENT_DATE THEN
        RAISE EXCEPTION 'Release date must be today or earlier.';
    END IF;

    SELECT ic.report_id INTO v_report_id
    FROM public.item_custody ic
    WHERE ic.custody_id = p_custody_id AND ic.is_currently_held = TRUE
    FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Custody record is not available for release.';
    END IF;

    UPDATE public.item_custody
    SET is_currently_held = FALSE, released_by = p_admin_id, released_at = p_released_at,
        claimant_name = p_claimant_name, claimant_student_id = p_claimant_student_id,
        claimant_email = p_claimant_email, release_remarks = NULLIF(p_release_remarks, ''),
        receipt_sent_at = CURRENT_TIMESTAMP
    WHERE custody_id = p_custody_id;

    SELECT status, item_name INTO v_status, v_item
    FROM public.reports WHERE report_id = v_report_id FOR UPDATE;

    IF v_status <> 'Resolved' THEN
        UPDATE public.reports SET status = 'Resolved' WHERE report_id = v_report_id;
    END IF;

    INSERT INTO public.notifications (user_id, report_id, message)
    SELECT user_id, report_id,
           'Your Found report "' || v_item || '" has been claimed and released.'
    FROM public.reports WHERE report_id = v_report_id;
END;
$$;

-- ---------------------------------------------------------------------------
-- CREATE / UPDATE / DELETE: admin-managed notifications
-- ---------------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE public.sp_create_notification(
    p_user_id   integer,
    p_report_id integer,
    p_message   text,
    INOUT p_notification_id integer DEFAULT NULL
)
LANGUAGE plpgsql
AS $$
BEGIN
    IF btrim(COALESCE(p_message, '')) = '' THEN
        RAISE EXCEPTION 'Notification message is required.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM public.users WHERE user_id = p_user_id) THEN
        RAISE EXCEPTION 'Recipient % does not exist.', p_user_id;
    END IF;
    IF p_report_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM public.reports WHERE report_id = p_report_id) THEN
        RAISE EXCEPTION 'Report % does not exist.', p_report_id;
    END IF;

    INSERT INTO public.notifications (user_id, report_id, message)
    VALUES (p_user_id, p_report_id, p_message)
    RETURNING notification_id INTO p_notification_id;
END;
$$;

CREATE OR REPLACE PROCEDURE public.sp_update_notification(
    p_notification_id integer,
    p_user_id         integer,
    p_report_id       integer,
    p_message         text
)
LANGUAGE plpgsql
AS $$
BEGIN
    IF btrim(COALESCE(p_message, '')) = '' THEN
        RAISE EXCEPTION 'Notification message is required.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM public.users WHERE user_id = p_user_id) THEN
        RAISE EXCEPTION 'Recipient % does not exist.', p_user_id;
    END IF;
    IF p_report_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM public.reports WHERE report_id = p_report_id) THEN
        RAISE EXCEPTION 'Report % does not exist.', p_report_id;
    END IF;

    UPDATE public.notifications
    SET user_id = p_user_id, report_id = p_report_id, message = p_message
    WHERE notification_id = p_notification_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Notification % does not exist.', p_notification_id;
    END IF;
END;
$$;

-- Deletes exactly one notification by primary key. Reports are never touched.
CREATE OR REPLACE PROCEDURE public.sp_delete_notification(p_notification_id integer)
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM public.notifications WHERE notification_id = p_notification_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Notification % does not exist.', p_notification_id;
    END IF;
END;
$$;

COMMIT;
