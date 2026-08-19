# UniLink — Project Overview

A Laravel web app for a university campus community: news feed, clubs,
study/hangout meetups, a blood donor board, competitions, direct messaging,
and admin moderation.

For setup/run instructions, see [README.md](README.md). This file is a map
of what exists and how it fits together — for a line-by-line code
walkthrough, see [HOW_I_BUILT_THIS.md](HOW_I_BUILT_THIS.md).

## Stack

- **Backend**: Laravel 13, PHP 8.3
- **Frontend**: Blade templates + Alpine.js, Tailwind CSS (compiled via Vite)
- **Database**: SQLite locally, MySQL in production (see [DEPLOY_ONLINE.md](DEPLOY_ONLINE.md))
- **Auth**: Laravel Breeze-style email/password, optional Google OAuth

## Where things live

```
laravel-app/
  app/Http/Controllers/   one controller per feature area
  app/Models/              Eloquent models
  routes/web.php           all authenticated routes, grouped by feature
  resources/views/         Blade templates
  database/migrations/     schema
  database/seeders/        demo data
```

## Features and their code

| Feature | Controller | Key models | Route prefix |
|---|---|---|---|
| Campus feed | `FeedController` | `Post`, `PostComment`, `PostLike` | `/feed` |
| Clubs | `ClubController` | `Club`, `ClubMember`, `ClubAdmin`, `ClubEvent` | `/clubs` |
| Competitions | `CompetitionController` | `Competition`, `CompetitionRequest` | `/competitions` |
| LinkUp (study/hangout requests) | `LinkupController` | `LinkupRequest`, `LinkupResponse` | `/linkup` |
| Blood donation board | `BloodController` | `BloodRequest`, `BloodResponse` | `/blood` |
| Direct messaging | `MessageController` | `Conversation`, `DirectMessage`, `PrivateMessage` | `/messages` |
| Notifications | `NotificationController` | (Laravel's built-in notifications table) | `/notifications` |
| Reports / moderation | `ReportController`, `AdminController` | `Report` | `/reports`, `/admin` |
| Profile | `ProfileController` | `User`, `Interest` | `/profile` |

Every feature route sits behind `auth` + `verified` middleware; the `/admin`
group additionally requires the `admin` middleware. Write actions (posting,
joining, responding, etc.) are throttled via the `content-writes` rate
limiter.

## How approval flows work (the recurring pattern)

Several features share the same shape: one user posts a request, others
respond, and the original poster approves/rejects before anything unlocks
(e.g. messaging). This shows up in:

- **Clubs** — join requests need admin approval before membership is active.
- **LinkUp** — a response needs the requester's approval before messaging unlocks.
- **Blood donations** — a response needs mutual consent before contact info is revealed.
- **Competitions** — join requests need organizer approval; a group chat opens once 2+ people are approved.

## Roles

- **Regular user** — everything except admin tools.
- **Club admin** — assigned per-club via `ClubAdmin`, can manage that club's members/events/posts.
- **Site admin** — `is_admin` flag on `User`; can ban/unban users, assign club admins, resolve/dismiss reports.

## Demo data

`php artisan migrate:fresh --seed` rebuilds the database with seeded demo
users, posts, clubs, etc. Demo admin login: `admin@bubt.edu.bd` / `password`
(other seeded users: `student####@bubt.edu.bd` / `password`).

## More docs

- [README.md](README.md) — how to run it
- [HOW_I_BUILT_THIS.md](HOW_I_BUILT_THIS.md) — architecture walkthrough (routes → controllers → models → views)
- [HOW_IT_WORKS_BANGLISH.md](HOW_IT_WORKS_BANGLISH.md) — same walkthrough, in Banglish
- [VIVA_PREP.md](VIVA_PREP.md) / [VIVA_TEAM_DIVISION.md](VIVA_TEAM_DIVISION.md) — defending this project to faculty
- [DEPLOY_ONLINE.md](DEPLOY_ONLINE.md) — quick free hosting for a demo
- [laravel-app/DEPLOYMENT.md](laravel-app/DEPLOYMENT.md) — production deploy (Docker included)
