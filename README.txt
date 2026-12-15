ISKONEK - Requirement 6 Trigger Implementation Patch

Files in this patch:
- sqlcopy/04_triggers.sql
- admin/includes/auth.php
- admin/includes/helpers.php
- client/includes/repository.php

Before applying:
1. BACK UP your current iskonek_db database.
2. Commit or copy your current PHP project files so you can roll back.
3. This patch is based on the uploaded iskonek-main-review ZIP and its current table definitions.

Apply SQL:
1. Open pgAdmin and select the iskonek_db database.
2. Open Query Tool.
3. Open and execute sqlcopy/04_triggers.sql.
4. Confirm the query completes and commits successfully.

Apply PHP files:
Copy the three PHP files into the matching locations in your project, replacing the old versions.

What it implements:
- Report status history on report INSERT and actual status UPDATE.
- Administrator audit logging for report INSERT/UPDATE/DELETE.
- Administrator audit logging for item_custody INSERT/UPDATE/DELETE.
- Administrator audit logging for users INSERT/UPDATE/DELETE.
- Keeps the existing trg_reports_updated_at trigger from iskonek_db.sql.
- Prevents PHP from writing duplicate status_history entries and duplicate report/custody/user audit entries.
- Keeps PHP audit logging for notification actions, because this patch does not add a notification trigger.

Actor identity:
- admin/includes/auth.php sets app.user_id after the database confirms the signed-in admin.
- client/includes/repository.php sets app.user_id transaction-locally for report creation and student status changes.
- SQL validates the actor against public.users; it does not trust a PHP-supplied role value.
- If a status change occurs without app.user_id, the trigger falls back to the report owner so changed_by remains valid. This fallback is not a substitute for passing the real actor ID in future database procedures.

Important integration note:
Your teammate's future stored procedures must either run through the authenticated PHP connection with app.user_id already set, or explicitly set app.user_id within the transaction before modifying reports/custody/users. Do not add manual INSERTs into status_history or admin_activity_logs for report, custody, or user events; the triggers now own those records.

Verification:
- In pgAdmin, inspect Database > Schemas > public > Tables > reports > Triggers.
- Also inspect item_custody and users triggers.
- Test a report status change and check:
  SELECT * FROM status_history ORDER BY history_id DESC LIMIT 10;
- Test an admin report/custody/user action and check:
  SELECT * FROM admin_activity_logs ORDER BY log_id DESC LIMIT 10;
- PHP syntax was checked for all three modified PHP files.

Limitations:
The SQL was authored against the schema in the supplied ZIP, but could not be executed against your live PostgreSQL instance here. Run it on a database backup first and send any PostgreSQL error verbatim for correction. Requirement 5 permissions/roles are intentionally not included in this patch.
