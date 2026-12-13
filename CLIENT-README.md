# ISKONEK Client Side (Students)

PHP templates + Bootstrap 5.3 + small page-specific JS files. Mirrors the `/admin` structure.

## Run
Open `http://localhost/sad-wd-dba-finals/` (redirects to `/client`).
Demo login: student number `2023-00001-ST-0`, password `demo1234` (all sample accounts use that password).

## Structure
```text
client/
  includes/    init, helpers, repository (data layer), validators, header/navbar/footer, sample-data
  components/  brand, item-card, auth-form, confirm-modal, report-actions, login-required-modal
  *.php        index, browse, report-new, report-view, my-reports, notifications, login, signup, logout, report-action
config/lookups.php   programs, sections, categories + keywords, status labels (shared lists)
assets/css/client.css
assets/js/client/    guard, browse, auth, report-form, report-actions
```

## Sample data vs database
- Everything reads and writes through `client/includes/repository.php`. For now it stores sample data in the PHP session.
- When MySQL is ready, rewrite only the function bodies in that file (keep names and returned array shapes).
- Passwords already use `password_hash` / `password_verify`; uploads are validated and saved to `assets/uploads/`.

## Rules implemented
- Guests can browse; viewing an item or posting asks them to log in.
- Student number is the unique account ID and is never shown. Reports show name, program and section; email / mobile only if the poster ticks them.
- Poster marks own report found (Lost) or claimed (Found). It stays in Browse for 24 hours (`RESOLVED_VISIBLE_HOURS`), can be undone until then, and is never deleted.
- Category is suggested from the item name (English/Filipino keywords in `config/lookups.php`) and can be changed.
