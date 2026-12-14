# ISKONEK email setup

ISKONEK sends account verification codes and item-release receipts through Gmail SMTP.

Configure these environment variables in the Apache/PHP environment:

- `ISKONEK_SMTP_EMAIL` — the Gmail address used as the sender.
- `ISKONEK_SMTP_APP_PASSWORD` — a Gmail App Password (not the normal Gmail password).

For a local XAMPP Apache installation, set them in the Apache virtual-host configuration or Apache environment configuration, then restart Apache. Do not put real credentials in a committed PHP file, ZIP archive, or public repository.

An app password was previously committed in the project source. Revoke it in the Google Account security settings and generate a new one before configuring ISKONEK. Do not reuse the exposed value.

Registration flow:
1. The student submits the signup form.
2. ISKONEK validates the student details and checks existing email/student number records.
3. ISKONEK creates or refreshes a Pending student account.
4. ISKONEK sends a six-digit OTP email.
5. The OTP is held in the PHP session, expires after 10 minutes, and allows at most five attempts.
6. The account becomes Active only after successful OTP verification.

Claim receipt flow:
1. An administrator opens the custody record and enters the claimant's name, student ID, email, release date, and optional remarks.
2. ISKONEK emails a receipt to the claimant before completing the release. If SMTP fails, the item remains in FaMO custody and staff can correct the email or retry.

The same SMTP environment variables above are used for receipts.
Run `sqlcopy/migrations/2026_12_add_student_signup_fields.sql` on an existing database to add the claimant and receipt fields.

The registration handler uses the profile fields in `sqlcopy/migrations/2026_12_add_student_signup_fields.sql`. Run that migration against an existing database after importing the dump. It is safe to rerun.
