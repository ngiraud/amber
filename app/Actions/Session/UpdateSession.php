<?php

declare(strict_types=1);

namespace App\Actions\Session;

use App\Actions\Action;
use App\Data\SessionData;
use App\Exceptions\SessionOverlapException;
use App\Models\Session;
use App\Support\LocalDate;

class UpdateSession extends Action
{
    public function handle(Session $session, SessionData $data): Session
    {
        $startedAt = $data->startedAt ?? $session->started_at;
        $endedAt = $data->endedAt ?? $session->ended_at;

        // Stopping a running session must always succeed, so only actual time edits are checked.
        $isTimeEdit = $data->startedAt !== null || ($data->endedAt !== null && ! $session->isActive());

        if ($isTimeEdit) {
            $conflict = Session::findOverlapping($session->project_id, $startedAt, $endedAt, $session);

            if ($conflict !== null) {
                throw new SessionOverlapException($conflict);
            }
        }

        $session->update([
            'started_at' => $startedAt,
            'date' => LocalDate::fromInstant($startedAt),
            'description' => $data->description ?? $session->description,
            'notes' => $data->notes ?? $session->notes,

            ...$endedAt !== null ? [
                'ended_at' => $endedAt,
                'duration_minutes' => $durationMinutes = (int) $startedAt->diffInMinutes($endedAt),
                'rounded_minutes' => $session->project->rounding->round($durationMinutes),
            ] : [],
        ]);

        return $session->fresh();
    }
}
