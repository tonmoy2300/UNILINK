<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinkupResponse extends Model
{
    protected $fillable = [
        'linkup_request_id',
        'user_id',
        'response',
        'message',
        'status',
    ];

    public function linkupRequest(): BelongsTo
    {
        return $this->belongsTo(LinkupRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Once approved, the two people talk via the normal direct-message
     * inbox (Conversation/DirectMessage) rather than a thread scoped to
     * this response — this just decides whether that DM link should show.
     */
    public function canMessage(User $user): bool
    {
        return $this->status === 'approved'
            && ($user->id === $this->user_id || $user->id === $this->linkupRequest->user_id);
    }
}
