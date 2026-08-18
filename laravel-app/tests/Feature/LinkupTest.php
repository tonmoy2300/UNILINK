<?php

namespace Tests\Feature;

use App\Models\LinkupRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinkupTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_linkup_flow_create_respond_and_close(): void
    {
        $requester = User::factory()->create();

        $createResponse = $this->actingAs($requester)->post(route('linkup.store'), [
            'title' => 'Study session',
            'description' => 'Anyone up for a group study session before the exam?',
            'category' => 'hangout',
            'location' => 'Library',
        ]);

        $linkup = LinkupRequest::firstOrFail();
        $createResponse->assertRedirect(route('linkup.show', $linkup));

        $responder = User::factory()->create();

        $respondResponse = $this->actingAs($responder)->post(route('linkup.respond', $linkup), [
            'response' => 'interested',
            'message' => 'Count me in!',
        ]);

        $respondResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('linkup_responses', [
            'linkup_request_id' => $linkup->id,
            'user_id' => $responder->id,
            'response' => 'interested',
        ]);

        $closeResponse = $this->actingAs($requester)->post(route('linkup.close', $linkup));

        $closeResponse->assertRedirect(route('linkup.index'));
        $this->assertSame('closed', $linkup->fresh()->status);
    }

    public function test_approving_a_response_lets_both_sides_dm_each_other(): void
    {
        $requester = User::factory()->create();
        $linkup = LinkupRequest::factory()->create(['user_id' => $requester->id]);

        $responder = User::factory()->create();
        $this->actingAs($responder)->post(route('linkup.respond', $linkup), [
            'response' => 'interested',
            'message' => 'Count me in!',
        ]);

        $response = $linkup->responses()->where('user_id', $responder->id)->firstOrFail();

        // Before approval, canMessage() is false — the "Message" link/DM is gated on this.
        $this->assertFalse($response->fresh()->canMessage($responder));

        $this->actingAs($requester)
            ->post(route('linkup.responses.approve', [$linkup, $response]))
            ->assertRedirect(route('linkup.show', $linkup));

        $response->refresh();
        $this->assertSame('approved', $response->status);
        $this->assertTrue($response->canMessage($responder));
        $this->assertTrue($response->canMessage($requester));

        // Approval unlocks the normal DM inbox, not a request-scoped thread.
        $this->actingAs($responder)
            ->post(route('messages.store', $requester), ['body' => 'When do we meet?'])
            ->assertRedirect(route('messages.show', $requester));

        $this->assertDatabaseHas('direct_messages', [
            'sender_id' => $responder->id,
            'body' => 'When do we meet?',
        ]);
    }

    public function test_only_the_request_owner_can_approve_or_reject_a_response(): void
    {
        $requester = User::factory()->create();
        $linkup = LinkupRequest::factory()->create(['user_id' => $requester->id]);

        $responder = User::factory()->create();
        $this->actingAs($responder)->post(route('linkup.respond', $linkup), ['response' => 'interested']);
        $response = $linkup->responses()->where('user_id', $responder->id)->firstOrFail();

        $stranger = User::factory()->create();
        $this->actingAs($stranger)
            ->post(route('linkup.responses.approve', [$linkup, $response]))
            ->assertForbidden();

        $this->actingAs($requester)
            ->post(route('linkup.responses.reject', [$linkup, $response]))
            ->assertRedirect(route('linkup.show', $linkup));

        $this->assertSame('rejected', $response->fresh()->status);
    }
}
