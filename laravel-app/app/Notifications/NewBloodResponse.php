<?php

namespace App\Notifications;

use App\Models\BloodResponse;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewBloodResponse extends Notification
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
            'message' => "{$this->response->donor->name} offered to help with your {$this->response->bloodRequest->blood_group} blood request.",
            'url' => route('blood.show', $this->response->bloodRequest, absolute: false),
        ];
    }
}
