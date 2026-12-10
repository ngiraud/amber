<?php

declare(strict_types=1);

namespace App\ViewModels;

use App\Models\Session;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;

class TimelineIndexViewModel implements ProvidesInertiaProperties
{
    public function toInertiaProperties(RenderContext $context): array
    {
        $year = $context->request->integer('year', LocalDate::today()->year);
        $month = $context->request->integer('month', LocalDate::today()->month);

        $startOfMonth = CarbonImmutable::create($year, $month, 1)->startOfMonth();
        $endOfMonth = $startOfMonth->endOfMonth();

        $startOfFirstWeek = $startOfMonth->startOfWeek(CarbonInterface::MONDAY);
        $endOfLastWeek = $endOfMonth->endOfWeek(CarbonInterface::SUNDAY);

        $calendarSessions = Session::query()
            ->with('project')
            ->whereNotNull('ended_at')
            ->whereDate('date', '>=', $startOfFirstWeek->toDateString())
            ->whereDate('date', '<=', $endOfLastWeek->toDateString())
            ->get();

        $monthSessions = $calendarSessions->filter(
            fn (Session $session): bool => $session->date?->month === $month && $session->date->year === $year,
        )->values();

        return [
            'year' => $year,
            'month' => $month,
            'days' => $this->buildDays($calendarSessions, $startOfFirstWeek, $endOfLastWeek, $month),
            'stats' => $this->buildMonthStats($monthSessions, $year, $month),
            'weeks' => $this->buildWeekBreakdown($calendarSessions, $startOfFirstWeek, $endOfLastWeek),
        ];
    }

    /**
     * Every day of the calendar grid, the days of the neighbouring months included, so that each row shows the detail of its week total.
     *
     * @param  Collection<int, Session>  $sessions
     * @return array<int, array{date: string, in_month: bool, total_minutes: int, projects: array<int, mixed>}>
     */
    private function buildDays(Collection $sessions, CarbonImmutable $startOfFirstWeek, CarbonImmutable $endOfLastWeek, int $month): array
    {
        $sessionsByDate = $sessions->groupBy(fn (Session $s) => $s->date?->toDateString());

        $days = collect();
        $current = $startOfFirstWeek;

        while ($current->lte($endOfLastWeek)) {
            $daySessions = $sessionsByDate->get($current->toDateString(), collect());

            $days->push([
                'date' => $current->toDateString(),
                'in_month' => $current->month === $month,
                'total_minutes' => $daySessions->sum('rounded_minutes'),
                'projects' => $daySessions
                    ->groupBy('project_id')
                    ->map(fn (Collection $group) => [
                        'id' => $group->first()->project_id,
                        'name' => $group->first()->project?->name,
                        'color' => $group->first()->project?->color,
                        'minutes' => $group->sum('rounded_minutes'),
                    ])
                    ->values(),
            ]);

            $current = $current->addDay();
        }

        return $days->all();
    }

    /**
     * @param  Collection<int, Session>  $sessions
     * @return array{month_total_minutes: int, month_worked_days: int, month_avg_minutes_per_day: int, month_avg_minutes_per_week: int, current_week_total_minutes: int|null, month_project_breakdown: array<int, mixed>}
     */
    private function buildMonthStats(Collection $sessions, int $year, int $month): array
    {
        $total = (int) $sessions->sum('rounded_minutes');
        $workedDays = $sessions->groupBy(fn (Session $s) => $s->date?->toDateString())->count();
        $workedWeeks = $sessions->groupBy(fn (Session $s) => $s->date?->startOfWeek()->toDateString())->count();

        $today = LocalDate::today();
        $isCurrentMonth = $today->year === $year && $today->month === $month;

        $currentWeekTotal = $isCurrentMonth
            ? $sessions->whereBetween('date', [$today->startOfWeek(), $today->endOfWeek()])->sum('rounded_minutes')
            : null;

        return [
            'month_total_minutes' => $total,
            'month_worked_days' => $workedDays,
            'month_avg_minutes_per_day' => $workedDays > 0 ? (int) round($total / $workedDays) : 0,
            'month_avg_minutes_per_week' => $workedWeeks > 0 ? (int) round($total / $workedWeeks) : 0,
            'current_week_total_minutes' => $currentWeekTotal,
            'month_project_breakdown' => $this->buildProjectBreakdown($sessions, $total),
        ];
    }

    /**
     * Whole Monday-to-Sunday weeks, including the days of the neighbouring months, so that a week total matches its calendar row.
     *
     * @param  Collection<int, Session>  $sessions
     * @return array<int, array{label: string, start_date: string, end_date: string, total_minutes: int, worked_days: int, avg_minutes_per_day: int, project_breakdown: array<int, mixed>}>
     */
    private function buildWeekBreakdown(Collection $sessions, CarbonImmutable $startOfFirstWeek, CarbonImmutable $endOfLastWeek): array
    {
        $sessionsByWeek = $sessions->groupBy(fn (Session $s) => $s->date?->startOfWeek(CarbonInterface::MONDAY)->toDateString());
        $today = LocalDate::today();
        $weeks = [];
        $weekIndex = 1;

        for ($weekStart = $startOfFirstWeek; $weekStart->lte($endOfLastWeek) && $weekStart->lte($today); $weekStart = $weekStart->addWeek()) {
            $weekSessions = $sessionsByWeek->get($weekStart->toDateString(), collect());
            $total = (int) $weekSessions->sum('rounded_minutes');
            $workedDays = $weekSessions->groupBy(fn (Session $s) => $s->date?->toDateString())->count();

            if ($total > 0) {
                $weeks[] = [
                    'label' => 'Week '.$weekIndex,
                    'start_date' => $weekStart->toDateString(),
                    'end_date' => $weekStart->endOfWeek(CarbonInterface::SUNDAY)->toDateString(),
                    'total_minutes' => $total,
                    'worked_days' => $workedDays,
                    'avg_minutes_per_day' => $workedDays > 0 ? (int) round($total / $workedDays) : 0,
                    'project_breakdown' => $this->buildProjectBreakdown($weekSessions->values(), $total),
                ];
            }

            $weekIndex++;
        }

        return $weeks;
    }

    /**
     * @param  Collection<int, Session>  $sessions
     * @return array<int, array{id: string|null, name: string|null, color: string|null, minutes: int, percentage: float}>
     */
    private function buildProjectBreakdown(Collection $sessions, int $totalMinutes): array
    {
        if ($totalMinutes === 0) {
            return [];
        }

        return $sessions
            ->groupBy('project_id')
            ->map(function (Collection $group) use ($totalMinutes): array {
                /** @var Session $firstSession */
                $firstSession = $group->first();

                $minutes = (int) $group->sum('rounded_minutes');

                return [
                    'id' => $firstSession->project_id,
                    'name' => $firstSession->project?->name,
                    'color' => $firstSession->project?->color,
                    'minutes' => $minutes,
                    'percentage' => round($minutes / $totalMinutes * 100, 1),
                ];
            })
            ->sortByDesc('minutes')
            ->values()
            ->all();
    }
}
