# Viva Prep — UniLink

This is prep material for defending this project to faculty. The goal isn't to memorize this file word-for-word — it's to understand *why* each answer is true, so you can handle a follow-up question or a "what if" twist. Read [HOW_I_BUILT_THIS.md](HOW_I_BUILT_THIS.md) first if you haven't; this file assumes you already get the route → controller → model → view flow.

A fair warning worth being upfront with yourself about: an AI assistant helped write a lot of this code. That's fine — plenty of real engineering work involves tools, docs, and pairing with someone more experienced. But in a viva, "I don't know, an AI wrote that part" is a bad answer. **"Here's what that code does and why it's built that way" is a good answer**, even if you didn't type every line yourself. Everything below is written so you can actually say the second thing.

---

## 1. The 60-second pitch

> "UniLink is a web platform for university students — BUBT students specifically — to stay connected: a campus news feed, clubs with membership approval, study/hangout meetup requests, a blood donor board with a privacy-preserving contact system, and competitions. It's built with Laravel, a PHP framework, using the standard MVC pattern: routes decide what URL maps to what code, controllers hold that code, models represent database tables, and Blade templates render the HTML."

If asked "why did you build this," the honest answer is: to solve a real coordination problem on campus (clubs, blood donors, study partners are scattered across group chats and word-of-mouth) and to practice building a full web application with authentication, authorization, and a real database.

## 2. Why these technology choices

Faculty often probe *why*, not just *what*. Have a real reason for each:

| Choice | Why |
|---|---|
| **Laravel (PHP)** | Widely taught/used, batteries-included (auth, validation, ORM, migrations all built in), huge documentation, lets you focus on the actual feature logic instead of writing boilerplate. |
| **SQLite for development** | Zero setup — no separate database server to install/configure, the whole database is one file. Laravel makes switching to MySQL/Postgres later a config change, not a rewrite (see `config/database.php` — the connection is abstracted). |
| **Blade + Alpine.js (not React/Vue)** | This app is mostly server-rendered pages with small interactive touches (dropdowns, a toggle-able message box) — a full JavaScript framework would be more machinery than the interactivity actually needs. Alpine gives just enough JS behavior inline in the HTML. |
| **Tailwind CSS** | Utility classes let you style directly in the markup without maintaining a parallel set of custom CSS files, and it made a full visual redesign fast because colors/spacing are controlled from one config file. |
| **Laravel Breeze** | A minimal, unopinionated auth starter kit — gives login/register/password-reset/email-verification without hiding how they work (unlike a heavier package), which matters when you need to actually explain the auth flow. |

## 3. Explain the architecture (MVC) — in your own words, using a real example

Don't recite "Model View Controller." Walk through one concrete flow instead — pick **joining a private club**, since it touches almost everything:

1. A form POSTs to `/clubs/{id}/join`.
2. `routes/web.php` maps that URL + HTTP verb to `ClubController::join`.
3. Laravel automatically fetches the right `Club` model from the database (this is called **route model binding**).
4. The controller checks business rules (already requested? public or private club?), creates a `ClubMember` row with `status = pending`, and fires a notification to the club's admins.
5. The user is redirected back to the club page, which re-runs `ClubController::show`, fetching data and handing it to `resources/views/clubs/show.blade.php` to render.

If you can explain this one flow fluently and then say "every other feature — posting to the feed, responding to a blood request, replying privately — follows this same shape," that demonstrates real understanding of the architecture, not memorization.

## 4. Database design — the relationships that matter

Be ready to describe these relationship *types*, because "what kind of relationship is X" is a classic question:

- **One-to-many**: a `User` has many `Post`s; a `Club` has many `ClubEvent`s.
- **Many-to-many (through a pivot table with extra state)**: a `User` and a `Club` are connected through `club_members`, but that pivot table isn't just a plain join table — it carries a `status` (`pending`/`approved`/`rejected`) and a `request_message`. This is why the code uses `hasMany(ClubMember)` for the raw pivot *and* a filtered `belongsToMany` (`members()`) that only returns *approved* members — two different relationships serving two different purposes on the same underlying table.
- **Polymorphic relationship**: `Report` can point at a `Post`, a `Club`, or a `User` — one `reports` table, three possible parent types, distinguished by a `reportable_type` column. The newer `PrivateMessage` table uses the same technique (`repliable_type`/`repliable_id`) so one messages table serves LinkUp responses, blood-donation responses, *and* competition applications, instead of three near-identical tables.
- **Self-referential-ish role system**: `club_admins` links a `User` to a `Club` with a `role` column (`owner`/`admin`/`moderator`) — this is how "club admin" and "club manager" permissions work without a separate roles-and-permissions library.

If asked "why not just add an `is_admin` boolean column on `club_members`?" — the honest answer: a boolean can't represent *three* levels (owner vs. admin vs. manager vs. plain member), and a separate table means a user's admin status can be added/removed without touching their membership row at all.

## 5. Security — what's actually implemented (and be honest about what isn't)

This is one of the most commonly probed areas. Concrete, real answers:

