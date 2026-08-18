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

    public function test_accepting_a_donor_offer_lets_both_sides_dm_each_other(): void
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

        // Before acceptance, canMessage() is false — the "Message" link/DM is gated on this.
        $this->assertFalse($response->fresh()->canMessage($donor));

        $this->actingAs($requester)
            ->post(route('blood.responses.accept', [$bloodRequest, $response]))
            ->assertRedirect(route('blood.show', $bloodRequest));

        $response->refresh();
        $this->assertSame('accepted', $response->status);
        $this->assertTrue($response->canMessage($donor));
        $this->assertTrue($response->canMessage($requester));

        // Acceptance unlocks the normal DM inbox, not a response-scoped thread.
        $this->actingAs($donor)
            ->post(route('messages.store', $requester), ['body' => 'What time works?'])
            ->assertRedirect(route('messages.show', $requester));

        $this->assertDatabaseHas('direct_messages', [
            'sender_id' => $donor->id,
            'body' => 'What time works?',
        ]);
    }

    public function test_only_the_requester_can_accept_or_decline_a_donor_offer(): void
    {
        $requester = User::factory()->create();
        $bloodRequest = BloodRequest::factory()->create(['requester_id' => $requester->id]);

        $donor = User::factory()->create();
        $this->actingAs($donor)->post(route('blood.respond', $bloodRequest), ['message' => 'I can donate.']);
        $response = BloodResponse::where('blood_request_id', $bloodRequest->id)
            ->where('donor_id', $donor->id)
            ->firstOrFail();

        $stranger = User::factory()->create();
        $this->actingAs($stranger)
            ->post(route('blood.responses.accept', [$bloodRequest, $response]))
            ->assertForbidden();

        $this->actingAs($requester)
            ->post(route('blood.responses.decline', [$bloodRequest, $response]))
            ->assertRedirect(route('blood.show', $bloodRequest));

        $this->assertSame('declined', $response->fresh()->status);
    }
}
