# UniLink – University Connection Platform

A Laravel web app for university students: a campus news feed, clubs with membership approval, study/hangout meetup requests, a blood donor board, competitions, and direct messaging.

New here? See [GITHUB_SETUP.md](GITHUB_SETUP.md) for how this repo got onto GitHub and how to push your own changes.

---

## 🚀 Running the app

The app already has its dependencies installed (`vendor/`, `node_modules/`) and is configured to use **SQLite** locally, so no MySQL/XAMPP setup is needed.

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

## 📝 More docs

- [HOW_I_BUILT_THIS.md](HOW_I_BUILT_THIS.md) — architecture walkthrough (routes → controllers → models → views)
- [VIVA_PREP.md](VIVA_PREP.md) / [VIVA_TEAM_DIVISION.md](VIVA_TEAM_DIVISION.md) — defending this project to faculty
- [laravel-app/DEPLOYMENT.md](laravel-app/DEPLOYMENT.md) — deploying the app for real (Docker included)