- **Password hashing**: Laravel hashes passwords with bcrypt automatically (`'password' => 'hashed'` cast on the `User` model) — plaintext passwords are never stored.
- **CSRF protection**: every form includes `@csrf`, which embeds a token Laravel checks on submission, preventing a malicious site from submitting forms on a logged-in user's behalf.
- **Mass-assignment protection**: models declare exactly which fields can be filled from user input (`$fillable`); sensitive fields like `is_admin` and `is_active` are deliberately excluded, so a user can't sneak `is_admin=1` into a profile-update form and grant themselves admin.
- **Authorization via Policies**: e.g. `ClubPolicy::manage()` decides who can approve members or post announcements; `ClubPolicy::manageRoles()` restricts changing member roles to the club owner only. Controllers call `$this->authorize(...)` before acting, so authorization logic lives in one place per model instead of being copy-pasted checks scattered through controllers.
- **Rate limiting**: a shared `throttle:content-writes` limiter (20/minute per user) is applied to every action that writes data — posting, liking, joining, responding — to blunt spam/abuse.
- **Domain-restricted registration**: a custom validation rule (`UniversityEmail`) only allows `@bubt.edu.bd` or `@gmail.com` addresses to register, enforced identically for both normal registration and Google OAuth sign-in.
- **Privacy-by-design contact reveal**: on the blood donation board, a donor's and requester's contact details are only revealed once **both** sides explicitly consent (`BloodResponse::markConsentGiven`) — neither side can see the other's contact info unilaterally.

Be ready to admit limits honestly if pushed: this app doesn't have two-factor authentication, doesn't encrypt data at rest beyond what SQLite/the OS provides, and — a good one to volunteer if asked about weaknesses — **doesn't currently lock against race conditions** on competition capacity (two people clicking "join" at the exact same microsecond on the last open seat could theoretically both get in, since the count-then-insert isn't wrapped in a database transaction/lock). Saying "here's a real limitation and here's how I'd fix it (wrap the check-and-create in `DB::transaction()` with a locking read)" is a strong answer — it shows you understand the problem, not just that you avoided admitting one.

## 6. Testing — why it exists and what it actually proved

`php artisan test` runs the automated test suite. Be ready to explain what a *feature test* actually does: it spins up a temporary, throwaway database, logs in as a fake user, performs a real HTTP request (like a click would), and checks the response and database state — then discards everything.

Have one concrete story ready: while building the competition capacity feature, a test proved that **joining a competition wasn't actually being blocked at its maximum participant count**, even though the field existed and was shown in the UI — the enforcement code simply wasn't there yet. That's a real example of a test catching a real gap between what the interface *implied* and what the code *did*. A related one: after adding a `status` column via a migration, a smoke test caught that the migration had never actually been *run* against the working database — so the column didn't exist yet and every join attempt was silently failing. That's a good story about the difference between writing code and correctly deploying it.

## 7. Likely viva questions, with real answers

**"Walk me through what happens when a user logs in."**
Laravel Breeze's `LoginRequest` validates the email/password, calls `Auth::attempt()` which checks the hashed password, and on success regenerates the session ID (to prevent session fixation) and redirects to `/feed`. A custom `EnsureAccountIsActive` middleware runs on every subsequent request and logs a banned user out automatically.

**"What's the difference between a Policy and Middleware here?"**
Middleware runs *before* a request reaches any specific data — it answers broad questions like "is this user logged in at all" or "is this user an admin." A Policy answers a question about one specific record — "can *this* user delete *this* club" — because that answer depends on data (is this user the owner of *this particular* club?) that middleware doesn't have access to.

**"How would you add a new feature to this app?"**
Describe the recipe from `HOW_I_BUILT_THIS.md` section 6: migration (if new data needs storing) → model relationship/rule → validation → controller action → route → view. Use the private-messaging feature as your example since it's the most recent and you can narrate it end-to-end.

**"What was the hardest part / a bug you had to fix?"**
Use the club-owner-leave bug: a club owner could click "Leave Club," which deleted their membership row but left their `owner` admin role intact — so they'd vanish from the member list while still secretly holding admin powers. The fix was a guard clause blocking owners from using that action at all. This is a good answer because it's a genuine *logic* bug (not a typo), and you can explain the inconsistent-state problem clearly.

**"Why is the blood donation contact info hidden by default?"**
Privacy: broadcasting a phone number to every donor who responds, unconditionally, would be a real-world privacy risk. Requiring mutual, explicit consent before revealing contact details means both people have actively agreed before any personal information changes hands.

**"Could two people end up as the same club's owner, or duplicate join requests happen?"**
No — the `club_members` table has a database-level unique constraint on `(user_id, club_id)`, so the database itself rejects a second row for the same person/club pair even if the application code somehow tried to create one. This is worth mentioning because it shows defense happening at more than one layer (application logic *and* the database schema itself).

**"What would you do differently if you rebuilt this from scratch?"**
Good honest answers: add database-level locking/transactions around capacity-limited actions (competitions, and generally any "first N people" feature); add automated tests from day one instead of retrofitting them; consider a proper roles-and-permissions package once the club role system needed a third tier (manager), since hand-rolling it works but doesn't scale to many more roles.

**"How is this deployed / how would someone else run it?"**
Locally: `composer install`, `npm install`, copy `.env.example` to `.env`, `php artisan migrate --seed`, `php artisan serve`. For production: there's a `Dockerfile` and `docker-compose.yml` already in the repo (see `laravel-app/DEPLOYMENT.md`), which package the app with its dependencies so it runs the same way on any server.

## 8. If they ask you to "just show me the code" live

Have `php artisan serve` running and know these three files cold enough to open and narrate without hunting:
- `routes/web.php` — the map of every URL.
- One controller you understand well, e.g. `app/Http/Controllers/ClubController.php`.
- The matching view, `resources/views/clubs/show.blade.php`.

Also know `php artisan route:list` (prints every route in the app — useful if asked "show me all the ways someone can modify a club") and `php artisan tinker` (an interactive PHP prompt already wired to the app — good for answering "show me a query" live instead of guessing at syntax on a whiteboard).
