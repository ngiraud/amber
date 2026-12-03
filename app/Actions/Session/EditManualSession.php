<?php

declare(strict_types=1);

namespace App\Actions\Session;

use App\Actions\Action;
use App\Data\SessionData;
use App\Data\TimeRange;
use App\Exceptions\SessionNotEditableException;
use App\Exceptions\SessionOverlapException;
use App\Models\Project;
use App\Models\Session;
use App\Support\LocalDate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EditManualSession extends Action
{
    public function __construct(
        private readonly FindSessionGaps $findSessionGaps,
        private readonly CreateSession $createSession,
    ) {}

    /**
     * Edit a finished manual session, fitting it to the time available on the project like LogPastSession.
     * The session takes the first available part, additional sessions are created for the others.
     *
     * @return Collection<int, Session>
     */
    public function handle(Session $session, Project $project, TimeRange $range, ?string $description = null, ?string $notes = null): Collection
    {
        if (! $session->isEditable()) {
            throw new SessionNotEditableException;
        }

        $range = $this->restoreSeconds($range, $session->timeRange());

        return DB::transaction(function () use ($session, $project, $range, $description, $notes): Collection {
            $gaps = $this->findSessionGaps->handle($range, $project, $session);

            if ($gaps->isEmpty()) {
                throw new SessionOverlapException(
                    $project->sessions()
                        ->whereKeyNot($session->id)
                        ->where('started_at', '<', $range->endedAt)
                        ->latest('started_at')
                        ->firstOrFail()
                );
            }

            $firstGap = $gaps->shift();

            $session->update([
                'project_id' => $project->id,
                'date' => LocalDate::fromInstant($firstGap->startedAt),
                'started_at' => $firstGap->startedAt,
                'ended_at' => $firstGap->endedAt,
                'duration_minutes' => $firstGap->minutes(),
                'rounded_minutes' => $project->rounding->round($firstGap->minutes()),
                'description' => $description,
                'notes' => $notes,
            ]);

            return $gaps
                ->map(fn (TimeRange $gap): Session => $this->createSession->manual()->handle($project, new SessionData(
                    startedAt: $gap->startedAt,
                    endedAt: $gap->endedAt,
                    description: $description,
                    notes: $notes,
                )))
                ->prepend($session);
        });
    }

    /**
     * The form only has minute precision: keep the recorded seconds of the times left untouched.
     */
    private function restoreSeconds(TimeRange $range, TimeRange $original): TimeRange
    {
        return new TimeRange(
            $range->startedAt->isSameMinute($original->startedAt) ? $original->startedAt : $range->startedAt,
            $range->endedAt->isSameMinute($original->endedAt) ? $original->endedAt : $range->endedAt,
        );
    }
}
