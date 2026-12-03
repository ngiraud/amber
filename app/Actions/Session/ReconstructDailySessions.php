<?php

declare(strict_types=1);

namespace App\Actions\Session;

use App\Actions\Action;
use App\Data\SessionData;
use App\Data\TimeRange;
use App\Enums\SessionReconstructMode;
use App\Enums\SessionSource;
use App\Models\ActivityEvent;
use App\Models\Project;
use App\Models\Session;
use App\Settings\ActivitySettings;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReconstructDailySessions extends Action
{
    public function __construct(
        private readonly CreateSession $createSession,
        private readonly FindSessionGaps $findSessionGaps,
        private readonly ActivitySettings $settings,
    ) {}

    /**
     * Runs in a transaction so that replaced sessions are restored if anything fails.
     *
     * @return Collection<int, Session>
     */
    public function handle(CarbonImmutable $date, ?Project $project = null, SessionReconstructMode $mode = SessionReconstructMode::Gaps): Collection
    {
        return DB::transaction(fn (): Collection => $this->reconstruct($date, $project, $mode), attempts: 3);
    }

    /**
     * @return Collection<int, Session>
     */
    private function reconstruct(CarbonImmutable $date, ?Project $project, SessionReconstructMode $mode): Collection
    {
        [$dayStart, $dayEnd] = LocalDate::bounds($date);

        if ($mode === SessionReconstructMode::Replace) {
            $this->clearAutoSessions($dayStart, $dayEnd, $project);
        }

        $events = ActivityEvent::query()
            ->whereBetween('occurred_at', [$dayStart, $dayEnd])
            ->whereNotNull('project_id')
            ->orderBy('occurred_at')
            ->when($project !== null, fn (Builder $q) => $q->where('project_id', $project->id))
            ->get();

        $projectIds = $events->pluck('project_id')->unique()->values();

        $projects = match (is_null($project)) {
            true => Project::whereIn('id', $projectIds)->get(),
            false => EloquentCollection::wrap([$project]),
        };

        $projects = $projects->keyBy('id');

        $generated = collect();

        foreach ($events->groupBy('project_id') as $projectId => $projectEvents) {
            $currentProject = $projects->get($projectId);

            if ($currentProject === null) {
                continue;
            }

            foreach ($this->detectBlocks($projectEvents) as [$blockStart, $lastEventAt, $blockEnd]) {
                // Other sessions keep their time, the block fills what is left around them.
                // A gap starting once activity is over would only contain the end padding.
                $gaps = $this->findSessionGaps
                    ->handle(new TimeRange($blockStart, $blockEnd), $currentProject)
                    ->reject(fn (TimeRange $gap): bool => $gap->startedAt->gt($blockStart) && $gap->startedAt->gte($lastEventAt));

                foreach ($gaps as $gap) {
                    $session = $this->createSession
                        ->auto()
                        ->handle($currentProject, new SessionData(startedAt: $gap->startedAt, endedAt: $gap->endedAt));

                    ActivityEvent::query()
                        ->where('project_id', $currentProject->id)
                        ->whereBetween('occurred_at', [$gap->startedAt, $gap->endedAt])
                        ->whereNull('session_id')
                        ->update(['session_id' => $session->id]);

                    $generated->push($session);
                }
            }
        }

        return $generated;
    }

    private function clearAutoSessions(CarbonImmutable $dayStart, CarbonImmutable $dayEnd, ?Project $project): void
    {
        $sessionIds = Session::query()
            ->where('source', SessionSource::Auto)
            ->whereBetween('started_at', [$dayStart, $dayEnd])
            ->when($project !== null, fn (Builder $q) => $q->where('project_id', $project->id))
            ->pluck('id');

        if ($sessionIds->isEmpty()) {
            return;
        }

        ActivityEvent::query()
            ->whereIn('session_id', $sessionIds)
            ->update(['session_id' => null]);

        Session::query()->whereIn('id', $sessionIds)->delete();
    }

    /**
     * Split a sorted collection of events into contiguous work blocks using gap analysis.
     *
     * @param  Collection<int, ActivityEvent>  $events
     * @return array<int, array{CarbonImmutable, CarbonImmutable, CarbonImmutable}> Start, last event and padded end of each block
     */
    private function detectBlocks(Collection $events): array
    {
        $blocks = [];
        $blockStart = null;
        $lastTime = null;

        foreach ($events as $event) {
            $time = CarbonImmutable::instance($event->occurred_at);

            if ($blockStart === null) {
                $blockStart = $time;
                $lastTime = $time;

                continue;
            }

            $gap = (int) $lastTime->diffInMinutes($time);

            if ($gap > $this->settings->idle_timeout_minutes) {
                $blocks[] = [$blockStart, $lastTime, $this->padBlockEnd($lastTime, $time)];
                $blockStart = $time;
            }

            $lastTime = $time;
        }

        if ($blockStart !== null) {
            $blocks[] = [$blockStart, $lastTime, $this->padBlockEnd($lastTime, CarbonImmutable::now())];
        }

        return $blocks;
    }

    /**
     * Pad the end of a block without running past the limit (next block or current time),
     * so that it never overlaps a session starting right after it.
     */
    private function padBlockEnd(CarbonImmutable $lastTime, CarbonImmutable $limit): CarbonImmutable
    {
        return $lastTime
            ->addMinutes($this->settings->block_end_padding_minutes)
            ->min($limit)
            ->max($lastTime);
    }
}
