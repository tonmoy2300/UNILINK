<?php

namespace App\Notifications;

use App\Models\BloodResponse;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BloodContactRevealed extends Notification
{
    use Queueable;

    public function __construct(private readonly BloodResponse $response)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => 'Contact details have been shared for your blood request match. Check the request page.',
            'url' => route('blood.show', $this->response->bloodRequest, absolute: false),
        ];
    }
}
