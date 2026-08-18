<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodResponse extends Model
{
    protected $fillable = [
        'blood_request_id',
        'donor_id',
        'message',
        'status',
        'donor_consent',
        'requester_consent',
        'contact_revealed_at',
    ];

    protected function casts(): array
    {
        return [
            'donor_consent' => 'boolean',
            'requester_consent' => 'boolean',
            'contact_revealed_at' => 'datetime',
        ];
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    /**
     * Contact details may only be shown once both the donor and the
     * requester have explicitly opted in.
     */
    public function contactIsRevealed(): bool
    {
        return $this->donor_consent && $this->requester_consent;
    }

    /**
     * Once the requester accepts this donor's offer, the two talk via the
     * normal direct-message inbox rather than a thread scoped to this
     * response.
     */
    public function canMessage(User $user): bool
    {
        return $this->status === 'accepted'
            && ($user->id === $this->donor_id || $user->id === $this->bloodRequest->requester_id);
    }

    public function markConsentGiven(User $actingUser): void
    {
        if ($actingUser->id === $this->donor_id) {
            $this->donor_consent = true;
        }

        if ($actingUser->id === $this->bloodRequest->requester_id) {
            $this->requester_consent = true;
        }

        if ($this->donor_consent && $this->requester_consent && ! $this->contact_revealed_at) {
            $this->contact_revealed_at = now();
        }

        $this->save();
    }
}
