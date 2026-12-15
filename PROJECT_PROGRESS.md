# ISKONEK Progress

## Requirement 3: PostgreSQL functions (partial)
| Function | Used by |
|---|---|
| `fn_report_statistics()` | admin/dashboard.php, admin/reports.php, admin/history.php |
| `fn_custody_statistics()` | admin/item-custody.php, admin/history.php |
| `fn_unread_count(user_id)` | client/includes/repository.php, admin/includes/helpers.php |

Script: `sqlcopy/03_functions.sql`. Not yet executed or tested.

## Remaining
1. Run the script in pgAdmin and test the pages.
2. Add a search/filter function and use it in `reportsPage()`.
3. Add a date-range summary report function and show it in the admin side.

## To continue
Run `sqlcopy/03_functions.sql` on `iskonek_db` after the existing setup scripts, before opening the site.
Do not start Requirement 4 until Requirement 3 is tested.
