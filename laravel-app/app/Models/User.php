<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'phone',
    'bio',
    'department',
    'batch_year',
    'gender',
    'blood_group',
    'profile_photo_path',
    'provider',
    'provider_id',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'batch_year' => 'integer',
            'last_login' => 'datetime',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(Interest::class);
    }

    public function clubMemberships(): HasMany
    {
        return $this->hasMany(ClubMember::class);
    }

    public function clubAdminRoles(): HasMany
    {
        return $this->hasMany(ClubAdmin::class);
    }

    public function clubs(): BelongsToMany
    {
        return $this->belongsToMany(Club::class, 'club_members')
            ->wherePivot('status', 'approved')
            ->withPivot('status')
            ->withTimestamps();
    }

    public function linkupRequests(): HasMany
    {
        return $this->hasMany(LinkupRequest::class);
    }

    public function linkupResponses(): HasMany
    {
        return $this->hasMany(LinkupResponse::class);
    }

    public function bloodRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class, 'requester_id');
    }

    public function bloodResponses(): HasMany
    {
        return $this->hasMany(BloodResponse::class, 'donor_id');
    }

    public function reportsFiled(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function conversations(): Builder
    {
        return Conversation::query()
            ->where('user_one_id', $this->id)
            ->orWhere('user_two_id', $this->id);
    }

    public function unreadMessagesCount(): int
    {
        return DirectMessage::whereIn('conversation_id', $this->conversations()->pluck('id'))
            ->where('sender_id', '!=', $this->id)
            ->whereNull('read_at')
            ->count();
    }

    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->profile_photo_path
            ? Storage::disk('public')->url($this->profile_photo_path)
            : 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&background=2b3a4f&color=e8cd8e');
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function isAdminOf(Club $club): bool
    {
        return $this->clubAdminRoles()->where('club_id', $club->id)->exists();
    }
}
