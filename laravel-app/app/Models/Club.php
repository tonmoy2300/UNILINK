<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Club extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'category',
        'cover_image',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ClubMember::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'club_members')
            ->wherePivot('status', 'approved')
            ->withPivot('status')
            ->withTimestamps();
    }

    public function pendingRequests(): HasMany
    {
        return $this->memberships()->where('status', 'pending');
    }

    public function admins(): HasMany
    {
        return $this->hasMany(ClubAdmin::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ClubEvent::class);
    }

    public function isAdministeredBy(User $user): bool
    {
        return $this->admins()->where('user_id', $user->id)->exists();
    }
}
