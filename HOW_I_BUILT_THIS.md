# How UniLink Was Built (In Plain English)

This is a no-jargon walkthrough of how this app works and how it came together — written so you can actually learn from it, not just look at it.

## 1. What this app actually is

UniLink is a website. You type a web address, your browser sends a request, a server somewhere runs some code, and that code sends back a page. That's it — that's the whole game. Every feature (posting to the feed, joining a club, requesting blood, replying to someone privately) is just a variation of: **something asks for a page → code decides what to do → code fetches/saves data → code sends back a page.**

The "code" here is written in **PHP**, using a toolkit called **Laravel**. Laravel doesn't do anything magical — it just saves you from writing the same boring plumbing (reading web addresses, talking to the database, checking who's logged in) over and over. Think of it like a kitchen that already has pots, a stove, and a fridge, so you can focus on cooking instead of building the kitchen from scratch.

## 2. The five folders that matter

Open `laravel-app/` and ignore almost everything except these:

| Folder | What it's for | Real-world analogy |
|---|---|---|
| `routes/web.php` | A list of web addresses and what should handle each one | A receptionist's directory: "if someone asks for X, send them to person Y" |
| `app/Http/Controllers/` | The code that decides what happens for each address | The staff member who actually does the work |
| `app/Models/` | One file per "thing" your app stores (a User, a Club, a BloodRequest...) | An index card describing one kind of record and how it connects to others |
| `resources/views/` | The HTML templates that get shown to the user | The printed page handed to a visitor |
| `database/migrations/` | Step-by-step instructions for building the database tables | Blueprints for building filing cabinets before you can file anything |

Everything else (`config/`, `bootstrap/`, `vendor/`) is Laravel's own internal plumbing — you basically never touch it.

## 3. Follow one click all the way through: "Join a Club"

This is the best way to actually understand the pattern. Here's every step that happens when someone clicks **"Request to Join"** on a private club:

1. **The browser sends a request.** The click submits a form to `POST /clubs/7/join` (club ID 7, say).
2. **`routes/web.php` looks it up.** It finds the line:
   ```php
   Route::post('/clubs/{club}/join', [ClubController::class, 'join'])->name('clubs.join');
   ```
   This says: "when this address gets a POST request, run the `join` function inside `ClubController`."
