-- Requirement 3: PostgreSQL functions. Safe to re-run; changes no data.
BEGIN;

CREATE OR REPLACE FUNCTION public.fn_report_statistics()
RETURNS TABLE (total bigint, active bigint, in_custody bigint, resolved bigint, archived bigint, lost bigint, found bigint)
LANGUAGE sql STABLE AS $$
    SELECT COUNT(*),
           COUNT(*) FILTER (WHERE status IN ('Active', 'Open')),
           COUNT(*) FILTER (WHERE status = 'In Custody'),
           COUNT(*) FILTER (WHERE status IN ('Resolved', 'Completed', 'Claimed')),
           COUNT(*) FILTER (WHERE status = 'Archived'),
           COUNT(*) FILTER (WHERE report_type = 'Lost'),
           COUNT(*) FILTER (WHERE report_type = 'Found')
    FROM public.reports;
$$;

CREATE OR REPLACE FUNCTION public.fn_custody_statistics()
RETURNS TABLE (total bigint, available bigint, claimed bigint)
LANGUAGE sql STABLE AS $$
    SELECT COUNT(*),
           COUNT(*) FILTER (WHERE is_currently_held),
           COUNT(*) FILTER (WHERE NOT is_currently_held)
    FROM public.item_custody;
$$;

CREATE OR REPLACE FUNCTION public.fn_unread_count(p_user_id integer)
RETURNS bigint LANGUAGE sql STABLE AS $$
    SELECT COUNT(*) FROM public.notifications WHERE user_id = p_user_id AND is_read = FALSE;
$$;

COMMIT;
