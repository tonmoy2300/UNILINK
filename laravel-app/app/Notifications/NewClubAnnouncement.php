<?php

namespace App\Notifications;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewClubAnnouncement extends Notification
{
    use Queueable;

    public function __construct(private readonly Post $post)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => "New announcement in \"{$this->post->club->name}\": ".\Illuminate\Support\Str::limit($this->post->content, 80),
            'url' => route('clubs.show', $this->post->club, absolute: false),
        ];
    }
}