3. **Laravel automatically loads the Club.** Because the route has `{club}`, Laravel fetches club #7 from the database for you — you never write the "look it up" SQL yourself for simple cases like this.
4. **The controller (`app/Http/Controllers/ClubController.php`) runs `join()`.** It checks: does this person already have a pending request? Is the club public (join instantly) or private (needs approval)? It then creates a new row in the `club_members` database table with `status = 'pending'` and whatever message the user typed.
5. **It notifies the club's admins.** A `Notification` class (`app/Notifications/NewClubJoinRequest.php`) gets fired off to every admin, so they see a bell icon light up.
6. **The controller redirects back** to the club's page, which triggers a fresh page load.
7. **That new page load hits `show()` in the same controller**, which fetches the club, its members, its pending requests, etc., and hands all of that data to a **view** — `resources/views/clubs/show.blade.php`.
8. **The view is just HTML with some PHP sprinkled in** (this mix is called "Blade," Laravel's templating language). A line like `{{ $club->name }}` just prints the club's name; `@foreach ($members as $member)` loops over a list and prints one block of HTML per member.
9. **That finished HTML goes back to the browser**, and that's the page you see.

Every single feature in this app — posting to the feed, responding to a blood request, applying to a competition, the new private-reply threads — follows this exact same shape: **route → controller → (talks to models/database) → view.** Once this one example clicks, you can read any other controller in this app and follow the same logic.

## 4. Models: how "things" are described and connected

A model is a plain PHP class that represents one row in one database table. For example, `app/Models/Club.php` says a Club "has many" memberships, "belongs to many" members (through an approval step), and "has many" admins. Those relationship methods (`members()`, `admins()`, `posts()`) are what let a controller write `$club->members()` and get back exactly the right list, without writing raw SQL.

Migrations are the *history* of how the database tables got built. Each file in `database/migrations/` is a small, timestamped step — "create the clubs table," "add a status column to competitions," etc. They run in order, once, and together they define the current shape of every table. If you want to know exactly what columns a table has, the migration file for it is the ground truth.

## 5. How the look and feel is controlled

Three files control almost the entire visual design:

- **`tailwind.config.js`** — defines the actual colors (e.g. the violet/coral/teal palette) and fonts as short names like `brass-500` or `font-display`. Change a hex code here and it updates everywhere that name is used.
- **`resources/css/app.css`** — defines reusable style "stencils" like `.btn-primary`, `.card`, `.pill` — a bundle of Tailwind utility classes given one short name, so a button always looks the same everywhere instead of being restyled by hand on every page.
- **The `.blade.php` view files** — use those stencils (`class="btn-primary"`) plus one-off Tailwind utility classes (`class="mt-4 flex gap-2"`) directly in the HTML.

This is why a full redesign of this app was possible without touching any backend logic at all — the *data* and the *look* are completely separate layers.

## 6. How a brand-new feature actually gets added (using the private-reply threads as the example)

This app recently got a "private reply" feature — the two people involved in a LinkUp response, a blood-donation response, or a competition application can send each other messages that nobody else can see. Here's the exact recipe that was followed, because it's the same recipe for *any* new feature:

1. **Migration** — a new table, `private_messages`, to store each message (who sent it, what it says, which response it belongs to).
2. **Model** — `PrivateMessage.php`, describing that a message "belongs to" whoever sent it.
3. **A rule for who's allowed to see/send messages** — added directly on the existing response models (`isVisibleTo($user)` — true only for the two people involved).
4. **Validation** — a small `FormRequest` class that rejects an empty or too-long message before it ever reaches the database.
5. **Controller action** — a `reply()` method that checks the visibility rule, saves the message, and redirects back.
6. **Route** — one new line in `routes/web.php` pointing a URL at that new controller method.
7. **View** — a small reusable Blade component for the message thread UI, dropped into the three existing pages where it's needed.
8. **Tests** — automated checks that prove the two allowed people can message each other, and a random third person gets blocked.

Notice the shape is identical to the "Join a Club" walkthrough above, just with one extra ingredient (an authorization rule for *who's allowed to participate*). Once you're comfortable with steps 1–7, you can add almost anything to this app.

## 7. Tests: why they matter here

`php artisan test` runs every file under `tests/Feature/`. Each test spins up a fake, temporary database, pretends to be a logged-in user, performs an action (like joining a competition), and checks that the result is exactly what's expected — then throws the fake database away. This is what caught real bugs while this app was being built (like a competition capacity limit that wasn't actually being enforced) *before* they'd have been discovered by an actual user hitting them. Running this command after any change is the single best way to know you didn't break something else.

## 8. A short glossary

- **Route** — a URL plus which code should run for it.
- **Controller** — a class holding one method per action (show a page, save a form, delete something).
- **Model** — a class representing one database table and its relationships to other tables.
- **Migration** — a versioned, one-way instruction for changing the database's structure.
- **View / Blade template** — an HTML file with small bits of PHP for loops, conditionals, and printing data.
- **Middleware** — code that runs *before* a controller, e.g. "only allow this if the user is logged in" or "only allow 20 of these per minute."
- **Policy** — a class that answers yes/no questions like "is this user allowed to delete this club?"
- **Seeder** — a script that fills the database with realistic fake data so you have something to click around and test with (this is where the demo login accounts come from).
- **Alpine.js** — a tiny bit of JavaScript used only for small interactive touches (dropdown menus, toggling a hidden box) — not a full app framework.
- **Tailwind CSS** — a library of small, single-purpose style classes (`text-sm`, `rounded-xl`) combined directly in the HTML instead of writing separate CSS files per page.

## 9. Where to go next if you want to keep learning

- Open `app/Http/Controllers/FeedController.php` — it's one of the smaller controllers and a good second example after the club walkthrough above.
- Run `php artisan route:list` in a terminal (inside `laravel-app/`) to see every single URL this app responds to, in one table.
- Run `php artisan tinker` to get an interactive PHP prompt wired directly into this app — you can type `App\Models\Club::first()` and see real data come back, which is a great way to understand models without touching any web pages.
- Read one migration file top to bottom, then read the model for that same table — you'll see every column in the migration reflected in how the model is used.
