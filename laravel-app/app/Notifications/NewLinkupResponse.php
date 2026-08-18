<?php

namespace App\Notifications;

use App\Models\LinkupResponse;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewLinkupResponse extends Notification
{
    use Queueable;

    public function __construct(private readonly LinkupResponse $response)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $request = $this->response->linkupRequest;

        return [
            'message' => "{$this->response->user->name} responded to your LinkUp post \"{$request->title}\".",
            'url' => route('linkup.show', $request, absolute: false),
        ];
    }
}
