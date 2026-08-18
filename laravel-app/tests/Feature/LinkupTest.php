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

    public function test_response_owner_and_request_owner_can_privately_reply_but_others_cannot(): void
    {
        $requester = User::factory()->create();
        $linkup = LinkupRequest::factory()->create(['user_id' => $requester->id]);

        $responder = User::factory()->create();
        $this->actingAs($responder)->post(route('linkup.respond', $linkup), [
            'response' => 'interested',
            'message' => 'Count me in!',
        ]);

        $response = $linkup->responses()->where('user_id', $responder->id)->firstOrFail();

        // Messaging is locked until the request owner approves the response.
        $this->actingAs($responder)
            ->post(route('linkup.responses.reply', $response), ['body' => 'Too early'])
            ->assertForbidden();

        $this->actingAs($requester)
            ->post(route('linkup.responses.approve', [$linkup, $response]))
            ->assertRedirect(route('linkup.show', $linkup));

        $this->assertSame('approved', $response->fresh()->status);

        // Response owner can reply.
        $this->actingAs($responder)
            ->post(route('linkup.responses.reply', $response), ['body' => 'When do we meet?'])
            ->assertRedirect(route('linkup.show', $linkup));

        // Parent request owner can reply.
        $this->actingAs($requester)
            ->post(route('linkup.responses.reply', $response), ['body' => 'How about 6pm?'])
            ->assertRedirect(route('linkup.show', $linkup));

        $this->assertDatabaseHas('private_messages', [
            'repliable_type' => 'linkup_response',
            'repliable_id' => $response->id,
            'sender_id' => $responder->id,
            'body' => 'When do we meet?',
        ]);
        $this->assertDatabaseHas('private_messages', [
            'repliable_type' => 'linkup_response',
            'repliable_id' => $response->id,
            'sender_id' => $requester->id,
            'body' => 'How about 6pm?',
        ]);

        $messages = $response->fresh()->messages()->get();
        $this->assertCount(2, $messages);
        $this->assertSame('When do we meet?', $messages->first()->body);
        $this->assertSame('How about 6pm?', $messages->last()->body);

        // An unrelated third user cannot post into the thread.
        $stranger = User::factory()->create();
        $this->actingAs($stranger)
            ->post(route('linkup.responses.reply', $response), ['body' => 'Let me in'])
            ->assertForbidden();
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
