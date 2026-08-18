<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionRequest extends Model
{
    protected $fillable = [
        'competition_id',
        'user_id',
        'message',
        'status',
    ];

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Once approved, the applicant and organizer talk via the normal
     * direct-message inbox rather than a thread scoped to this request —
     * this just decides whether that DM link should show. The competition
     * as a whole still has its own group chat (see Competition::groupMessages())
     * for once 2+ applicants are approved, since a DM is only ever 1-on-1.
     */
    public function canMessage(User $user): bool
    {
        return $this->status === 'approved'
            && ($user->id === $this->user_id || $user->id === $this->competition->organizer_id);
    }
}
