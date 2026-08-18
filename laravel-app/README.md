# UniLink

UniLink is a campus social platform built for BUBT students to share updates, join clubs, organize study groups ("LinkUp"), request blood donors, and run competitions — all in one place.

## Tech Stack

**Backend**
- PHP 8.3+ / Laravel 13
- SQLite (default, via `database/database.sqlite`) — swappable for MySQL/Postgres through `.env`
- Laravel Breeze (session-based auth scaffolding: login, register, password reset, email verification)
- Laravel Socialite (Google OAuth login)
- Laravel's built-in queue (`jobs` table), cache, and notifications system (database-backed notifications)
- Policies + Form Requests for authorization/validation (no separate API layer — classic server-rendered MVC)

**Frontend**
- Blade templates (server-rendered views, no SPA framework)
- Alpine.js for lightweight interactivity
- Tailwind CSS (+ `@tailwindcss/forms`) for styling — Neo-Brutalism design system (Space Grotesk + Inter, thick black borders, hard offset shadows, flat brass/blue/pink accent colors)
- Vite for asset bundling (`laravel-vite-plugin`)

**Tooling**
- Pest/PHPUnit for tests
- Laravel Pint for code style
- Laravel Pail for log tailing
- Docker (Dockerfile + docker-compose.yml) for containerized deployment

## Project Structure

```
laravel-app/
├── app/
│   ├── Console/Commands/       # Artisan commands (e.g. MigrateLegacyData)
│   ├── Http/
│   │   ├── Controllers/        # FeedController, ClubController, CompetitionController,
│   │   │                       # LinkupController, BloodController, NotificationController,
│   │   │                       # ReportController, ProfileController, AdminController,
│   │   │                       # Auth/ (Breeze) + Auth/GoogleController (Socialite)
│   │   ├── Middleware/         # EnsureUserIsAdmin, EnsureAccountIsActive
│   │   └── Requests/           # Form request validation per feature (Store*, Respond*, Join*...)
│   ├── Models/                 # User, Post, PostComment, PostLike, Club, ClubMember, ClubAdmin,
│   │                           # ClubEvent, Competition, CompetitionRequest, LinkupRequest,
│   │                           # LinkupResponse, BloodRequest, BloodResponse, Report, Interest
│   ├── Notifications/          # Database notifications (club joins, blood/linkup responses, etc.)
│   ├── Policies/                # Authorization rules per model (Post, Club, Competition, Blood...)
│   ├── Providers/               # AppServiceProvider
│   ├── Rules/                    # UniversityEmail (custom validation rule)
│   └── View/Components/         # AppLayout, GuestLayout (Blade layout components)
├── routes/
│   ├── web.php                  # All app routes (feed, clubs, competitions, linkup, blood, admin)
│   ├── auth.php                 # Breeze auth routes
│   └── console.php
├── resources/
│   ├── views/                   # Blade templates, grouped by feature (feed/, clubs/, blood/,
│   │                             # competitions/, linkup/, admin/, auth/, profile/, components/)
│   ├── css/app.css              # Tailwind entry
│   └── js/app.js                # Alpine entry
├── database/
│   ├── migrations/               # Schema for users, clubs, posts, competitions, linkup, blood, etc.
│   ├── factories/, seeders/
│   └── database.sqlite           # Default local database
├── docker/, Dockerfile, docker-compose.yml   # Container deployment
└── artisan                        # Laravel CLI entrypoint
```

## Core Features (by module)

- **Feed** — campus-wide posts, likes, comments (`FeedController`, `Post`/`PostComment`/`PostLike`)
- **Clubs** — create/join clubs, membership approval workflow, club posts and events (`ClubController`, `Club`/`ClubMember`/`ClubAdmin`/`ClubEvent`)
- **Competitions** — create and join competitions (`CompetitionController`, `Competition`/`CompetitionRequest`)
- **LinkUp** — study-group/meetup requests with responses (`LinkupController`, `LinkupRequest`/`LinkupResponse`)
- **Blood donation** — post blood requests, respond, and reveal contact info on consent (`BloodController`, `BloodRequest`/`BloodResponse`)
- **Notifications** — in-app database notifications with read/unread state (`NotificationController`)
- **Reports** — user-generated content reports, resolved by admins (`ReportController`)
- **Admin** — dashboard, ban/unban users, resolve/dismiss reports (`AdminController`, `admin` middleware)
- **Profile & Auth** — Breeze-based auth plus Google OAuth (`GoogleController`), university-email-only registration (`UniversityEmail` rule)

## Where Each Language Is Used

UniLink is a classic server-rendered Laravel app — there's no separate JS frontend build; PHP does almost everything, CSS/JS are thin.

**PHP (~108 files)** — all application logic, lives entirely under `laravel-app/`:
- `app/Http/Controllers/**/*.php` — request handling for every feature (Feed, Club, Competition, Linkup, Blood, Notification, Report, Profile, Admin, Auth)
- `app/Models/**/*.php` — Eloquent models (`User`, `Post`, `Club`, `Competition`, `LinkupRequest`, `BloodRequest`, etc.)
- `app/Policies/**/*.php` — authorization logic
- `app/Http/Requests/**/*.php` — form validation
- `app/Notifications/**/*.php`, `app/Rules/UniversityEmail.php`, `app/Console/Commands/MigrateLegacyData.php`
- `routes/web.php`, `routes/auth.php`, `routes/console.php` — route definitions
- `database/migrations/**/*.php`, `database/factories/*.php`, `database/seeders/*.php` — schema and seed data
- `config/*.php` — framework/app configuration
- `resources/views/**/*.blade.php` (44 files) — **Blade templates**: PHP templating mixed with HTML, grouped by feature under `resources/views/{feed,clubs,blood,competitions,linkup,admin,auth,profile,components,layouts}/`. This is where nearly all UI markup actually lives.

**CSS (1 file)**:
- `resources/css/app.css` — the single Tailwind entry point (`@tailwind base/components/utilities` + a handful of custom `@layer components` classes like `.btn`, `.card`, `.pill`). Compiled by Vite into `public/build/assets/`. Almost all actual styling is done inline as Tailwind utility classes directly inside the `.blade.php` files, not in this file.

**JavaScript (1 file)**:
- `resources/js/app.js` — the single entry point; just imports and starts Alpine.js (`window.Alpine = Alpine; Alpine.start();`). No other custom JS files exist. Interactivity (dropdowns, modals, toggles) is written declaratively with `x-data`/`x-show`/`x-on` Alpine directives inline inside the Blade views themselves, e.g. `resources/views/components/dropdown.blade.php`, `layouts/navigation.blade.php`.

## Getting Started

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate

npm run build      # or `npm run dev` for hot-reload during development
php artisan serve  # runs at http://127.0.0.1:8000
```

Or run everything (server, queue listener, log tailer, Vite) at once:

```bash
composer run dev
```

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
