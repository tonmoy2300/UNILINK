<?php

namespace App\Notifications;

use App\Models\BloodResponse;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BloodResponseDecided extends Notification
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
        $bloodRequest = $this->response->bloodRequest;

        return [
            'message' => $this->response->status === 'accepted'
                ? "Your offer to help with a {$bloodRequest->blood_group} blood request was accepted. You can now message the requester."
                : "Your offer to help with a {$bloodRequest->blood_group} blood request was declined.",
            'url' => route('blood.show', $bloodRequest, absolute: false),
        ];
    }
}
