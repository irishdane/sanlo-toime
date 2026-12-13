# Security checklist

What the app already does, and what to set when putting it online.

## Built in

| Protection | How |
|---|---|
| Passwords stored safely | Hashed by Laravel (bcrypt), never stored as plain text |
| Strong passwords | At least 8 characters with letters and numbers (`AppServiceProvider`) |
| Password guessing | 5 wrong tries per email + device, then a 1-minute wait (`AuthController::login`); max 20 login and 5 sign-up requests per minute per device (`routes/web.php`) |
| SQL injection | All queries go through Eloquent / the query builder with bound values |
| XSS (injected scripts) | Blade `{{ }}` and the `esc()` helper on the Add DTR page escape everything users type |
| CSRF (fake form posts) | `@csrf` token on every form |
| Other scholars' records | Every entry and scan checks `user_id` against the logged-in scholar (403 otherwise) |
| Scanned DTR photos | Stored in `storage/app/private`, only served to their owner and to the head of their section (after confirming) or the coordinator |
| Roles | `role` and section confirmation cannot be set from any form; head and coordinator pages check the role on every request, and heads only see confirmed scholars of their own sections, read-only |
| Security headers | `app/Http/Middleware/SecurityHeaders.php`: Content-Security-Policy, no framing, nosniff, referrer policy, HSTS on HTTPS |
| Tampered CDN files | Bootstrap, Bootstrap Icons and Tesseract load with `integrity` hashes, so the browser refuses changed files |
| Demo account | `DatabaseSeeder` skips the demo scholar when `APP_ENV=production` |

## Before going online

Set these in the server's `.env` (never commit `.env`):

```env
APP_ENV=production
APP_DEBUG=false            # most important: debug pages expose secrets
APP_URL=https://your-domain
SESSION_SECURE_COOKIE=true # cookies only sent over HTTPS
```

- [ ] Run `php artisan key:generate` on the server once, so it has its own `APP_KEY`.
- [ ] Serve the site over **HTTPS** only.
- [ ] Use a hosted database (MySQL/Postgres) and back it up regularly.
- [ ] Keep `storage/app/private` on a persistent, private disk (scanned DTRs are personal records).
- [ ] Do **not** run `php artisan db:seed` with demo data on the live site.
- [ ] Run `php artisan config:cache` and `php artisan route:cache` after each deploy.
- [ ] If the host puts the app behind a proxy/load balancer (Railway, Laravel Cloud, etc.) and HTTPS links break, trust the proxy in `bootstrap/app.php`: `$middleware->trustProxies(at: '*');`

## Keep it secure

- Run `composer audit` now and then; when it reports something, run `composer update` and re-test.
- If you upgrade Bootstrap or Tesseract, update their `integrity` hashes too.
- `GEMINI_API_KEY` lives only in the server's `.env`; the browser never sees it. If it leaks, delete it in
  Google AI Studio and create a new one. AI reads are limited per scholar per day and per minute.

## Still to do (needs an email service)

- [ ] "Forgot password?" reset by email
- [ ] Email verification, and optionally only allow `@ust.edu.ph` addresses
