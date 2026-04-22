# UNOclinic Password Reset (Brevo SMTP)

This project uses Laravel's built-in password reset flow (`forgot-password` and `reset-password` routes from `routes/auth.php`) for all account roles (admin, staff, client) through the same `users` table.

## What is already wired

- **Forgot Password page:** `/forgot-password`
- **Reset Password page:** `/reset-password/{token}`
- **Controllers:** `PasswordResetLinkController`, `NewPasswordController`
- **Token table:** `password_reset_tokens` (created in `database/migrations/0001_01_01_000000_create_users_table.php`)
- **Login page link:** `resources/views/auth/login.blade.php` includes `Forgot password?`

## Brevo SMTP environment values

Set these in your real `.env` (do not commit secrets):

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=YOUR_BREVO_SMTP_LOGIN
MAIL_PASSWORD=YOUR_BREVO_SMTP_PASSWORD
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=YOUR_VERIFIED_BREVO_SENDER_EMAIL
MAIL_FROM_NAME="${APP_NAME}"
```

For local:

```env
APP_URL=http://127.0.0.1:8000
```

For production:

```env
APP_URL=https://your-live-domain.example
```

`APP_URL` must match the deployed domain so reset links are generated correctly in all environments.

## Security behavior

- Forgot-password response is intentionally generic to avoid account enumeration.
- No role/account type is exposed in reset responses.
- Reset flow remains token-based and uses Laravel hashing defaults.

## Temporary SMTP test command

Use this command to verify SMTP quickly:

```bash
php artisan mail:test your-email@example.com
```

Command location: `routes/console.php`

This command sends a plain text test email via current SMTP settings. Remove it once SMTP verification is complete.

## Local test checklist (XAMPP)

1. Set Brevo SMTP values in `.env`
2. Run:
   - `php artisan config:clear`
   - `php artisan cache:clear`
   - `php artisan optimize:clear`
3. Run `php artisan mail:test your-email@example.com`
4. Visit `/forgot-password`
5. Submit an existing account email
6. Confirm reset email arrives
7. Open reset link
8. Set new password + confirm
9. Log in with new password

## Deployment checklist (InfinityFree/shared hosting)

1. Configure production `.env` with Brevo SMTP values
2. Set `APP_URL` to live domain
3. Ensure `MAIL_FROM_ADDRESS` is a Brevo-verified sender
4. Clear config/cache after deployment:
   - `php artisan config:clear`
   - `php artisan cache:clear`
   - `php artisan optimize:clear`
5. Re-test forgot-password flow on live site

### Hosting caveat

Some shared/free hosting plans can restrict outbound SMTP connections/ports. If delivery fails in production despite correct Brevo credentials, verify outbound SMTP allowance (port `587`) with the host.
