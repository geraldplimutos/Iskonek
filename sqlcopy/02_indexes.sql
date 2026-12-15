-- Requirement 2: browse and search indexes. Safe to re-run; changes no data.
CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- Newest / oldest and A-Z browsing
CREATE INDEX IF NOT EXISTS idx_reports_browse_date ON public.reports (created_at DESC, report_id DESC) WHERE status <> 'Archived';
CREATE INDEX IF NOT EXISTS idx_reports_browse_name ON public.reports (item_name, report_id DESC) WHERE status <> 'Archived';

-- Keyword search (expression must match fn_browse_reports)
CREATE INDEX IF NOT EXISTS idx_reports_search ON public.reports USING gin
 ((item_name::text || E'\n' || COALESCE(brand, '') || E'\n' || COALESCE(item_color, '') || E'\n' || description || E'\n' || location) gin_trgm_ops);

ANALYZE public.reports;
