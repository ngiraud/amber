<?php

declare(strict_types=1);

use App\Actions\Session\DeleteSession;
use App\Actions\Session\FindDailySessionGaps;
use App\Actions\Session\LogPastSession;
use App\Data\TimeRange;
use App\Exceptions\SessionOverlapException;
use App\Models\Project;
use App\Models\Session;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

pest()->group('session');

beforeEach(function () {
    config(['app.display_timezone' => 'UTC']);
    $this->travelTo(CarbonImmutable::parse('2026-02-26 17:00:00'));

    $this->project = Project::factory()->create();

    foreach ([['10:15', '11:15'], ['12:15', '13:15']] as [$start, $end]) {
        Session::factory()->auto()->for($this->project)->create([
            'started_at' => "2026-02-26 {$start}",
            'ended_at' => "2026-02-26 {$end}",
        ]);
    }
});

function timeRange(string $start, string $end): TimeRange
{
    return new TimeRange(CarbonImmutable::parse("2026-02-26 {$start}"), CarbonImmutable::parse("2026-02-26 {$end}"));
}

/**
 * @param  Collection<int, TimeRange>  $ranges
 * @return array<int, string>
 */
function formatRanges(Collection $ranges): array
{
    return $ranges->map(fn (TimeRange $range) => $range->startedAt->format('H:i').'-'.$range->endedAt->format('H:i'))->all();
}

describe('LogPastSession action', function () {
    it('keeps only the time available on the project', function (string $start, string $end, array $expected) {
        $sessions = LogPastSession::make()->handle($this->project, timeRange($start, $end), 'Meeting');

        expect(formatRanges($sessions->map->timeRange()))->toBe($expected)
            ->and($sessions->pluck('description')->unique()->all())->toBe(['Meeting']);
    })->with([
        'no overlap' => ['14:00', '15:00', ['14:00-15:00']],
        'touching both sessions' => ['11:15', '12:15', ['11:15-12:15']],
        'overlapping both sessions' => ['11:00', '12:20', ['11:15-12:15']],
        'overlapping the start' => ['10:00', '10:30', ['10:00-10:15']],
        'around both sessions' => ['10:00', '14:00', ['10:00-10:15', '11:15-12:15', '13:15-14:00']],
    ]);

    it('is contiguous to the second with a timed session', function () {
        Session::factory()->for($this->project)->create(['started_at' => '2026-02-26 14:00:00', 'ended_at' => '2026-02-26 15:00:34']);

        $session = LogPastSession::make()->handle($this->project, timeRange('15:00', '16:00'))->sole();

        expect($session->started_at->format('H:i:s'))->toBe('15:00:34');
    });

    it('does not trim around sessions of other projects', function () {
        $sessions = LogPastSession::make()->handle(Project::factory()->create(), timeRange('11:00', '12:20'));

        expect(formatRanges($sessions->map->timeRange()))->toBe(['11:00-12:20']);
    });

    it('stops before the running session', function () {
        Session::factory()->for($this->project)->create(['started_at' => '2026-02-26 16:00:00']);

        $sessions = LogPastSession::make()->handle($this->project, timeRange('15:30', '16:30'));

        expect(formatRanges($sessions->map->timeRange()))->toBe(['15:30-16:00']);
    });

    it('never modifies existing sessions, so deleting the new one leaves them intact', function () {
        $before = Session::query()->orderBy('id')->get()->toArray();

        $sessions = LogPastSession::make()->handle($this->project, timeRange('11:00', '12:20'));
        DeleteSession::make()->handle($sessions->first());

        expect(Session::query()->orderBy('id')->get()->toArray())->toBe($before);
    });

    it('throws when no time is available', function () {
        expect(fn () => LogPastSession::make()->handle($this->project, timeRange('10:20', '11:00')))
            ->toThrow(SessionOverlapException::class);
    });
})->group('actions');

describe('FindDailySessionGaps action', function () {
    it('finds gaps between sessions and until now for the current day', function () {
        expect(formatRanges(FindDailySessionGaps::make()->handle(CarbonImmutable::parse('2026-02-26'))))
            ->toBe(['11:15-12:15', '13:15-17:00']);
    });

    it('stops at the last session for a past day', function () {
        $this->travelTo(CarbonImmutable::parse('2026-02-27 17:00:00'));

        expect(formatRanges(FindDailySessionGaps::make()->handle(CarbonImmutable::parse('2026-02-26'))))
            ->toBe(['11:15-12:15']);
    });

    it('considers sessions of every project and ignores very short gaps', function () {
        Session::factory()->create(['started_at' => '2026-02-26 11:18:00', 'ended_at' => '2026-02-26 12:00:00']);
        Session::factory()->create(['started_at' => '2026-02-26 14:00:00']);

        expect(formatRanges(FindDailySessionGaps::make()->handle(CarbonImmutable::parse('2026-02-26'))))
            ->toBe(['12:00-12:15', '13:15-14:00']);
    });

    it('returns nothing for a day without sessions', function () {
        expect(FindDailySessionGaps::make()->handle(CarbonImmutable::parse('2026-02-25')))->toBeEmpty();
    });
})->group('actions');

describe('session controllers', function () {
    it('tells the user when the session was adjusted', function () {
        app()->setLocale('fr');

        $this->post(route('sessions.store'), [
            'project_id' => $this->project->id,
            'started_at' => '2026-02-26T11:00',
            'ended_at' => '2026-02-26T12:20',
        ])->assertInertiaFlash('success', 'Session ajustée au temps disponible : 11:15 → 12:15');
    });

    it('requires both times', function () {
        $this->post(route('sessions.store'), ['project_id' => $this->project->id])
            ->assertInvalid(['started_at', 'ended_at']);
    });

    it('lists the gaps of a day', function () {
        $this->getJson(route('sessions.gaps', ['date' => '2026-02-26']))
            ->assertOk()
            ->assertJsonCount(2, 'gaps')
            ->assertJsonPath('gaps.0', [
                'started_at' => '2026-02-26T11:15:00+00:00',
                'ended_at' => '2026-02-26T12:15:00+00:00',
                'minutes' => 60,
            ]);
    });

    it('requires a valid date to list gaps', function () {
        $this->getJson(route('sessions.gaps', ['date' => 'nope']))->assertInvalid(['date']);
    });
})->group('controllers');
