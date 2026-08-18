# Viva Team Division — UniLink (5 People)

This splits UniLink into 5 presentable "ownership" areas so each person can speak
confidently about a coherent slice of the app, instead of everyone vaguely knowing
everything. Read [VIVA_PREP.md](VIVA_PREP.md) first — that has the *why* behind
the architecture; this file is the *who talks about what*.

The split follows the app's actual module boundaries (controllers/models/policies),
not an arbitrary line, so each person's code is genuinely self-contained enough to
defend independently. If a question crosses boundaries (e.g. "how does
notification delivery work across features"), whoever owns the *feature that
triggers* the notification should take it, with Person 5 as backup since they own
the notification system itself.

---

## Person 1 — Auth, Accounts & Admin

**Feature area:** registration, login, profile, account moderation, platform admin.

- **Controllers:** `Auth/*` (Breeze), `ProfileController.php`, `AdminController.php`
- **Models:** `User.php`
- **Migrations:** `create_users_table`, `add_profile_fields_to_users_table`
- **Views:** `auth/*`, `profile/*`, `admin/dashboard.blade.php`
- **Key things to know cold:**
  - Custom `UniversityEmail` validation rule (restricts registration to `@bubt.edu.bd` / `@gmail.com`), applied to both normal register and Google OAuth.
  - Password hashing via bcrypt (`'password' => 'hashed'` cast).
  - `EnsureAccountIsActive` middleware — logs out banned users automatically on their next request.
  - Mass-assignment protection: `is_admin` / `is_active` are deliberately excluded from `$fillable`.
  - Admin dashboard: what an admin can see/do (ban users, view reports) and why that's gated separately from ordinary Policies (platform-wide power vs. per-record power).
- **Good "why" answers:** why domain-restricted registration; why Breeze over a heavier auth package (see VIVA_PREP.md §2).

## Person 2 — Feed, Posts & Reports

**Feature area:** the campus news feed — posting, liking, commenting, and the abuse-reporting system.

- **Controllers:** `FeedController.php`, `ReportController.php`
- **Models:** `Post.php`, `PostLike.php`, `PostComment.php`, `Report.php`
- **Policies:** `PostPolicy.php`, `PostCommentPolicy.php`
- **Migrations:** `create_posts_table`, `create_post_likes_table`, `create_post_comments_table`, `create_reports_table`
- **Views:** `feed/home.blade.php`, `feed/show.blade.php`
- **Key things to know cold:**
  - The **polymorphic** `reports` table: one table, `reportable_type` + `reportable_id` let a report point at a `Post`, a `Club`, or a `User`.
  - Why comments/likes are separate tables rather than columns on `Post` (many-to-many-ish, need per-user like state and threaded comment ownership).
  - `throttle:content-writes` rate limiter (20/min) applied to posting/liking/commenting.
  - Policy vs. controller check: e.g. only the post author (or an admin) can delete a post — that's `PostPolicy`, checked via `$this->authorize()`.
- **Good "why" answers:** why reports are polymorphic instead of three separate tables; how spam is blunted without full moderation queues.

## Person 3 — Clubs (Membership, Roles & Events)

**Feature area:** clubs, join requests, the owner/admin/manager role system, club events.

- **Controllers:** `ClubController.php`
- **Models:** `Club.php`, `ClubMember.php`, `ClubAdmin.php`, `ClubEvent.php`
- **Policies:** `ClubPolicy.php`
- **Migrations:** `create_clubs_table`, `create_club_members_table`, `create_club_admins_table`, `create_club_events_table`
- **Views:** `clubs/index.blade.php`, `clubs/show.blade.php`, `clubs/create.blade.php`
- **Key things to know cold:**
  - `club_members` is a many-to-many pivot **with extra state** (`status`: pending/approved/rejected, plus `request_message`) — not a plain join table. This is why the model exposes both a raw `hasMany(ClubMember)` and a filtered `belongsToMany` (`members()`) that only returns approved members.
  - `club_admins` role system: `owner` / `admin` / `manager` — a separate table instead of an `is_admin` boolean, because a boolean can't express three tiers and this way admin status can change without touching the membership row.
  - `ClubPolicy::manage()` vs `ClubPolicy::manageRoles()` — the second is owner-only (promoting/demoting other admins is more sensitive than approving members).
  - The club-owner-leave bug (good "hardest bug" story, see VIVA_PREP.md §7): leaving a club deleted the membership row but left the `owner` admin role intact, an inconsistent-state bug fixed with a guard clause.
  - Unique constraint on `(user_id, club_id)` in `club_members` — DB-level defense against duplicate join requests, in addition to app-level checks.
- **Good "why" answers:** why not just `is_admin` boolean (VIVA_PREP.md §4); public vs. private club join flow.

## Person 4 — LinkUp & Blood Donation (Meetups + Privacy-Sensitive Matching)

**Feature area:** study/hangout meetup requests and the blood donor board, including the shared private-reply-thread system.

- **Controllers:** `LinkupController.php`, `BloodController.php`
- **Models:** `LinkupRequest.php`, `LinkupResponse.php`, `BloodRequest.php`, `BloodResponse.php`, `Interest.php`, `PrivateMessage.php`
- **Policies:** `LinkupRequestPolicy.php`, `BloodRequestPolicy.php`, `BloodResponsePolicy.php`
- **Migrations:** `create_interests_table`, `create_interest_user_table`, `create_linkup_requests_table`, `create_linkup_responses_table`, `create_blood_requests_table`, `create_blood_responses_table`, `create_private_messages_table`
- **Views:** `linkup/index.blade.php`, `linkup/show.blade.php`, `linkup/create.blade.php`, `blood/index.blade.php`, `blood/show.blade.php`, `blood/create.blade.php`, `components/private-thread.blade.php`
- **Key things to know cold:**
  - **Mutual consent contact reveal**: on blood donation, a donor's/requester's contact info is only shown once *both* sides explicitly consent (`BloodResponse::markConsentGiven`) — neither side sees the other's info unilaterally. This is the strongest "privacy by design" story in the whole app — lead with it if asked about security/privacy.
  - `interests` + `interest_user` (many-to-many): how LinkUp matches people by shared interest tags.
  - **`PrivateMessage`'s polymorphic reply system** (`repliable_type`/`repliable_id`, added most recently): one `private_messages` table backs private replies for LinkUp requests, blood responses, *and* competition applications — same technique as `Report`'s polymorphism in Person 2's area, reused for a different problem (this is a good cross-reference to bring up: "we used the same polymorphic pattern twice for different reasons").
  - Why LinkUp responses and Blood responses are separate models from `PrivateMessage`: the response record is the *structured* action (I'm interested / I can donate), the private message is the *free-text* follow-up conversation layered on top.
- **Good "why" answers:** why hide contact info by default (VIVA_PREP.md §7); why polymorphism was reused rather than adding a third near-identical messages table.

## Person 5 — Competitions, Notifications & Frontend/Design System

**Feature area:** competitions (with capacity limits), the notification system that ties every other feature together, and the Blade/Tailwind presentation layer.

- **Controllers:** `CompetitionController.php`, `NotificationController.php`
- **Models:** `Competition.php`, `CompetitionRequest.php`
- **Policies:** `CompetitionPolicy.php`
- **Migrations:** `create_competitions_table`, `create_competition_requests_table`, `add_status_to_competitions_table`
- **Views:** `competitions/index.blade.php`, `competitions/show.blade.php`, `competitions/create.blade.php`, `notifications/index.blade.php`, `layouts/app.blade.php`, `layouts/guest.blade.php`, `layouts/navigation.blade.php`, `welcome.blade.php`
- **Key things to know cold:**
  - Competition **capacity enforcement** and the known gap: a feature test proved max-participant enforcement wasn't actually implemented even though the field existed in the UI (VIVA_PREP.md §6) — a real example of tests catching a UI/behavior mismatch.
  - The **known unfixed limitation**: no DB transaction/row lock around the join-count-then-insert, so two simultaneous joins on the last open seat could theoretically both succeed. Good to volunteer proactively if asked about weaknesses — pair it with the fix ("wrap in `DB::transaction()` with a locking read").
  - How notifications get triggered from other features (club join requests, competition status changes, etc.) — notifications are the one system every other person's feature touches, so Person 5 is the natural fallback for cross-feature questions.
  - Frontend stack: Blade templates + Alpine.js for small interactivity (dropdowns, toggles) + Tailwind CSS utility classes, and *why* — no SPA framework because the app is server-rendered pages with light interactivity, not a client-heavy app (VIVA_PREP.md §2).
- **Good "why" answers:** why Alpine.js/Tailwind instead of React/Vue; the capacity-locking limitation as an honest self-critique.

---

## Cross-cutting things everyone should be able to answer

Regardless of assigned area, every presenter should be able to give the 60-second
pitch (VIVA_PREP.md §1), name the tech stack and one reason for each choice
(VIVA_PREP.md §2), and explain the MVC request flow using *their own* feature as
the walkthrough example (adapt VIVA_PREP.md §3's club-join example to their area).

**Suggested presentation order:** 1 (Auth/Admin — sets up "who is a user") → 2
(Feed — the home experience) → 3 (Clubs) → 4 (LinkUp/Blood) → 5 (Competitions +
how it all gets wired together via notifications and the shared UI). This order
mirrors the main navigation, so it reads as a natural product tour rather than a
code dump.
