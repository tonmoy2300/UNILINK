<?php

namespace App\Notifications;

use App\Models\LinkupResponse;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LinkupResponseDecided extends Notification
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
            'message' => $this->response->status === 'approved'
                ? "Your response to \"{$request->title}\" was approved. You can now message the organizer."
                : "Your response to \"{$request->title}\" was declined.",
            'url' => route('linkup.show', $request, absolute: false),
        ];
    }
}
