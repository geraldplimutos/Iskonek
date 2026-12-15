--
-- IMPORTANT:
-- 1. Run this script against the ISKONEK PostgreSQL database AFTER importing
--    sqlcopy/iskonek_db.sql and applying the required user/profile migrations.
-- 2. This creates exactly 1,000,000 additional rows in public.reports.
-- 3. It uses existing active Student users and existing categories, preserving
--    the reports -> users/categories foreign-key relationships.
-- 4. This is a one-time seed script. It intentionally stops if its marker rows
--    already exist, preventing accidental duplicate generation.
--
-- Suggested execution:
--   psql -U postgres -d iskonek_db -f generate_1m_reports.sql
-- Or open this file in pgAdmin Query Tool and execute it.

BEGIN;

-- Validate parent records and prevent accidental duplicate execution.
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM public.users
        WHERE role = 'Student'
          AND account_status = 'Active'
    ) THEN
        RAISE EXCEPTION
            'No active Student users found. Add/activate at least one Student account before generating demo reports.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM public.categories) THEN
        RAISE EXCEPTION
            'No categories found. Seed public.categories before generating demo reports.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM public.reports
        WHERE item_name LIKE 'DBA Demo Item #%'
    ) THEN
        RAISE EXCEPTION
            'DBA demo rows already exist. This script is designed to run once; remove the prior demo dataset deliberately before rerunning.';
    END IF;
END
$$;

WITH
student_pool AS (
    SELECT
        user_id,
        ROW_NUMBER() OVER (ORDER BY user_id) AS rn
    FROM public.users
    WHERE role = 'Student'
      AND account_status = 'Active'
),
student_count AS (
    SELECT COUNT(*)::bigint AS total FROM student_pool
),
category_pool AS (
    SELECT
        category_id,
        category_name,
        ROW_NUMBER() OVER (ORDER BY category_id) AS rn
    FROM public.categories
),
category_count AS (
    SELECT COUNT(*)::bigint AS total FROM category_pool
),
generated AS (
    SELECT
        gs.n,
        sp.user_id,
        cp.category_id,
        cp.category_name,
        CASE cp.category_name
            WHEN 'Electronics & Gadgets' THEN
                (ARRAY['Android smartphone', 'Laptop charger', 'Wireless earphones',
                       'USB flash drive', 'Tablet', 'Power bank', 'Computer mouse',
                       'Mechanical keyboard', 'Phone case', 'HDMI adapter'])
                [((gs.n - 1) % 10) + 1]
            WHEN 'IDs & Cards' THEN
                (ARRAY['Student identification card', 'ATM card', 'Library card',
                       'Campus access card', 'Transit card', 'Identification holder'])
                [((gs.n - 1) % 6) + 1]
            WHEN 'Bags & Wallets' THEN
                (ARRAY['Black backpack', 'Brown wallet', 'Pencil pouch',
                       'Coin purse', 'Shoulder bag', 'Laptop sleeve',
                       'Blue tote bag', 'Card holder'])
                [((gs.n - 1) % 8) + 1]
            WHEN 'Personal Items' THEN
                (ARRAY['Stainless tumbler', 'Black umbrella', 'House keys',
                       'Eyeglasses', 'Water bottle', 'Wristwatch',
                       'Reusable lunch container', 'Keychain'])
                [((gs.n - 1) % 8) + 1]
            WHEN 'Documents & Books' THEN
                (ARRAY['Mathematics textbook', 'Spiral notebook', 'Blue folder',
                       'Printed lecture notes', 'Laboratory manual',
                       'Research notebook', 'Brown envelope'])
                [((gs.n - 1) % 7) + 1]
            ELSE
                (ARRAY['Personal belonging', 'School supply', 'Electronic accessory',
                       'Bag or pouch', 'Document folder'])
                [((gs.n - 1) % 5) + 1]
        END AS generated_item_name,
        CASE
            WHEN gs.n % 2 = 0 THEN 'Lost'
            ELSE 'Found'
        END AS generated_report_type,
        (ARRAY[
            'Multimedia', 'Main Building', 'Library',
            'Cafeteria', 'Room 204', 'Computer Laboratory',
            'University Gymnasium', 'Registrar''s Office',
            'North Parking Area', 'New Building',
            'Auditorium', 'Campus Walkway'
        ])[((gs.n - 1) % 12) + 1] AS generated_location,
        (ARRAY[
            'Open', 'Active', 'Resolved', 'Claimed'
        ])[((gs.n - 1) % 4) + 1] AS generated_status
    FROM generate_series(1, 1000000) AS gs(n)
    CROSS JOIN student_count sc
    CROSS JOIN category_count cc
    JOIN student_pool sp
      ON sp.rn = ((gs.n - 1) % sc.total) + 1
    JOIN category_pool cp
      ON cp.rn = ((gs.n - 1) % cc.total) + 1
)
INSERT INTO public.reports (
    user_id,
    category_id,
    report_type,
    item_name,
    description,
    date_occurred,
    location,
    photo_path,
    status,
    created_at,
    updated_at
)
SELECT
    user_id,
    category_id,
    generated_report_type,
    'DBA Demo Item #' || LPAD(n::text, 7, '0') || ' - ' || generated_item_name,
    CASE generated_report_type
        WHEN 'Lost' THEN
            'Demonstration lost-item report generated for the ISKONEK Database Administration project. '
            || 'The owner is requesting assistance in locating this item.'
        ELSE
            'Demonstration found-item report generated for the ISKONEK Database Administration project. '
            || 'The item was turned in and is awaiting verification by the administrator.'
    END,
    CURRENT_DATE - ((n - 1) % 365)::integer,
    generated_location,
    NULL,
    generated_status,
    CURRENT_TIMESTAMP - (((n - 1) % 365)::text || ' days')::interval,
    CURRENT_TIMESTAMP - (((n - 1) % 365)::text || ' days')::interval
FROM generated;

-- Synchronize the SERIAL sequence with the final maximum report_id.
SELECT setval(
    pg_get_serial_sequence('public.reports', 'report_id'),
    (SELECT MAX(report_id) FROM public.reports),
    true
);

COMMIT;

-- Verification: the first result must be 1,000,000.
SELECT
    COUNT(*) AS generated_demo_reports,
    COUNT(DISTINCT user_id) AS linked_student_users,
    COUNT(DISTINCT category_id) AS linked_categories,
    COUNT(*) FILTER (WHERE report_type = 'Lost') AS lost_reports,
    COUNT(*) FILTER (WHERE report_type = 'Found') AS found_reports
FROM public.reports
WHERE item_name LIKE 'DBA Demo Item #%';

-- Overall report-table size after generation.
SELECT COUNT(*) AS total_reports_in_database
FROM public.reports;

-- Referential-integrity verification: both values must be zero.
SELECT
    COUNT(*) FILTER (WHERE u.user_id IS NULL) AS reports_with_missing_users,
    COUNT(*) FILTER (WHERE c.category_id IS NULL) AS reports_with_missing_categories
FROM public.reports r
LEFT JOIN public.users u ON u.user_id = r.user_id
LEFT JOIN public.categories c ON c.category_id = r.category_id
WHERE r.item_name LIKE 'DBA Demo Item #%';
