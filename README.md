systems analysis and design / ma'am lani
web development / sir cj
database administration / sir aris

group members:
cruzado, sam renly
limutos, gerald
silvano, mariah
valenzona, gabriel

## Local configuration

Configure these Apache/PHP environment variables before opening the site:

- `ISKONEK_DB_USERNAME` and `ISKONEK_DB_PASSWORD`
- `ISKONEK_SMTP_EMAIL` and `ISKONEK_SMTP_APP_PASSWORD` for email verification
- Optional database connection overrides: `ISKONEK_DB_HOST`, `ISKONEK_DB_PORT`, `ISKONEK_DB_NAME`

Import `sqlcopy/iskonek_db.sql`, then run `sqlcopy/migrations/2026_12_add_student_signup_fields.sql` against an existing database. The migration is safe to rerun.

Admin-created Found reports appear in the student report feed and are recorded as received by FaMO. Lost reports do not create custody records.
