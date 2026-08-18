<?php

namespace App\Console\Commands;

use App\Models\BloodRequest;
use App\Models\Club;
use App\Models\ClubAdmin;
use App\Models\ClubEvent;
use App\Models\ClubMember;
use App\Models\Competition;
use App\Models\CompetitionRequest;
use App\Models\Interest;
use App\Models\LinkupRequest;
use App\Models\LinkupResponse;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostLike;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-time, re-runnable import from the legacy Tkinter/MySQL app
 * (unilink_db, see database/setup_database.py in the old codebase)
 * into the new Laravel schema.
 *
 * Safe to re-run: every insert is keyed on a natural unique identifier
 * from the source row (email, club name, etc.) via updateOrCreate/
 * firstOrCreate, so running this command twice does not duplicate data.
 *
 * Not migrated (no equivalent / not worth carrying over):
 *   - user_sessions      (Laravel manages its own sessions)
 *   - hangout_messages   (old open chat feature has no equivalent here)
 *   - notifications      (old table's shape doesn't map to Laravel's
 *                         notifications table; users simply start with an
 *                         empty inbox)
 *
 * Mapping summary (old -> new):
 *   users              -> users (password_hash is bcrypt already, reused as-is)
 *   interests          -> interests
 *   user_interests     -> interest_user
 *   home_posts         -> posts (type=home)
 *   post_likes         -> post_likes
 *   post_comments      -> post_comments
 *   clubs              -> clubs (is_public defaults to true)
 *   club_members       -> club_members
 *   club_admins        -> club_admins
 *   hangout_offers     -> linkup_requests
 *   hangout_responses  -> linkup_responses
 *   blood_requests     -> blood_requests (blood_type -> blood_group)
 *   competitions       -> competitions
 *   competition_requests -> competition_requests
 *   club_events        -> club_events
 */
class MigrateLegacyData extends Command
{
    protected $signature = 'unilink:migrate-legacy {--dry-run : Show what would be imported without writing anything}';

    protected $description = 'Import data from the legacy Tkinter app\'s MySQL database (unilink_db)';

    /** @var array<int,int> old user id => new user id */
    private array $userMap = [];

    /** @var array<int,int> old club id => new club id */
    private array $clubMap = [];

    /** @var array<int,int> old home_post id => new post id */
    private array $postMap = [];

    /** @var array<int,int> old hangout_offer id => new linkup_request id */
    private array $linkupMap = [];

    /** @var array<int,int> old competition id => new competition id */
    private array $competitionMap = [];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        try {
            DB::connection('legacy')->getPdo();
        } catch (\Throwable $e) {
            $this->error('Could not connect to the legacy database: '.$e->getMessage());
            $this->line('Set LEGACY_DB_HOST / LEGACY_DB_DATABASE / LEGACY_DB_USERNAME / LEGACY_DB_PASSWORD in .env first.');

            return self::FAILURE;
        }

        if ($dryRun) {
            $this->info('Dry run - no data will be written.');
            $this->table(['Table', 'Rows found'], collect([
                'users', 'interests', 'user_interests', 'home_posts', 'post_likes',
                'post_comments', 'clubs', 'club_members', 'club_admins',
                'hangout_offers', 'hangout_responses', 'blood_requests',
                'competitions', 'competition_requests', 'club_events',
            ])->map(fn ($table) => [$table, DB::connection('legacy')->table($table)->count()]));

            return self::SUCCESS;
        }

        if (! $this->confirm('This will import data from the legacy database into the current Laravel database. Continue?', true)) {
            return self::SUCCESS;
        }

        DB::transaction(function () {
            $this->migrateUsers();
            $this->migrateInterests();
            $this->migrateHomePosts();
            $this->migratePostLikes();
            $this->migratePostComments();
            $this->migrateClubs();
            $this->migrateClubMembers();
            $this->migrateClubAdmins();
            $this->migrateLinkup();
            $this->migrateBloodRequests();
            $this->migrateCompetitions();
            $this->migrateClubEvents();
        });

        $this->info('Legacy data import complete.');

