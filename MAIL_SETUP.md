# ISKONEK email OTP setup

The registration flow sends a six-digit verification code through Gmail SMTP.

Configure these environment variables in the Apache/PHP environment:

- `ISKONEK_SMTP_EMAIL` — the Gmail address used as the sender.
- `ISKONEK_SMTP_APP_PASSWORD` — a Gmail App Password (not the normal Gmail password).

For a local XAMPP Apache installation, you can set them in the Apache virtual-host configuration or the Apache environment configuration, then restart Apache. Do not put real credentials in a committed PHP file, ZIP archive, or public repository.

The app-password value in the supplied `wow.zip` was exposed in source code. Revoke that app password in the Google Account security settings and generate a new one before configuring ISKONEK. Do not reuse the exposed value.

Registration flow:
1. The student submits the signup form.
2. ISKONEK validates the student details and checks existing email/student number records.
3. ISKONEK creates or refreshes a Pending student account.
4. ISKONEK sends a six-digit OTP email.
5. The OTP is held in the PHP session and expires after 10 minutes.
6. The account becomes Active only after successful OTP verification.

The registration handler uses the existing ISKONEK users columns already referenced by the client repository: `student_number`, `first_name`, `last_name`, `contact`, `program`, and `section`, in addition to the standard account fields. The ZIP includes `sqlcopy/migrations/2026_12_add_student_signup_fields.sql` for the columns missing from the supplied database dump. Run that migration once against `iskonek_db` before testing.
