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

    private function makeClubWithOwnerAndMember(): array
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $club = Club::factory()->create(['is_public' => false]);

        $club->admins()->create([
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
        $club->memberships()->create([
            'user_id' => $owner->id,
            'status' => 'approved',
            'responded_at' => now(),
        ]);
        $club->memberships()->create([
            'user_id' => $member->id,
            'status' => 'approved',
            'responded_at' => now(),
        ]);

        return [$owner, $member, $club];
    }

    public function test_owner_can_promote_member_to_admin(): void
    {
        [$owner, $member, $club] = $this->makeClubWithOwnerAndMember();

        $response = $this->actingAs($owner)
            ->post(route('clubs.members.role', [$club, $member]), ['role' => 'admin']);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('club_admins', [
            'club_id' => $club->id,
            'user_id' => $member->id,
            'role' => 'admin',
        ]);
    }

    public function test_owner_can_promote_member_to_moderator(): void
    {
        [$owner, $member, $club] = $this->makeClubWithOwnerAndMember();

        $response = $this->actingAs($owner)
            ->post(route('clubs.members.role', [$club, $member]), ['role' => 'moderator']);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('club_admins', [
            'club_id' => $club->id,
            'user_id' => $member->id,
            'role' => 'moderator',
        ]);
    }

    public function test_owner_can_demote_admin_back_to_member(): void
    {
        [$owner, $member, $club] = $this->makeClubWithOwnerAndMember();

        $club->admins()->create([
            'user_id' => $member->id,
            'role' => 'admin',
        ]);

        $response = $this->actingAs($owner)
            ->post(route('clubs.members.role', [$club, $member]), ['role' => 'member']);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseMissing('club_admins', [
            'club_id' => $club->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_non_owner_member_cannot_change_roles(): void
    {
        [$owner, $member, $club] = $this->makeClubWithOwnerAndMember();
        $otherMember = User::factory()->create();
        $club->memberships()->create([
            'user_id' => $otherMember->id,
            'status' => 'approved',
            'responded_at' => now(),
        ]);

        $response = $this->actingAs($member)
            ->post(route('clubs.members.role', [$club, $otherMember]), ['role' => 'admin']);

        $response->assertForbidden();

        $this->assertDatabaseMissing('club_admins', [
            'club_id' => $club->id,
            'user_id' => $otherMember->id,
        ]);
    }

    public function test_admin_role_member_cannot_change_roles(): void
    {
        [$owner, $member, $club] = $this->makeClubWithOwnerAndMember();
        $club->admins()->create([
            'user_id' => $member->id,
            'role' => 'admin',
        ]);
        $otherMember = User::factory()->create();
        $club->memberships()->create([
            'user_id' => $otherMember->id,
            'status' => 'approved',
            'responded_at' => now(),
        ]);

        $response = $this->actingAs($member)
            ->post(route('clubs.members.role', [$club, $otherMember]), ['role' => 'moderator']);

        $response->assertForbidden();

        $this->assertDatabaseMissing('club_admins', [
            'club_id' => $club->id,
            'user_id' => $otherMember->id,
            'role' => 'moderator',
        ]);
    }

    public function test_owner_cannot_change_their_own_role_via_endpoint(): void
    {
        [$owner, $member, $club] = $this->makeClubWithOwnerAndMember();

        $response = $this->actingAs($owner)
            ->post(route('clubs.members.role', [$club, $owner]), ['role' => 'admin']);

        $response->assertSessionHasErrors('role');

        $this->assertDatabaseHas('club_admins', [
            'club_id' => $club->id,
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
    }

    public function test_promoted_admin_member_can_approve_pending_join_requests(): void
    {
        [$owner, $member, $club] = $this->makeClubWithOwnerAndMember();
        $club->admins()->create([
            'user_id' => $member->id,
            'role' => 'admin',
        ]);

        $applicant = User::factory()->create();
        $pending = $club->memberships()->create([
            'user_id' => $applicant->id,
            'status' => 'pending',
            'request_message' => 'Please let me in.',
        ]);

        $response = $this->actingAs($member)
            ->post(route('clubs.members.approve', [$club, $pending]));

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('club_members', [
            'id' => $pending->id,
            'status' => 'approved',
        ]);
    }

    public function test_promoted_moderator_member_can_reject_pending_join_requests(): void
    {
        [$owner, $member, $club] = $this->makeClubWithOwnerAndMember();
        $club->admins()->create([
            'user_id' => $member->id,
            'role' => 'moderator',
        ]);

        $applicant = User::factory()->create();
        $pending = $club->memberships()->create([
            'user_id' => $applicant->id,
            'status' => 'pending',
            'request_message' => 'Please let me in.',
        ]);

        $response = $this->actingAs($member)
            ->post(route('clubs.members.reject', [$club, $pending]));

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('club_members', [
            'id' => $pending->id,
            'status' => 'rejected',
        ]);
    }

    public function test_join_request_with_message_on_private_club_is_stored_and_visible_to_admins(): void
    {
        $owner = User::factory()->create();
        $applicant = User::factory()->create();
        $club = Club::factory()->create(['is_public' => false]);

        $club->admins()->create([
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
        $club->memberships()->create([
            'user_id' => $owner->id,
            'status' => 'approved',
            'responded_at' => now(),
        ]);

        $response = $this->actingAs($applicant)
            ->post(route('clubs.join', $club), ['request_message' => 'I would love to join this club!']);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('club_members', [
            'club_id' => $club->id,
            'user_id' => $applicant->id,
            'status' => 'pending',
            'request_message' => 'I would love to join this club!',
        ]);

        $showResponse = $this->actingAs($owner)->get(route('clubs.show', $club));

        $showResponse->assertOk();
        $showResponse->assertSee('I would love to join this club!');
    }

    public function test_only_club_admins_see_the_message_link_on_the_member_list(): void
    {
        [$owner, $member, $club] = $this->makeClubWithOwnerAndMember();
        $otherMember = User::factory()->create();
        $club->memberships()->create([
            'user_id' => $otherMember->id,
            'status' => 'approved',
            'responded_at' => now(),
        ]);

        $ownerView = $this->actingAs($owner)->get(route('clubs.show', $club));
        $ownerView->assertOk();
        $ownerView->assertSee(route('messages.show', $member), false);

        $memberView = $this->actingAs($member)->get(route('clubs.show', $club));
        $memberView->assertOk();
        $memberView->assertDontSee(route('messages.show', $otherMember), false);
    }
}
