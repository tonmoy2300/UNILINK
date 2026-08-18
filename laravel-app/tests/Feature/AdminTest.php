<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\LinkupRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_make_a_club_member_a_club_admin(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $club = Club::factory()->create();
        $member = User::factory()->create();

        $club->memberships()->create([
            'user_id' => $member->id,
            'status' => 'approved',
            'responded_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.users.clubAdmin', $member), [
                'club_id' => $club->id,
                'role' => 'admin',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('club_admins', [
            'club_id' => $club->id,
            'user_id' => $member->id,
            'role' => 'admin',
        ]);
    }

    public function test_platform_admin_cannot_make_a_non_member_a_club_admin(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $club = Club::factory()->create();
        $nonMember = User::factory()->create();

        $response = $this->actingAs($admin)
            ->post(route('admin.users.clubAdmin', $nonMember), [
                'club_id' => $club->id,
                'role' => 'admin',
            ]);

        $response->assertSessionHasErrors('club');

        $this->assertDatabaseMissing('club_admins', [
            'club_id' => $club->id,
            'user_id' => $nonMember->id,
        ]);
    }

    public function test_non_admin_cannot_reach_the_admin_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_can_delete_any_linkup_post(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        $linkup = LinkupRequest::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($admin)->delete(route('linkup.destroy', $linkup));

        $response->assertRedirect(route('linkup.index'));
        $this->assertSoftDeleted('linkup_requests', ['id' => $linkup->id]);
    }

    public function test_admin_can_flag_a_linkup_post(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        $linkup = LinkupRequest::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($admin)->post(route('reports.store'), [
            'reportable_type' => 'linkup',
            'reportable_id' => $linkup->id,
            'reason' => 'Inappropriate content',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reports', [
            'reportable_type' => 'linkup',
            'reportable_id' => $linkup->id,
            'reporter_id' => $admin->id,
        ]);
    }
}
