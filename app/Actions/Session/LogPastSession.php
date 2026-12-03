<?php

declare(strict_types=1);

namespace App\Actions\Session;

use App\Actions\Action;
use App\Data\SessionData;
use App\Data\TimeRange;
use App\Exceptions\SessionOverlapException;
use App\Models\Project;
use App\Models\Session;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LogPastSession extends Action
{
    public function __construct(
        private readonly FindSessionGaps $findSessionGaps,
        private readonly CreateSession $createSession,
    ) {}

    /**
     * Log time on a project, keeping only the parts not already covered by its other sessions.
     * One session is created per available part.
     *
     * @return Collection<int, Session>
     */
    public function handle(Project $project, TimeRange $range, ?string $description = null, ?string $notes = null): Collection
    {
        return DB::transaction(function () use ($project, $range, $description, $notes): Collection {
            $gaps = $this->findSessionGaps->handle($range, $project);

            if ($gaps->isEmpty()) {
                throw new SessionOverlapException(
                    $project->sessions()->where('started_at', '<', $range->endedAt)->latest('started_at')->firstOrFail()
                );
            }

            return $gaps->map(fn (TimeRange $gap): Session => $this->createSession->manual()->handle($project, new SessionData(
                startedAt: $gap->startedAt,
                endedAt: $gap->endedAt,
                description: $description,
                notes: $notes,
            )));
        });
    }
}
