# Putting UniLink online (free, for a demo/viva)

This is the quick path to get a real public URL for UniLink — good enough to
show a teacher or put in a viva slide. It is **not** the same as the
production-hardened checklist in
[laravel-app/DEPLOYMENT.md](laravel-app/DEPLOYMENT.md) (that one assumes a
real VPS, a domain, backups, legal pages — skip it for now).

We'll use **[Railway](https://railway.app)** because it can host both the
Laravel app *and* a MySQL database in one place, connects straight to your
GitHub repo, and has a free starting credit — no server admin required.
(Render, Fly.io, or a Hostinger/shared-hosting plan work too, but the steps
below are Railway-specific.)

## Before you start

Locally, in `laravel-app/`, generate a fresh application key — you'll paste
this into Railway in a minute, and it must **not** be the same key that's
committed in your local `.env` (that one is dev-only):

```bash
cd laravel-app
php artisan key:generate --show
```

Copy the `base64:...` value it prints. Keep this tab open.

## 1. Create the project

1. Go to [railway.app](https://railway.app) and sign in with your GitHub
   account (the same one you pushed UniLink to).
2. **New Project → Deploy from GitHub repo** → pick your `UNILINK` repo.
3. Railway will try to build immediately — that's fine, it'll fail once
   (there's no database yet) and we'll fix the settings next.

## 2. Point it at the `laravel-app` folder

The Laravel app isn't at the repo root — it's in `laravel-app/`. Tell
Railway that:

1. Open the new service Railway created → **Settings** tab.
2. **Root Directory** → set to `laravel-app`.
3. **Build Command**:
   ```
   composer install --no-dev --optimize-autoloader && npm install && npm run build
   ```
4. **Start Command**:
   ```
   php artisan migrate --force && php artisan config:cache && php artisan serve --host 0.0.0.0 --port $PORT
   ```
   (`$PORT` is a variable Railway injects automatically — leave it exactly
   like that, don't replace it with a number.)

## 3. Add a database

SQLite (what you use locally) doesn't survive redeploys on most hosting
platforms, so switch to MySQL for the online version:

1. In the same Railway project: **New → Database → Add MySQL**.
2. Click into the new MySQL service → **Variables** tab. You'll see values
   like `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`,
   `MYSQLPASSWORD` — you don't need to copy these by hand, Railway lets you
   *reference* them (next step).

## 4. Set environment variables on the app service

Go back to your **web app service** (not the database) → **Variables** tab
→ add these one by one. For the `DB_*` ones, Railway's variable editor has a
"reference another service's variable" option — use that to point at the
MySQL service instead of typing raw values, so it stays correct if the
database ever restarts.

| Variable | Value |
|---|---|
| `APP_NAME` | `UniLink` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | the `base64:...` value from the step above |
| `APP_URL` | leave blank for now — fill in after step 5 |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | reference → MySQL service's `MYSQLHOST` |
| `DB_PORT` | reference → MySQL service's `MYSQLPORT` |
| `DB_DATABASE` | reference → MySQL service's `MYSQLDATABASE` |
| `DB_USERNAME` | reference → MySQL service's `MYSQLUSER` |
| `DB_PASSWORD` | reference → MySQL service's `MYSQLPASSWORD` |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |

Leave `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` unset unless you've set up
Google OAuth for this domain — normal email/password registration works
without them.

## 5. Get your public URL

1. On the web service → **Settings → Networking → Generate Domain**.
   Railway gives you something like `unilink-production.up.railway.app`.
2. Copy that URL, go back to **Variables**, and set `APP_URL` to
   `https://unilink-production.up.railway.app` (your actual generated
   domain, with `https://`).
3. Redeploy (Railway usually does this automatically when a variable
   changes — if not, hit **Deploy** manually).

## 6. Check it worked

Open the generated URL in a browser. You should see the UniLink landing
page. Register a normal account (or, if you want an admin account, run one
command from Railway's **Shell** tab on the web service:
```bash
php artisan tinker --execute="App\Models\User::where('email','you@example.com')->update(['is_admin'=>true])"
```
after registering normally with that email).

## Notes

- Every `git push` to your GitHub repo triggers a new Railway deploy
  automatically (that's why "does GitHub auto-update the live site" is a
  yes here, even though pushing to GitHub itself is never automatic — see
  [GITHUB_SETUP.md](GITHUB_SETUP.md)).
- Free hosting tiers can sleep or expire trial credit — if the site goes
  quiet after a while, that's why, not a bug in the app.
- If you outgrow this and want a real production deploy with backups, a
  custom domain, and a legal-compliance checklist, switch to
  [laravel-app/DEPLOYMENT.md](laravel-app/DEPLOYMENT.md).
