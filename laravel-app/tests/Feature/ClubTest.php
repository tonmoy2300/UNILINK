<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClubTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_cannot_leave_their_own_club(): void
    {
        $owner = User::factory()->create();
        $club = Club::factory()->create();

        $club->admins()->create([
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
        $club->memberships()->create([
            'user_id' => $owner->id,
            'status' => 'approved',
            'responded_at' => now(),
        ]);

        $response = $this->actingAs($owner)
            ->post(route('clubs.leave', $club));

        $response->assertSessionHasErrors();

        $this->assertDatabaseHas('club_members', [
            'club_id' => $club->id,
            'user_id' => $owner->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('club_admins', [
            'club_id' => $club->id,
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
    }

    public function test_regular_member_can_leave_the_club(): void
    {
        $member = User::factory()->create();
        $club = Club::factory()->create();

        $club->memberships()->create([
            'user_id' => $member->id,
            'status' => 'approved',
            'responded_at' => now(),
        ]);

        $response = $this->actingAs($member)
            ->post(route('clubs.leave', $club));

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('club_members', [
            'club_id' => $club->id,
            'user_id' => $member->id,
        ]);
    }
}
