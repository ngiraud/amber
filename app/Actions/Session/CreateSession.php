<?php

declare(strict_types=1);

namespace App\Actions\Session;

use App\Actions\Action;
use App\Data\SessionData;
use App\Enums\SessionSource;
use App\Exceptions\SessionOverlapException;
use App\Models\Project;
use App\Models\Session;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;

class CreateSession extends Action
{
    protected SessionSource $source = SessionSource::Manual;

    public function handle(Project $project, SessionData $data): Session
    {
        $startedAt = $data->startedAt ?? CarbonImmutable::now();

        if ($data->endedAt !== null) {
            $conflict = Session::findOverlapping($project->id, $startedAt, $data->endedAt);

            if ($conflict !== null) {
                throw new SessionOverlapException($conflict);
            }
        }

        return $project->sessions()->create([
            'started_at' => $startedAt,
            'source' => $this->source,
            'description' => $data->description,
            'notes' => $data->notes,
            'is_validated' => false,

            ...$data->endedAt !== null ? [
                'ended_at' => $data->endedAt,
                'duration_minutes' => $durationMinutes = (int) $startedAt->diffInMinutes($data->endedAt),
                'rounded_minutes' => $project->rounding->round($durationMinutes),
                'date' => LocalDate::fromInstant($startedAt),
                'is_validated' => true,
            ] : [],
        ]);
    }

    public function manual(): static
    {
        $this->source = SessionSource::Manual;

        return $this;
    }

    public function auto(): static
    {
        $this->source = SessionSource::Auto;

        return $this;
    }
}