        return self::SUCCESS;
    }

    private function migrateUsers(): void
    {
        $rows = DB::connection('legacy')->table('users')->get();

        $bar = $this->output->createProgressBar($rows->count());
        $this->line('Importing users...');

        foreach ($rows as $row) {
            $user = User::updateOrCreate(
                ['email' => $row->email],
                [
                    'name' => $row->full_name,
                    'username' => $row->username,
                    'phone' => $row->phone,
                    'bio' => $row->bio,
                    'department' => $row->department,
                    'batch_year' => $row->batch_year,
                    'gender' => $row->gender,
                    'blood_group' => $row->blood_group,
                    'profile_photo_path' => $row->profile_photo_path,
                    // Legacy passwords are bcrypt hashes (see database/setup_database.py),
                    // the same algorithm Laravel's default hasher uses, so they carry over as-is.
                    'password' => $row->password_hash,
                    'is_admin' => (bool) $row->is_admin,
                    'is_active' => (bool) $row->is_active,
                    'last_login' => $row->last_login,
                    'email_verified_at' => now(),
                ]
            );

            $this->userMap[$row->id] = $user->id;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
    }

    private function migrateInterests(): void
    {
        $interests = DB::connection('legacy')->table('interests')->get();
        $interestMap = [];

        foreach ($interests as $row) {
            $interest = Interest::firstOrCreate(['name' => $row->name], ['icon' => $row->icon]);
            $interestMap[$row->id] = $interest->id;
        }

        $links = DB::connection('legacy')->table('user_interests')->get();

        foreach ($links as $link) {
            if (! isset($this->userMap[$link->user_id], $interestMap[$link->interest_id])) {
                continue;
            }

            DB::table('interest_user')->updateOrInsert([
                'user_id' => $this->userMap[$link->user_id],
                'interest_id' => $interestMap[$link->interest_id],
            ], [
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->line('Imported '.count($interestMap).' interests.');
    }

    private function migrateHomePosts(): void
    {
        $rows = DB::connection('legacy')->table('home_posts')->get();

        foreach ($rows as $row) {
            if (! isset($this->userMap[$row->user_id])) {
                continue;
            }

            $post = Post::firstOrCreate([
                'user_id' => $this->userMap[$row->user_id],
                'type' => 'home',
                'content' => $row->content,
                'created_at' => $row->created_at,
            ]);

            $this->postMap[$row->id] = $post->id;
        }

        $this->line('Imported '.count($this->postMap).' home posts.');
    }

    private function migratePostLikes(): void
    {
        $rows = DB::connection('legacy')->table('post_likes')->get();
        $count = 0;

        foreach ($rows as $row) {
            if (! isset($this->userMap[$row->user_id], $this->postMap[$row->post_id])) {
                continue;
            }

            PostLike::firstOrCreate([
                'user_id' => $this->userMap[$row->user_id],
                'post_id' => $this->postMap[$row->post_id],
            ]);

            $count++;
        }

        $this->line("Imported {$count} post likes.");
    }

    private function migratePostComments(): void
    {
        $rows = DB::connection('legacy')->table('post_comments')->get();
        $count = 0;

        foreach ($rows as $row) {
            if (! isset($this->userMap[$row->user_id], $this->postMap[$row->post_id])) {
                continue;
            }

            PostComment::firstOrCreate([
                'user_id' => $this->userMap[$row->user_id],
                'post_id' => $this->postMap[$row->post_id],
                'comment_text' => $row->comment_text,
                'created_at' => $row->created_at,
            ]);

            $count++;
        }

        $this->line("Imported {$count} post comments.");
    }

    private function migrateClubs(): void
    {
        $rows = DB::connection('legacy')->table('clubs')->get();

        foreach ($rows as $row) {
            $club = Club::updateOrCreate(
                ['name' => $row->name],
                ['description' => $row->description, 'category' => $row->category, 'is_public' => true]
            );

            $this->clubMap[$row->id] = $club->id;
        }

        $this->line('Imported '.count($this->clubMap).' clubs.');
    }

    private function migrateClubMembers(): void
    {
        $rows = DB::connection('legacy')->table('club_members')->get();
        $count = 0;

        foreach ($rows as $row) {
            if (! isset($this->userMap[$row->user_id], $this->clubMap[$row->club_id])) {
                continue;
            }

            ClubMember::updateOrCreate(
                ['user_id' => $this->userMap[$row->user_id], 'club_id' => $this->clubMap[$row->club_id]],
                [
                    'status' => $row->status,
                    'request_message' => $row->request_message,
                    'admin_response' => $row->admin_response,
                    'requested_at' => $row->requested_at,
                    'responded_at' => $row->responded_at,
                ]
            );

            $count++;
        }

        $this->line("Imported {$count} club memberships.");
    }

    private function migrateClubAdmins(): void
    {
        $rows = DB::connection('legacy')->table('club_admins')->get();
        $count = 0;

        foreach ($rows as $row) {
            if (! isset($this->userMap[$row->user_id], $this->clubMap[$row->club_id])) {
                continue;
            }

            ClubAdmin::updateOrCreate(
                ['user_id' => $this->userMap[$row->user_id], 'club_id' => $this->clubMap[$row->club_id]],
                ['role' => $row->role, 'assigned_at' => $row->assigned_at]
            );

            $count++;
        }

        $this->line("Imported {$count} club admin roles.");
    }

    private function migrateLinkup(): void
    {
        $offers = DB::connection('legacy')->table('hangout_offers')->get();

        foreach ($offers as $row) {
            if (! isset($this->userMap[$row->user_id])) {
                continue;
            }

            $linkup = LinkupRequest::firstOrCreate([
                'user_id' => $this->userMap[$row->user_id],
                'title' => $row->title,
                'created_at' => $row->created_at,
            ], [
                'description' => $row->description,
                'category' => $row->category,
                'location' => $row->location,
                'starts_at' => $row->starts_at,
                'status' => 'open',
            ]);

            $this->linkupMap[$row->id] = $linkup->id;
        }

        $this->line('Imported '.count($this->linkupMap).' LinkUp requests.');

        $responses = DB::connection('legacy')->table('hangout_responses')->get();
        $count = 0;

        foreach ($responses as $row) {
            if (! isset($this->userMap[$row->user_id], $this->linkupMap[$row->hangout_id])) {
                continue;
            }

            LinkupResponse::updateOrCreate(
                ['linkup_request_id' => $this->linkupMap[$row->hangout_id], 'user_id' => $this->userMap[$row->user_id]],
                ['response' => $row->response, 'message' => $row->message]
            );

            $count++;
        }

        $this->line("Imported {$count} LinkUp responses.");
    }

    private function migrateBloodRequests(): void
    {
        $rows = DB::connection('legacy')->table('blood_requests')->get();
        $count = 0;

        foreach ($rows as $row) {
            if (! isset($this->userMap[$row->requester_id])) {
                continue;
            }

            BloodRequest::firstOrCreate([
                'requester_id' => $this->userMap[$row->requester_id],
                'blood_group' => $row->blood_type,
                'created_at' => $row->created_at,
            ], [
                'reason' => $row->reason,
                'urgency' => $row->urgency,
                'status' => $row->status,
            ]);

            $count++;
        }

        $this->line("Imported {$count} blood requests.");
    }

    private function migrateCompetitions(): void
    {
        $rows = DB::connection('legacy')->table('competitions')->get();

        foreach ($rows as $row) {
            $competition = Competition::firstOrCreate([
                'name' => $row->name,
                'date' => $row->date,
            ], [
                'description' => $row->description,
                'organizer_id' => $row->organizer_id ? ($this->userMap[$row->organizer_id] ?? null) : null,
                'max_participants' => $row->max_participants,
                'prize_pool' => $row->prize_pool,
            ]);

            $this->competitionMap[$row->id] = $competition->id;
        }

        $this->line('Imported '.count($this->competitionMap).' competitions.');

        $requests = DB::connection('legacy')->table('competition_requests')->get();
        $count = 0;

        foreach ($requests as $row) {
            if (! isset($this->userMap[$row->user_id], $this->competitionMap[$row->competition_id])) {
                continue;
            }

            CompetitionRequest::firstOrCreate([
                'competition_id' => $this->competitionMap[$row->competition_id],
                'user_id' => $this->userMap[$row->user_id],
            ], ['message' => $row->message]);

            $count++;
        }

        $this->line("Imported {$count} competition requests.");
    }

    private function migrateClubEvents(): void
    {
        $rows = DB::connection('legacy')->table('club_events')->get();
        $count = 0;

        foreach ($rows as $row) {
            if (! isset($this->clubMap[$row->club_id])) {
                continue;
            }

            ClubEvent::firstOrCreate([
                'club_id' => $this->clubMap[$row->club_id],
                'title' => $row->title,
                'event_date' => $row->event_date,
            ], [
                'description' => $row->description,
                'location' => $row->location,
                'organizer_id' => $row->organizer_id ? ($this->userMap[$row->organizer_id] ?? null) : null,
            ]);

            $count++;
        }

        $this->line("Imported {$count} club events.");
    }
}
