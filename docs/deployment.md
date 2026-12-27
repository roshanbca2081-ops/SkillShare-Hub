# SkillShare Hub Deployment Checklist

## Environment

Set these server environment variables instead of committing secrets:

- `SKILLSHARE_DB_HOST`
- `SKILLSHARE_DB_NAME`
- `SKILLSHARE_DB_USER`
- `SKILLSHARE_DB_PASS`
- `SKILLSHARE_APP_URL` (public HTTPS origin)
- `SKILLSHARE_PAYMENT_ENV=production`
- `SKILLSHARE_ESEWA_PRODUCT_CODE`
- `SKILLSHARE_ESEWA_SECRET_KEY`
- `SKILLSHARE_KHALTI_SECRET_KEY`
- `SKILLSHARE_NPR_PER_USD`
- Gmail SMTP variables documented in `docs/authentication.md`
- Google OAuth variables documented in `docs/google-signin-xampp.md`

Do not commit `config/*.local.php` or environment secret files.

## Apache / PHP

- Enable `mod_headers` and `mod_php` or the PHP-FPM equivalent.
- Enable outbound HTTPS and PHP cURL.
- Set PHP `session.cookie_httponly=1`, `session.cookie_samesite=Lax`, and `session.cookie_secure=1` behind HTTPS.
- Set `display_errors=Off` and a dedicated application log file.
- Ensure `uploads/` and all upload subdirectories are writable by Apache/PHP, but scripts cannot execute there.
- Keep the project outside public web root if possible, or deny `.sql`, `.md`, `config/`, `database/`, `backups/`, and `scripts/` from direct HTTP access.

## Database

1. Create the database and import the canonical schema.
2. Apply migrations in chronological filename order.
3. Use a dedicated least-privilege MySQL account for production.
4. Never use the `root` account for the application.
5. Back up the database before migrations and deployments.

## Payments

1. Complete eSewa and Khalti sandbox tests before production.
2. Test success, cancel, failure, unknown/pending, duplicate callback, and admin recheck cases.
3. Configure a public HTTPS callback origin.
4. Recheck pending payments with provider lookup APIs; never accept a browser-only success result.

## Final Checks

Run:

```powershell
php scripts/smoke-test.php
```

Then manually test:

- Login/logout and role authorization
- Fresher, mentor, and admin dashboards
- Mentor registration approval workflow
- Session creation and unique Jitsi room generation
- Approved-fresher-only join and mentor join history
- Assignment, message, resource, and profile uploads
- eSewa and Khalti sandbox redirects
- Mobile navigation and table overflow
