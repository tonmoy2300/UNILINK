<?php

namespace App\Notifications;

use App\Models\DirectMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewDirectMessage extends Notification
{
    use Queueable;

    public function __construct(private readonly DirectMessage $message)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => "{$this->message->sender->name} sent you a message.",
            'url' => route('messages.show', $this->message->sender, absolute: false),
        ];
    }
}
