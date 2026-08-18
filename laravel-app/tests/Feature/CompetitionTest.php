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
}
