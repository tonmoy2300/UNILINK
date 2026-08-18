<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_join_an_open_competition_under_capacity(): void
    {
        $user = User::factory()->create();
        $competition = Competition::factory()->create([
            'max_participants' => 5,
            'status' => 'open',
        ]);

        $response = $this->actingAs($user)
            ->post(route('competitions.join', $competition), ['message' => 'Excited to join!']);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('competitions.show', $competition));

        $this->assertDatabaseHas('competition_requests', [
            'competition_id' => $competition->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_user_cannot_join_a_competition_at_capacity(): void
    {
        $competition = Competition::factory()->create([
            'max_participants' => 1,
            'status' => 'open',
        ]);

        CompetitionRequest::create([
            'competition_id' => $competition->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('competitions.join', $competition), ['message' => 'Let me in']);

        $response->assertSessionHasErrors();

        $this->assertDatabaseMissing('competition_requests', [
            'competition_id' => $competition->id,
            'user_id' => $user->id,
        ]);
        $this->assertSame(1, CompetitionRequest::where('competition_id', $competition->id)->count());
    }

    public function test_user_cannot_join_a_closed_competition(): void
    {
        $user = User::factory()->create();
        $competition = Competition::factory()->create([
            'max_participants' => 5,
            'status' => 'closed',
        ]);

        $response = $this->actingAs($user)
            ->post(route('competitions.join', $competition), ['message' => 'Let me in']);

        $response->assertSessionHasErrors();

        $this->assertDatabaseMissing('competition_requests', [
            'competition_id' => $competition->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_organizer_can_close_a_competition(): void
    {
        $organizer = User::factory()->create();
        $competition = Competition::factory()->create([
            'organizer_id' => $organizer->id,
            'status' => 'open',
        ]);

        $response = $this->actingAs($organizer)
            ->post(route('competitions.close', $competition));

        $response->assertRedirect(route('competitions.show', $competition));
        $this->assertSame('closed', $competition->fresh()->status);
    }

    public function test_non_organizer_cannot_close_a_competition(): void
    {
        $organizer = User::factory()->create();
        $otherUser = User::factory()->create();
        $competition = Competition::factory()->create([
            'organizer_id' => $organizer->id,
            'status' => 'open',
        ]);

        $response = $this->actingAs($otherUser)
            ->post(route('competitions.close', $competition));

        $response->assertForbidden();
        $this->assertSame('open', $competition->fresh()->status);
    }

    public function test_approving_an_applicant_lets_both_sides_dm_each_other(): void
    {
        $organizer = User::factory()->create();
        $competition = Competition::factory()->create([
            'organizer_id' => $organizer->id,
            'max_participants' => 5,
            'status' => 'open',
        ]);

        $applicant = User::factory()->create();
        $this->actingAs($applicant)->post(route('competitions.join', $competition), [
            'message' => 'Excited to join!',
        ]);

        $competitionRequest = CompetitionRequest::where('competition_id', $competition->id)
            ->where('user_id', $applicant->id)
            ->firstOrFail();

        // Before approval, canMessage() is false — the "Message" link/DM is gated on this.
        $this->assertFalse($competitionRequest->fresh()->canMessage($applicant));

        $this->actingAs($organizer)
            ->post(route('competitions.requests.approve', [$competition, $competitionRequest]))
            ->assertRedirect(route('competitions.show', $competition));

        $competitionRequest->refresh();
        $this->assertSame('approved', $competitionRequest->status);
        $this->assertTrue($competitionRequest->canMessage($applicant));
        $this->assertTrue($competitionRequest->canMessage($organizer));

        // Approval unlocks the normal DM inbox, not a request-scoped thread.
        $this->actingAs($applicant)
            ->post(route('messages.store', $organizer), ['body' => 'What should I bring?'])
            ->assertRedirect(route('messages.show', $organizer));

        $this->assertDatabaseHas('direct_messages', [
            'sender_id' => $applicant->id,
            'body' => 'What should I bring?',
        ]);
    }

    public function test_group_chat_unlocks_once_two_applicants_are_approved(): void
    {
        $organizer = User::factory()->create();
        $competition = Competition::factory()->create([
            'organizer_id' => $organizer->id,
            'max_participants' => 5,
            'status' => 'open',
        ]);

        $first = User::factory()->create();
        $second = User::factory()->create();
        $this->actingAs($first)->post(route('competitions.join', $competition), ['message' => 'In']);
        $this->actingAs($second)->post(route('competitions.join', $competition), ['message' => 'In too']);

        $firstRequest = CompetitionRequest::where('user_id', $first->id)->firstOrFail();
        $secondRequest = CompetitionRequest::where('user_id', $second->id)->firstOrFail();

        // Only one approved so far: no group chat yet.
        $this->actingAs($organizer)->post(route('competitions.requests.approve', [$competition, $firstRequest]));
        $this->actingAs($first)
            ->post(route('competitions.group.reply', $competition), ['body' => 'Hello?'])
            ->assertForbidden();

        // Second approval brings the group to two — group chat unlocks.
        $this->actingAs($organizer)->post(route('competitions.requests.approve', [$competition, $secondRequest]));

        $this->actingAs($organizer)
            ->post(route('competitions.group.reply', $competition), ['body' => 'Welcome both!'])
            ->assertRedirect(route('competitions.show', $competition));

        $this->actingAs($first)
            ->post(route('competitions.group.reply', $competition), ['body' => 'Thanks!'])
            ->assertRedirect(route('competitions.show', $competition));

        $stranger = User::factory()->create();
        $this->actingAs($stranger)
            ->post(route('competitions.group.reply', $competition), ['body' => 'Can I join the chat?'])
            ->assertForbidden();

        $this->assertDatabaseHas('private_messages', [
            'repliable_type' => 'competition',
            'repliable_id' => $competition->id,
            'sender_id' => $organizer->id,
            'body' => 'Welcome both!',
        ]);
        $this->assertSame(2, $competition->groupMessages()->count());
    }
}
