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

-- Categories whose name matches a pattern. A function (not a subquery) lets the
-- planner see how many there are, so it can use idx_reports_search.
CREATE OR REPLACE FUNCTION public.fn_category_ids(p_pattern text)
RETURNS integer[] LANGUAGE sql STABLE AS $$
    SELECT ARRAY(SELECT category_id FROM public.categories WHERE category_name ILIKE p_pattern);
$$;

-- Browse search/filter: not archived, and open or resolved within p_hours.
-- p_type / p_category: NULL = any. p_terms: LIKE patterns that must all match ('{}' = no search).
CREATE OR REPLACE FUNCTION public.fn_browse_reports(p_hours integer, p_type text, p_category text, p_terms text[])
RETURNS SETOF public.reports
LANGUAGE sql STABLE AS $$
    SELECT r.*
    FROM public.reports r
    JOIN public.categories c ON c.category_id = r.category_id
    WHERE r.status <> 'Archived'
      AND (r.status NOT IN ('Completed', 'Resolved', 'Claimed')
           OR r.updated_at >= LOCALTIMESTAMP - make_interval(hours => p_hours))
      AND (p_type IS NULL OR r.report_type = p_type)
      AND (p_category IS NULL OR c.category_name = p_category)
      -- Indexed pre-filter on the first word; the last line checks every word.
      AND (p_terms[1] IS NULL
           OR (r.item_name::text || E'\n' || COALESCE(r.brand, '') || E'\n' || COALESCE(r.item_color, '') || E'\n' || r.description || E'\n' || r.location) ILIKE p_terms[1]
           OR r.category_id = ANY (public.fn_category_ids(p_terms[1])))
      AND concat_ws(E'\n', r.item_name, r.brand, r.item_color, r.description, r.location, c.category_name) ILIKE ALL (p_terms);
$$;

-- Summary report per category for reports dated p_from to p_to (inclusive).
CREATE OR REPLACE FUNCTION public.fn_report_summary(p_from date, p_to date)
RETURNS TABLE (category text, lost bigint, found bigint, resolved bigint, resolution_rate numeric)
LANGUAGE sql STABLE AS $$
    SELECT c.category_name::text,
           COUNT(*) FILTER (WHERE r.report_type = 'Lost'),
           COUNT(*) FILTER (WHERE r.report_type = 'Found'),
           COUNT(*) FILTER (WHERE r.status IN ('Resolved', 'Completed', 'Claimed')),
           ROUND(100.0 * COUNT(*) FILTER (WHERE r.status IN ('Resolved', 'Completed', 'Claimed')) / COUNT(*), 1)
    FROM public.reports r
    JOIN public.categories c ON c.category_id = r.category_id
    WHERE r.date_occurred BETWEEN p_from AND p_to
    GROUP BY c.category_name
    ORDER BY c.category_name;
$$;

COMMIT;
