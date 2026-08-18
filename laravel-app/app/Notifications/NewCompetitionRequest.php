<?php

namespace App\Notifications;

use App\Models\CompetitionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewCompetitionRequest extends Notification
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
            'message' => "{$this->competitionRequest->user->name} applied to \"{$competition->name}\".",
            'url' => route('competitions.show', $competition, absolute: false),
        ];
    }
}
