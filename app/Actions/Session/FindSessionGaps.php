<?php

declare(strict_types=1);

namespace App\Actions\Session;

use App\Actions\Action;
use App\Data\TimeRange;
use App\Models\Project;
use App\Models\Session;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FindSessionGaps extends Action
{
    /**
     * Find the parts of a time range not covered by any session, optionally of a single project
     * and ignoring a given session (e.g. the one being edited).
     *
     * Gaps are contiguous with the surrounding sessions so that no time is lost between them.
     *
     * @return Collection<int, TimeRange>
     */
    public function handle(TimeRange $range, ?Project $project = null, ?Session $except = null): Collection
    {
        $sessions = Session::query()
            ->when($project !== null, fn (Builder $query) => $query->where('project_id', $project->id))
            ->when($except !== null, fn (Builder $query) => $query->whereKeyNot($except->id))
            ->where('started_at', '<', $range->endedAt)
            ->where(fn (Builder $query) => $query->whereNull('ended_at')->orWhere('ended_at', '>', $range->startedAt))
            ->orderBy('started_at')
            ->get(['id', 'started_at', 'ended_at']);

        $gaps = collect();
        $cursor = $range->startedAt;

        foreach ($sessions as $session) {
            $gaps->push(new TimeRange($cursor, CarbonImmutable::instance($session->started_at)));

            // A running session covers everything that follows
            if ($session->ended_at === null) {
                $cursor = $range->endedAt;

                break;
            }

            $cursor = $cursor->max(CarbonImmutable::instance($session->ended_at));
        }

        return $gaps
            ->push(new TimeRange($cursor, $range->endedAt))
            ->filter(fn (TimeRange $gap): bool => $gap->minutes() >= 1)
            ->values();
    }
}
