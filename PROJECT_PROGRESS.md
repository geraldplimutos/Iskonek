# ISKONEK Progress

## Requirement 3: PostgreSQL functions (all parts written)
| Function | Used by |
|---|---|
| `fn_report_statistics()` | admin/dashboard.php, admin/reports.php, admin/history.php |
| `fn_custody_statistics()` | admin/item-custody.php, admin/history.php |
| `fn_unread_count(user_id)` | client/includes/repository.php, admin/includes/helpers.php |
| `fn_browse_reports(hours, type, category, terms)` | reportsPage() in client/includes/repository.php (browse, search, filter, home) |
| `fn_category_ids(pattern)` | fn_browse_reports() |
| `fn_report_summary(from, to)` | admin/dashboard.php (Summary Report) |

Script: `sqlcopy/03_functions.sql`. Not yet executed or tested.

## Requirement 2: indexes (added, not yet tested)
`sqlcopy/02_indexes.sql`: browse-order and trigram search indexes. Run it, then re-run `03_functions.sql`.

## Remaining
1. Re-run `sqlcopy/03_functions.sql` and test the dashboard Summary Report.
2. Website testing of requirements 2 and 3.
3. Requirements 4, 5 and 7; verify 6.
