# UniLink – University Connection Platform

A Laravel web app for university students: a campus news feed, clubs with membership approval, study/hangout meetup requests, a blood donor board, competitions, and direct messaging.

New here? See [GITHUB_SETUP.md](GITHUB_SETUP.md) for how this repo got onto GitHub and how to push your own changes.

---

## 🚀 Running the app

The app is configured to use **SQLite** locally, so no MySQL/XAMPP setup is needed.

### If you already have `vendor/`, `node_modules/`, and `.env` (this working copy)

1. Open a terminal in `laravel-app/`:
   ```
   cd laravel-app
   ```
2. Make sure the `pdo_sqlite` PHP extension is enabled (uncomment `extension=pdo_sqlite` in your `php.ini` if it's commented out, then restart your terminal).
3. Start the server:
   ```
   php artisan serve --port=8000
   ```
4. Open http://127.0.0.1:8000 in your browser.
5. (Optional, for the frontend assets) In a separate terminal:
   ```
   npm run dev
   ```

The database (`database/database.sqlite`) is already migrated and seeded with demo data. If you need to reset/reseed it:
```
php artisan migrate:fresh --seed
```

### Fresh clone (from GitHub)

`vendor/`, `node_modules/`, `.env`, and the sqlite database are all gitignored, so a fresh `git clone` needs a one-time setup:

```
cd laravel-app
composer install
npm install
copy .env.example .env      # macOS/Linux: cp .env.example .env
php artisan key:generate
type nul > database\database.sqlite   # macOS/Linux: touch database/database.sqlite
php artisan migrate --seed
php artisan serve --port=8000
```

Requires PHP 8.2+ (with the `pdo_sqlite` extension enabled), Composer, and Node.js. Then open http://127.0.0.1:8000. Run `npm run dev` in a separate terminal if you want live-reloading frontend assets, or `npm run build` for a production build.

### 🔑 Demo login

| Email                  | Password | Role  |
|------------------------|----------|-------|
| admin@bubt.edu.bd      | password | Admin |

(Other seeded users use auto-generated `student####@bubt.edu.bd` emails, all with password `password`.)

To use MySQL instead of SQLite, edit `laravel-app/.env` and switch the commented-out `DB_CONNECTION=mysql` block back on.

---

## 📱 What you can do

- **Feed**: campus news, posts, likes, comments
- **Clubs**: join requests, admin/manager roles, events, announcements
- **LinkUp**: post/respond to study or hangout requests, with owner approval before messaging unlocks
- **Blood donation board**: request/offer blood, with mutual-consent contact reveal
- **Competitions**: apply to compete, organizer approval, a group chat once 2+ people are approved
- **Messages**: direct messaging between any two users
- **Admin**: ban/unban users, assign club admins, moderate flagged content

---

## 🌐 Putting it online

Want a real public URL (for a demo, a viva slide, or to show someone
remotely)? See [DEPLOY_ONLINE.md](DEPLOY_ONLINE.md) for the quick free path
(Railway). For a production-grade deploy with backups, a custom domain, and
a legal-compliance checklist, see
[laravel-app/DEPLOYMENT.md](laravel-app/DEPLOYMENT.md) instead.

Pushing new code to GitHub does **not** update a live deploy by itself
unless the host is connected to auto-deploy from the repo (Railway is, once
set up per the guide above) — see [GITHUB_SETUP.md](GITHUB_SETUP.md) for how
GitHub updates work.

## 📝 More docs

- [HOW_I_BUILT_THIS.md](HOW_I_BUILT_THIS.md) — architecture walkthrough (routes → controllers → models → views)
- [HOW_IT_WORKS_BANGLISH.md](HOW_IT_WORKS_BANGLISH.md) — same walkthrough, in Banglish, assuming zero PHP knowledge
- [VIVA_PREP.md](VIVA_PREP.md) / [VIVA_TEAM_DIVISION.md](VIVA_TEAM_DIVISION.md) — defending this project to faculty
- [GITHUB_SETUP.md](GITHUB_SETUP.md) — how this repo got onto GitHub and how to push updates
- [DEPLOY_ONLINE.md](DEPLOY_ONLINE.md) — quick free hosting for a demo
- [laravel-app/DEPLOYMENT.md](laravel-app/DEPLOYMENT.md) — deploying the app for real (Docker included)
