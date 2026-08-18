<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Competition extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'organizer_id',
        'date',
        'max_participants',
        'prize_pool',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(CompetitionRequest::class);
    }

    public function approvedRequests(): HasMany
    {
        return $this->requests()->where('status', 'approved');
    }

    /**
     * The shared group chat for the organizer and every approved participant.
     * Only meaningful once at least two people have been approved.
     */
    public function groupMessages(): MorphMany
    {
        return $this->morphMany(PrivateMessage::class, 'repliable')->oldest();
    }

    public function hasGroupChat(): bool
    {
        return $this->approvedRequests()->count() >= 2;
    }

    public function isGroupChatVisibleTo(User $user): bool
    {
        if (! $this->hasGroupChat()) {
            return false;
        }

        return $user->id === $this->organizer_id
            || $this->approvedRequests()->where('user_id', $user->id)->exists();
    }
}
