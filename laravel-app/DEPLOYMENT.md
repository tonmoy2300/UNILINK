# UniLink Deployment Checklist

## 1. Before first deploy

- [ ] Set a real university email domain in `app/Rules/UniversityEmail.php` and
      `app/Http/Controllers/Auth/GoogleController.php` (currently `bubt.edu.bd`).
- [ ] Create a Google Cloud OAuth client, restrict it to your domain, and set
      `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` / `GOOGLE_REDIRECT_URL` in `.env`.
- [ ] Generate a fresh `APP_KEY` with `php artisan key:generate` — never reuse
      the key committed during development.
- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`. Debug mode leaks stack
      traces, file paths, and env values to visitors if left on.
- [ ] Point `DB_*` at your production MySQL instance (not the dev container).

## 2. Server / VPS setup (DigitalOcean, Hostinger, etc.)

1. Provision a VPS (2 vCPU / 4GB RAM is a reasonable starting size).
2. Install Docker + Docker Compose, or PHP 8.3, MySQL 8, Nginx, and Composer
   directly if not using the provided `Dockerfile`/`docker-compose.yml`.
3. Point your domain's DNS A record at the server's IP.
4. Clone the repo, copy `.env.example` to `.env`, fill in real values.
5. Build and start:
   ```
   docker compose up -d --build
   docker compose exec app php artisan migrate --force
   docker compose exec app php artisan storage:link
   docker compose exec app php artisan db:seed --force   # optional, seeds an admin account
   ```
6. Confirm `docker compose exec app php artisan config:cache route:cache view:cache`
   runs cleanly — cache config/routes/views in production for performance.

## 3. SSL

- Put the app behind a reverse proxy that terminates TLS: either
  [Caddy](https://caddyserver.com/) (simplest — automatic Let's Encrypt certs)
  or Nginx + Certbot in front of the `web` container.
- Force HTTPS: set `APP_URL=https://yourdomain.com` and add
  `URL::forceScheme('https')` in `AppServiceProvider::boot()` if the proxy
  doesn't already set `X-Forwarded-Proto`.
- Redirect all HTTP traffic to HTTPS at the proxy level.

## 4. Queue worker (notifications)

Notifications are dispatched via the `database` queue driver's sibling —
they write directly to the `notifications` table synchronously today, but if
you later move any notification to `ShouldQueue`, or add queued jobs (e.g.
image processing on upload), you need a running worker:

```
docker compose up -d queue
```

The provided `queue` service runs `php artisan queue:work` with automatic
restarts. Monitor it with `docker compose logs -f queue`. If a worker
crashes, `restart: unless-stopped` brings it back; for zero-downtime
deploys, restart the queue container after every deploy so it picks up new
code (`php artisan queue:restart` also works without a container restart).

## 5. Scheduled tasks

The `scheduler` service runs `php artisan schedule:run` every minute. Add any
recurring cleanup (e.g. purging old closed LinkUp/blood requests) to
`routes/console.php` via the `Schedule` facade.

## 6. Backups

- **Database**: schedule a nightly `mysqldump` to off-server storage
  (S3-compatible bucket, or your host's snapshot feature). Example cron
  entry on the host (outside the containers):
  ```
  0 3 * * * docker compose exec -T db mysqldump -u root -p"$DB_PASSWORD" "$DB_DATABASE" | gzip > /backups/unilink-$(date +\%F).sql.gz
  ```
  Keep at least 7 daily and 4 weekly backups; test a restore periodically.
- **Uploaded files**: back up the `storage` Docker volume (profile photos,
  club covers) the same way — it isn't covered by a database dump.

## 7. Monitoring & logging

- Auth failures are logged via `Log::warning` in `LoginRequest` — ship
  `storage/logs/laravel.log` to a log aggregator (or at minimum, rotate it
  with `logrotate`) so you can spot brute-force attempts.
- Reported content and ban/unban actions are logged the same way for an
  audit trail.
- Consider a lightweight uptime monitor (UptimeRobot, Better Uptime) hitting
  `/up` (Laravel's built-in health check route).

## 8. Before this goes live for real students (legal / compliance)

These are not implemented in code and need a decision from you before launch:

- [ ] **Privacy Policy page** — required before collecting any personal data
      (email, phone, blood group, bio). Add a static page and link it from
      the registration form and footer.
- [ ] **Terms of Service** — especially important given user-generated
      content (posts, clubs) and the blood donation matching feature.
- [ ] **Data retention policy for blood requests** — medical/health-adjacent
      data (blood group, urgency, reason) is sensitive. Decide how long
      closed/fulfilled requests are retained before hard-deletion, and
      implement it (e.g. a scheduled command that permanently deletes
      soft-deleted `blood_requests` older than N days, since they already
      use the `SoftDeletes` trait).
- [ ] **Consent language** — the UI already gates blood-request contact
      reveal behind explicit two-party consent (`BloodResponse::markConsentGiven`),
      but you should still state this plainly in the Privacy Policy.
- [ ] **Right to deletion** — `ProfileController::destroy` already lets users
      delete their account; confirm your policy states what happens to their
      posts/club memberships afterward (currently: cascade-deleted with the
      user, per the `cascadeOnDelete` foreign keys).
- [ ] Decide whether you need university IT/administration sign-off before
      onboarding real student accounts via Google OAuth on their domain.

## 9. Post-launch

- [ ] Set up automated dependency updates (Dependabot is already configured
      for this repo's GitHub Actions).
- [ ] Load-test the feed and clubs pages before a semester-start traffic
      spike; add Redis for cache/session if MySQL-backed sessions become a
      bottleneck.
