<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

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

    public function messages(): MorphMany
    {
        return $this->morphMany(PrivateMessage::class, 'repliable')->oldest();
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->id === $this->user_id || $user->id === $this->competition->organizer_id;
    }

    public function canMessage(User $user): bool
    {
        return $this->status === 'approved' && $this->isVisibleTo($user);
    }
}
