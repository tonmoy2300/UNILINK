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
}
