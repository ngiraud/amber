<?php

declare(strict_types=1);

namespace App\Actions\Session;

use App\Actions\Action;
use App\Data\TimeRange;
use App\Models\Session;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FindDailySessionGaps extends Action
{
    private const int MIN_GAP_MINUTES = 5;

    public function __construct(private readonly FindSessionGaps $findSessionGaps) {}

    /**
     * Find untracked time after the first session of a day, all projects combined,
     * until its last session or until now for the current day.
     *
     * @return Collection<int, TimeRange>
     */
    public function handle(CarbonImmutable $date, ?Session $except = null): Collection
    {
        [$dayStart, $dayEnd] = LocalDate::bounds($date);

        $sessions = Session::query()
            ->when($except !== null, fn (Builder $query) => $query->whereKeyNot($except->id))
            ->where('started_at', '<', $dayEnd)
            ->where(fn (Builder $query) => $query->whereNull('ended_at')->orWhere('ended_at', '>', $dayStart))
            ->get(['id', 'started_at', 'ended_at']);

        if ($sessions->isEmpty()) {
            return collect();
        }

        $now = CarbonImmutable::now()->startOfMinute();

        $end = $date->isSameDay(LocalDate::today())
            ? $now
            : CarbonImmutable::instance($sessions->max(fn (Session $session) => $session->ended_at ?? $now))->min($dayEnd);

        $range = new TimeRange(
            CarbonImmutable::instance($sessions->min('started_at'))->max($dayStart),
            $end,
        );

        return $this->findSessionGaps
            ->handle($range, except: $except)
            ->filter(fn (TimeRange $gap): bool => $gap->minutes() >= self::MIN_GAP_MINUTES)
            ->values();
    }
}
