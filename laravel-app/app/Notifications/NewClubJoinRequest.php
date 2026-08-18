<?php

namespace App\Notifications;

use App\Models\ClubMember;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewClubJoinRequest extends Notification
{
    use Queueable;

    public function __construct(private readonly ClubMember $membership)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $club = $this->membership->club;

        return [
            'message' => "{$this->membership->user->name} requested to join \"{$club->name}\".",
            'url' => route('clubs.show', $club, absolute: false),
        ];
    }
}
