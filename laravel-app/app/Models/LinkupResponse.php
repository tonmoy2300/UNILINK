<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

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

    public function messages(): MorphMany
    {
        return $this->morphMany(PrivateMessage::class, 'repliable')->oldest();
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->id === $this->user_id || $user->id === $this->linkupRequest->user_id;
    }

    public function canMessage(User $user): bool
    {
        return $this->status === 'approved' && $this->isVisibleTo($user);
    }
}
