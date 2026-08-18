<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\BloodResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BloodTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_blood_donation_flow_create_respond_and_consent(): void
    {
        $requester = User::factory()->create();

        $createResponse = $this->actingAs($requester)->post(route('blood.store'), [
            'blood_group' => 'O+',
            'reason' => 'Surgery scheduled next week.',
            'urgency' => 'High',
        ]);

        $bloodRequest = BloodRequest::firstOrFail();
        $createResponse->assertRedirect(route('blood.show', $bloodRequest));

        $donor = User::factory()->create();

        $respondResponse = $this->actingAs($donor)->post(route('blood.respond', $bloodRequest), [
            'message' => 'I can donate.',
        ]);

        $respondResponse->assertSessionHasNoErrors();

        $response = BloodResponse::where('blood_request_id', $bloodRequest->id)
            ->where('donor_id', $donor->id)
            ->firstOrFail();

        $this->assertFalse($response->contactIsRevealed());

        // Donor consents first — contact should still not be revealed.
        $this->actingAs($donor)->post(route('blood.consent', $response));
        $this->assertFalse($response->fresh()->contactIsRevealed());

        // Requester consents second — contact should now be revealed.
        $this->actingAs($requester)->post(route('blood.consent', $response));

        $response->refresh();
        $this->assertTrue($response->contactIsRevealed());
        $this->assertNotNull($response->contact_revealed_at);
    }

    public function test_donor_and_requester_can_privately_reply_but_others_cannot(): void
    {
        $requester = User::factory()->create();
        $bloodRequest = BloodRequest::factory()->create(['requester_id' => $requester->id]);

        $donor = User::factory()->create();
        $this->actingAs($donor)->post(route('blood.respond', $bloodRequest), [
            'message' => 'I can donate.',
        ]);

        $response = BloodResponse::where('blood_request_id', $bloodRequest->id)
            ->where('donor_id', $donor->id)
            ->firstOrFail();

        // Donor (response owner) can reply.
        $this->actingAs($donor)
            ->post(route('blood.responses.reply', $response), ['body' => 'What time works?'])
            ->assertRedirect(route('blood.show', $bloodRequest));

        // Requester (parent request owner) can reply.
        $this->actingAs($requester)
            ->post(route('blood.responses.reply', $response), ['body' => 'Tomorrow morning?'])
            ->assertRedirect(route('blood.show', $bloodRequest));

        $this->assertDatabaseHas('private_messages', [
            'repliable_type' => 'blood_response',
            'repliable_id' => $response->id,
            'sender_id' => $donor->id,
            'body' => 'What time works?',
        ]);
        $this->assertDatabaseHas('private_messages', [
            'repliable_type' => 'blood_response',
            'repliable_id' => $response->id,
            'sender_id' => $requester->id,
            'body' => 'Tomorrow morning?',
        ]);

        $messages = $response->fresh()->messages()->get();
        $this->assertCount(2, $messages);
        $this->assertSame('What time works?', $messages->first()->body);
        $this->assertSame('Tomorrow morning?', $messages->last()->body);

        // An unrelated third user cannot post into the thread.
        $stranger = User::factory()->create();
        $this->actingAs($stranger)
            ->post(route('blood.responses.reply', $response), ['body' => 'Let me in'])
            ->assertForbidden();
    }
}
