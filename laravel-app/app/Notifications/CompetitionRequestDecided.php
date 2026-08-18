<?php

namespace App\Notifications;

use App\Models\CompetitionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CompetitionRequestDecided extends Notification
{
    use Queueable;

    public function __construct(private readonly CompetitionRequest $competitionRequest)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $competition = $this->competitionRequest->competition;

        return [
            'message' => $this->competitionRequest->status === 'approved'
                ? "You've been approved for \"{$competition->name}\"."
                : "Your application for \"{$competition->name}\" was declined.",
            'url' => route('competitions.show', $competition, absolute: false),
        ];
    }
}
