<?php

namespace Database\Seeders;

use App\Models\Club;
use App\Models\ClubMember;
use App\Models\Competition;
use App\Models\Interest;
use App\Models\LinkupRequest;
use App\Models\Report;
use App\Models\User;
use App\Notifications\BloodContactRevealed;
use App\Notifications\ClubMembershipDecided;
use App\Notifications\NewBloodResponse;
use App\Notifications\NewClubAnnouncement;
use App\Notifications\NewClubJoinRequest;
use App\Notifications\NewLinkupResponse;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'username' => 'admin',
            'email' => 'admin@bubt.edu.bd',
            'password' => '1234',
            'is_admin' => true,
            'department' => 'Computer Science & Engineering',
            'batch_year' => 2019,
            'blood_group' => 'O+',
            'bio' => 'Keeping UniLink running smoothly. Reach out if something looks off.',
        ]);

        $departments = ['Computer Science & Engineering', 'Business Administration', 'English', 'Textile Engineering', 'Law', 'Architecture'];
        $bloodGroups = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
        $bios = [
            'Third-year student trying to survive finals and find a good study group.',
            'Photography enthusiast, always down for a campus walk with a camera.',
            'Competitive programmer, looking for teammates for the next contest.',
            'Music club regular. Ask me about the acoustic sessions on Fridays.',
            'Debate club member, here for the arguments and the free snacks.',
            'New to campus, still figuring out where everything is.',
        ];

        $demoUsers = collect([
            ['name' => 'Demo User One', 'username' => 'demo1', 'email' => 'demo1@bubt.edu.bd'],
            ['name' => 'Demo User Two', 'username' => 'demo2', 'email' => 'demo2@bubt.edu.bd'],
            ['name' => 'Demo User Three', 'username' => 'demo3', 'email' => 'demo3@bubt.edu.bd'],
            ['name' => 'Demo User Four', 'username' => 'demo4', 'email' => 'demo4@bubt.edu.bd'],
            ['name' => 'Demo User Five', 'username' => 'demo5', 'email' => 'demo5@bubt.edu.bd'],
            ['name' => 'Demo User Six', 'username' => 'demo6', 'email' => 'demo6@bubt.edu.bd'],
        ])->values()->map(function (array $userData, int $i) use ($departments, $bloodGroups, $bios) {
            return User::factory()->create([
                ...$userData,
                'password' => '1234',
                'department' => $departments[$i % count($departments)],
                'batch_year' => 2020 + ($i % 5),
                'blood_group' => $bloodGroups[$i % count($bloodGroups)],
                'bio' => $bios[$i % count($bios)],
            ]);
        });

        $allUsers = $demoUsers->push($admin);

        $interests = collect([
            'Music', 'Sports', 'Gaming', 'Coding', 'Reading', 'Travel',
            'Photography', 'Art', 'Dance', 'Cooking', 'Fitness', 'Movies',
        ])->map(fn (string $name) => Interest::firstOrCreate(['name' => $name]));

        $allUsers->each(function (User $user) use ($interests) {
            $user->interests()->sync($interests->random(random_int(2, 4))->pluck('id'));
        });

        // ---- Clubs, memberships, events, posts ----
        $clubs = collect([
            ['name' => 'Programming Club', 'description' => 'A place for coders and tech enthusiasts to build, ship and compete together.', 'category' => 'Technology'],
            ['name' => 'Photography Society', 'description' => 'Capture moments, share stories, and learn from weekly photo walks.', 'category' => 'Arts'],
            ['name' => 'Debate Club', 'description' => 'Sharpen your arguments and public speaking in a friendly, competitive space.', 'category' => 'Academic'],
            ['name' => 'Music Circle', 'description' => 'Jam sessions, open mics and a home for every genre on campus.', 'category' => 'Arts'],
        ])->map(function (array $data) use ($admin) {
            $club = Club::create($data);
            $club->admins()->create(['user_id' => $admin->id, 'role' => 'owner']);
            $club->memberships()->create(['user_id' => $admin->id, 'status' => 'approved', 'responded_at' => now()]);

            return $club;
        });

        $clubs->each(function (Club $club) use ($allUsers, $admin) {
            // Approved members
            $allUsers->reject(fn (User $u) => $u->id === $admin->id)->random(4)->each(function (User $user) use ($club) {
                $club->memberships()->create([
                    'user_id' => $user->id,
                    'status' => 'approved',
                    'requested_at' => now()->subDays(random_int(3, 30)),
                    'responded_at' => now()->subDays(random_int(1, 2)),
                ]);
            });

            // A couple of pending join requests so the admin has something to act on
            $pendingUsers = $allUsers->reject(fn (User $u) => $u->id === $admin->id)
                ->reject(fn (User $u) => $club->memberships()->where('user_id', $u->id)->exists())
                ->random(2);

            $pendingUsers->each(function (User $user) use ($club, $admin) {
                $membership = $club->memberships()->create([
                    'user_id' => $user->id,
                    'status' => 'pending',
                    'request_message' => "Hi! I'd love to join {$club->name}.",
                    'requested_at' => now()->subDays(random_int(0, 5)),
                ]);

                $admin->notify(new NewClubJoinRequest($membership));
            });

            $club->events()->create([
                'title' => "{$club->name} Welcome Meetup",
                'description' => 'Kickoff session for the semester — meet the team and see what\'s planned.',
                'event_date' => now()->addDays(random_int(5, 15)),
                'location' => 'BUBT Auditorium',
                'organizer_id' => $admin->id,
            ]);

            $club->events()->create([
                'title' => "{$club->name} Workshop",
                'description' => 'Hands-on session open to all members, no experience required.',
                'event_date' => now()->addDays(random_int(16, 30)),
                'location' => 'Room 402',
                'organizer_id' => $admin->id,
            ]);

            $announcement = $club->posts()->create([
                'user_id' => $admin->id,
                'type' => 'announcement',
                'content' => "Welcome to {$club->name}! Check the events tab for our next meetup.",
            ]);

            $club->posts()->create([
                'user_id' => $allUsers->reject(fn (User $u) => $u->id === $admin->id)->random()->id,
                'type' => 'club',
                'content' => 'Had a great time at the last session, looking forward to the next one!',
            ]);

            $club->memberships()->where('status', 'approved')->get()->each(function (ClubMember $membership) use ($announcement) {
                $membership->user->notify(new NewClubAnnouncement($announcement));
            });
        });

        // ---- Home feed posts with likes and comments ----
        $homePosts = collect([
            ['user' => $admin, 'content' => 'Welcome to UniLink! Excited to connect with everyone on campus.'],
            ['user' => $allUsers->random(), 'content' => 'Anyone else pulling an all-nighter in the library right now?'],
            ['user' => $allUsers->random(), 'content' => 'Campus fest was amazing this year, can\'t wait for the next one.'],
            ['user' => $allUsers->random(), 'content' => 'Looking for recommendations on a good place to eat near campus.'],
        ])->map(fn (array $data) => $data['user']->posts()->create(['type' => 'home', 'content' => $data['content']]));

        $homePosts->each(function ($post) use ($allUsers) {
            $allUsers->random(random_int(2, 6))->unique('id')->each(function (User $user) use ($post) {
                $post->likes()->firstOrCreate(['user_id' => $user->id]);
            });

            $allUsers->random(random_int(0, 3))->each(function (User $user) use ($post) {
                $post->comments()->create([
                    'user_id' => $user->id,
                    'comment_text' => collect([
                        'Same here, good luck!',
                        'This is great, thanks for sharing.',
                        'Count me in.',
                        'Haha true.',
                    ])->random(),
                ]);
            });
        });

        // ---- Competitions ----
        $competitions = collect([
            ['name' => 'Inter-University Hackathon', 'description' => '24-hour build sprint, open to teams of up to 4.', 'prize_pool' => '৳50,000', 'max_participants' => 60],
            ['name' => 'Debate Championship', 'description' => 'Annual parliamentary debate tournament across departments.', 'prize_pool' => 'Trophy + certificates', 'max_participants' => 32],
            ['name' => 'Photography Contest', 'description' => 'Theme: "Campus Life". Submit up to 3 entries.', 'prize_pool' => '৳10,000', 'max_participants' => null],
            ['name' => 'Business Case Competition', 'description' => 'Solve a real case brief and pitch to a panel of judges.', 'prize_pool' => '৳30,000', 'max_participants' => 40],
        ])->map(function (array $data, int $i) use ($admin) {
            return Competition::create([
                ...$data,
                'organizer_id' => $admin->id,
                'date' => now()->addDays(10 + $i * 7),
            ]);
        });

        $competitions->each(function (Competition $competition) use ($allUsers) {
            $allUsers->random(random_int(2, 5))->each(function (User $user) use ($competition) {
                $competition->requests()->create([
                    'user_id' => $user->id,
                    'message' => 'Excited to take part, please consider my application.',
                ]);
            });
        });

        // ---- LinkUp requests ----
        $linkups = collect([
            ['title' => 'Data Structures study group', 'description' => 'Weekly sessions to prep for the DSA midterm. All welcome.', 'category' => 'study_group', 'location' => 'Library, 3rd floor'],
            ['title' => 'Looking for a badminton partner', 'description' => 'Free most evenings, casual games at the campus court.', 'category' => 'hangout', 'location' => 'Sports Complex'],
            ['title' => 'Hackathon teammate needed', 'description' => 'Need a designer/frontend dev for the inter-university hackathon.', 'category' => 'team_finding', 'location' => 'CSE Building'],
            ['title' => 'Coffee & chat this weekend', 'description' => 'New to campus, would love to meet a few people.', 'category' => 'hangout', 'location' => 'Campus Cafe'],
            ['title' => 'Thesis writing accountability group', 'description' => 'Meeting twice a week to keep each other on track.', 'category' => 'study_group', 'location' => 'Room 210'],
            ['title' => 'Debate team practice partners', 'description' => 'Looking for 2 more people to practice rebuttals with.', 'category' => 'team_finding', 'location' => 'Debate Club Room'],
        ])->map(function (array $data) use ($allUsers) {
            return $allUsers->random()->linkupRequests()->create([
                ...$data,
                'starts_at' => now()->addDays(random_int(2, 20)),
            ]);
        });

        $linkups->each(function (LinkupRequest $linkup) use ($allUsers) {
            $allUsers->reject(fn (User $u) => $u->id === $linkup->user_id)->random(random_int(1, 4))->each(function (User $user) use ($linkup) {
                $response = $linkup->responses()->create([
                    'user_id' => $user->id,
                    'response' => 'interested',
                    'message' => 'I\'d like to join, let me know the details!',
                ]);

                $linkup->user->notify(new NewLinkupResponse($response));
            });
        });

        // ---- Blood requests ----
        $bloodGroupsNeeded = ['O+', 'A-', 'B+', 'AB-', 'O-'];
        $urgencies = ['Normal', 'High', 'Critical', 'High', 'Normal'];

        $bloodRequests = collect(range(0, 4))->map(function (int $i) use ($allUsers, $bloodGroupsNeeded, $urgencies) {
            return $allUsers->random()->bloodRequests()->create([
                'blood_group' => $bloodGroupsNeeded[$i],
                'urgency' => $urgencies[$i],
                'reason' => 'Needed for a family member\'s scheduled surgery next week.',
                'status' => 'open',
            ]);
        });

        $bloodRequests->each(function ($bloodRequest) use ($allUsers) {
            $donor = $allUsers->reject(fn (User $u) => $u->id === $bloodRequest->requester_id)->random();

            $response = $bloodRequest->responses()->create([
                'donor_id' => $donor->id,
                'message' => 'I have the matching blood group and can donate this week.',
                'status' => 'accepted',
                'donor_consent' => true,
                'requester_consent' => true,
                'contact_revealed_at' => now(),
            ]);

            $bloodRequest->requester->notify(new NewBloodResponse($response));
            $donor->notify(new BloodContactRevealed($response));
        });

        // ---- Admin notification demo: a decided membership + a flagged post ----
        $decidedMembership = $clubs->first()->memberships()->where('status', 'approved')->where('user_id', '!=', $admin->id)->first();
        if ($decidedMembership) {
            $decidedMembership->user->notify(new ClubMembershipDecided($decidedMembership));
        }

        $flaggedPost = $homePosts->last();
        Report::create([
            'reporter_id' => $allUsers->random()->id,
            'reportable_type' => $flaggedPost->getMorphClass(),
            'reportable_id' => $flaggedPost->id,
            'reason' => 'This looks like spam.',
            'status' => 'pending',
        ]);
    }
}
