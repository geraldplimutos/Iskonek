# ISKONEK Admin Panel

This package contains the existing ISKONEK public-facing pages and the admin panel prototype. The admin interface uses **PHP templates, Bootstrap 5.3, Bootstrap Icons, and small page-specific JavaScript modules**.

## Admin modules

| Module | Page | Included functionality |
|---|---|---|
| Dashboard | `admin/dashboard.php` | Summary cards, recent reports, activity overview |
| Reports | `admin/reports.php` | Sample report list, search/filter, view/edit, archive/restore/delete UI |
| Item Custody | `admin/item-custody.php` | Sample custody records, add/view/edit, status and claim workflow, activity timeline, receipt print template, pagination |
| History & Archive | `admin/history.php` | Historical/archive sample records, view details, archive/restore confirmation, keyword/category/status/date filters |
| User Management | `admin/users.php` | Sample users, search/filter, add/edit profile UI, role selection, account status toggle |
| Notifications | `admin/notifications.php` | Sample announcements, search/filter, create/edit, draft/publish toggle, read-state UI |
| Activity Logs | `admin/activity-logs.php` | Sample read-only activity log with search and category filter |
| Settings | `admin/settings.php` | General system information, admin profile fields, preferences, browser-local save prototype |

## Project structure

```text
admin/
  components/       Reusable modals, cards, receipt templates
  includes/         Shared page head, sidebar, topbar, footer, helpers
  dashboard.php
  reports.php
  item-custody.php
  history.php
  users.php
  notifications.php
  activity-logs.php
  settings.php
assets/
  css/              Existing public and admin stylesheets
  js/
    admin.js        Existing reports/custody/history interactions
    admin-modules.js Page-specific users/notifications/settings/log filters
```

## Front-end prototype and persistence

- Most PHP arrays are **sample data placeholders** intended to be replaced by database query results.
- JavaScript interactions that modify the current table are browser-side demonstrations. They do not write to MySQL and most changes reset when the page reloads.
- Admin Settings uses `localStorage` to demonstrate retaining preferences in the same browser. Replace this with authenticated server-side settings storage.
- History and report archive interactions are not yet a fully synchronized, database-backed archive workflow. A future backend should use one canonical report record and an archive timestamp/status rather than maintaining separate unrelated copies.
- Notification delivery, email sending, authorization, role enforcement, password changes, and audit logging must be implemented and validated server-side.
- The receipt remains a static editable print placeholder as requested; it is not populated from the selected custody record.

## Future database integration

Recommended tables/entities (adapt to your final ERD):

- `users`: `user_id`, `student_id`, `name`, `email`, `role`, `status`, `created_at`, `updated_at`
- `reports`: `report_id`, `user_id`, `item_name`, `type`, `category`, `description`, `location`, `date_reported`, `status`, `image_path`, `created_at`, `updated_at`
- `custody_records`: `custody_id`, `report_id`, `item_name`, `category`, `description`, `date_received`, `received_by`, `storage_location`, `status`, `claimed_by`, `date_claimed`
- `claim_records` (if claims need their own lifecycle): `claim_id`, `custody_id`, `claimant_user_id`, `verification_status`, `verified_by`, `verified_at`, `remarks`
- `report_history` or an audit/event table: `history_id`, `report_id`, `action`, `handled_by`, `remarks`, `created_at`
- `notifications`: `notification_id`, `title`, `message`, `audience`, `type`, `status`, `created_by`, `published_at`
- `notification_reads`: `notification_id`, `user_id`, `read_at`
- `activity_logs`: `log_id`, `actor_user_id`, `action`, `entity_type`, `entity_id`, `metadata`, `created_at`
- `system_settings`: `setting_key`, `setting_value`, `updated_by`, `updated_at`

Use prepared statements, server-side validation, authentication/authorization checks, CSRF protection for state-changing requests, and output escaping for all database-derived values. Do not trust role/status values supplied by the browser.

## Run locally

1. Extract the ZIP into your local PHP server directory (for example, `htdocs`).
2. Start Apache/PHP using XAMPP, Laragon, or your preferred PHP environment.
3. Open `http://localhost/sad-wd-dba-finals/` for the public site.
4. Open `http://localhost/sad-wd-dba-finals/admin/dashboard.php` for the admin dashboard.

Bootstrap 5.3 and Bootstrap Icons are loaded from CDN, so an internet connection is needed for those assets unless you download and serve them locally.
