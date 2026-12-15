# ISKONEK Progress

## Requirement 3: PostgreSQL functions (partial)
| Function | Used by |
|---|---|
| `fn_report_statistics()` | admin/dashboard.php, admin/reports.php, admin/history.php |
| `fn_custody_statistics()` | admin/item-custody.php, admin/history.php |
| `fn_unread_count(user_id)` | client/includes/repository.php, admin/includes/helpers.php |
| `fn_browse_reports(hours, type, category, terms)` | reportsPage() in client/includes/repository.php (browse, search, filter, home) |

Script: `sqlcopy/03_functions.sql`. Not yet executed or tested.

## Requirement 2: indexes (added, not yet tested)
`sqlcopy/02_indexes.sql`: browse-order and trigram search indexes. Run it, then re-run `03_functions.sql`.

## Remaining
1. Run the script in pgAdmin and test the pages.
2. Re-run `sqlcopy/03_functions.sql`, then test browse, search, filters, sorting and paging.
3. Add a date-range summary report function and show it in the admin side.

## To continue
Run `sqlcopy/03_functions.sql` on `iskonek_db` after the existing setup scripts, before opening the site.
Do not start Requirement 4 until Requirement 3 is tested.
