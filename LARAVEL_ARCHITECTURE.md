# UniLink Laravel Architecture Proposal

## Goal
Convert the existing Python/Tkinter desktop platform into a production-ready Laravel web application with MySQL backend and Tailwind CSS frontend.

## High-level structure

- `app/Models`
  - `User.php`
  - `Club.php`
  - `ClubMember.php`
  - `ClubAdmin.php`
  - `Post.php`
  - `PostLike.php`
  - `PostComment.php`
  - `LinkupRequest.php`
  - `LinkupResponse.php`
  - `BloodRequest.php`
  - `Notification.php` (using Laravel notifications)
  - `AdminReport.php`

- `app/Http/Controllers`
  - `AuthController` (if needed for domain check support)
  - `ProfileController`
  - `FeedController`
  - `ClubController`
  - `LinkupController`
  - `BloodRequestController`
  - `NotificationController`
  - `AdminController`

- `app/Policies`
  - `PostPolicy`
  - `ClubPolicy`
  - `LinkupRequestPolicy`
  - `BloodRequestPolicy`
  - `UserPolicy`

- `app/Http/Requests`
  - `UpdateProfileRequest`
  - `CreatePostRequest`
  - `CreateClubRequest`
  - `UpdateClubRequest`
  - `CreateLinkupRequest`
  - `RespondLinkupRequest`
  - `CreateBloodRequest`
  - `UpdateBloodRequest`
  - `ReportContentRequest`

- `database/migrations`
  - `create_users_table`
  - `create_clubs_table`
  - `create_club_members_table`
  - `create_club_admins_table`
  - `create_posts_table`
  - `create_post_comments_table`
  - `create_post_likes_table`
  - `create_linkup_requests_table`
  - `create_linkup_responses_table`
  - `create_blood_requests_table`
  - `create_admin_reports_table`
  - `create_notifications_table` (Laravel notifications)

- `resources/views`
  - `auth/*.blade.php`
  - `feed/index.blade.php`
  - `clubs/index.blade.php`
  - `clubs/show.blade.php`
  - `linkups/index.blade.php`
  - `blood/index.blade.php`
  - `profile/edit.blade.php`
  - `admin/dashboard.blade.php`
  - `layouts/app.blade.php`

- `routes/web.php`
- `routes/api.php` (optional for future mobile/API use)
- `docker-compose.yml`
- `Dockerfile`
- `.env.example`

## Key technical choices

### Authentication
- Laravel Breeze for local auth scaffolding.
- Laravel Socialite for Google OAuth login.
- Domain restriction enforced in the Google callback: allow only the configured university email domain.
- Users created automatically on first successful OAuth login.
- `users` table stores profile fields and `verified_at`.

### Database design

#### `users`
- `id`
- `name`
- `username`
- `email`
- `email_verified_at`
- `profile_picture`
- `bio`
- `department`
- `batch_year`
- `blood_group`
- `is_admin`
- `is_active`
- `softDeletes`
- timestamps

#### `clubs`
- `id`
- `name`
- `description`
- `category`
- `cover_image`
- `is_public`
- timestamps
- soft deletes

#### `club_members`
- `id`
- `user_id`
- `club_id`
- `status` (`pending`,`approved`,`rejected`)
- `role` (`member`,`admin`)
- `request_message`
- timestamps

#### `club_admins`
- optional specialized pivot or derived from `club_members.role`
- but initial design can use a pivot table with `role` values `owner`,`admin`,`moderator`

#### `posts`
- polymorphic post model
- `id`
- `user_id`
- `content`
- `postable_type` / `postable_id`
- `type` (`home`,`club`,`announcement`)
- `is_pinned`
- timestamps
- soft deletes

#### `post_comments`
- `id`
- `user_id`
- `post_id`
- `comment`
- timestamps
- soft deletes

#### `post_likes`
- `id`
- `user_id`
- `post_id`
- timestamps

#### `linkup_requests`
- `id`
- `user_id`
- `title`
- `description`
- `category`
- `location`
- `starts_at`
- `status` (`open`,`closed`,`matched`)
- timestamps
- soft deletes

#### `linkup_responses`
- `id`
- `linkup_request_id`
- `user_id`
- `message`
- `response` (`interested`,`skip`,`accepted`,`declined`)
- timestamps

#### `blood_requests`
- `id`
- `requester_id`
- `blood_group`
- `reason`
- `urgency`
- `status` (`open`,`fulfilled`,`closed`)
- `contact_visible` boolean or consent data
- timestamps
- soft deletes

#### `admin_reports`
- `id`
- `reporter_id`
- `reportable_type`
- `reportable_id`
- `reason`
- `status` (`open`,`reviewed`,`actioned`)
- timestamps

### Authorization
- Policy classes for posts, clubs, linkup requests, blood requests, user profiles.
- Example rules:
  - only club admins can create club announcements
  - only request owner can close a linkup request
  - only admins/global moderators can ban users and delete content

### Validation
- FormRequest classes for every data entry action.
- Avoid inline validation in controllers.
- Validate file uploads with strict MIME and size rules.

### Production readiness
- Rate limiting for auth endpoints and post creation.
- CSRF is built into Laravel; verify default middleware remains enabled.
- Input sanitization using HTML escaping and safe display on Blade views.
- File upload validation: image only, size limits, no executables.
- Use `.env` for database and OAuth credentials.
- Soft deletes on users/posts/requests.
- Basic admin/moderation panel for reported content, banning users, and deleting items.
- Privacy guard on blood requests: contact info is never public until explicit consent.
- Logging auth failures and content reports via Laravel logging.

## Next step

I need the university email domain to lock down Google OAuth, and I can then create the Laravel project scaffold and initial migrations.

## Current environment note

The local terminal currently does not have Composer installed (`composer: command not found`) and PHP was not detected. To fully scaffold the Laravel project, install PHP and Composer or provide access to a suitable container/remote environment.
