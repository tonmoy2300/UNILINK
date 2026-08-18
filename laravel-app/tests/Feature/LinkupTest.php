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
}
