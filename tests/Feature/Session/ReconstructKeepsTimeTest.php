<?php

declare(strict_types=1);

use App\Actions\Session\CreateSession;
use App\Actions\Session\DeleteSession;
use App\Actions\Session\ReconstructDailySessions;
use App\Actions\Session\ReconstructSessionsFromDate;
use App\Enums\SessionReconstructMode;
use App\Models\ActivityEvent;
use App\Models\Project;
use App\Models\Session;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

pest()->group('actions', 'session');

beforeEach(function () {
    config(['app.display_timezone' => 'UTC']);
    $this->travelTo(CarbonImmutable::parse('2026-02-26 18:00:00'));
    $this->project = Project::factory()->create();
});

function recordActivity(Project $project, string $from, string $to): void
{
    $time = CarbonImmutable::parse($from);

    while ($time->lte(CarbonImmutable::parse($to))) {
        ActivityEvent::factory()->recycle($project)->create(['occurred_at' => $time]);
        $time = $time->addMinutes(5);
    }
}

/**
 * @return Collection<int, string>
 */
function loggedTimes(): Collection
{
    return Session::query()->orderBy('started_at')->get()
        ->map(fn (Session $session) => $session->started_at->format('H:i').'-'.$session->ended_at->format('H:i'));
}

it('keeps the time around a manual session logged beforehand', function (SessionReconstructMode $mode) {
    Session::factory()->for($this->project)->create(['started_at' => '2026-02-26 11:20:00', 'ended_at' => '2026-02-26 12:00:00']);
    recordActivity($this->project, '2026-02-26 10:30', '2026-02-26 12:30');

    ReconstructDailySessions::make()->handle(CarbonImmutable::parse('2026-02-26'), mode: $mode);

    expect(loggedTimes()->all())->toBe(['10:30-11:20', '11:20-12:00', '12:00-12:35']);
})->with(SessionReconstructMode::cases());

it('keeps the time tracked before a running session on every reconstruction', function () {
    recordActivity($this->project, '2026-02-26 10:30', '2026-02-26 12:30');
    $running = Session::factory()->for($this->project)->create(['started_at' => '2026-02-26 11:30:00']);

    foreach (range(1, 3) as $run) {
        ReconstructDailySessions::make()->handle(CarbonImmutable::parse('2026-02-26'), mode: SessionReconstructMode::Replace);
    }

    $auto = Session::query()->whereKeyNot($running->id)->sole();

    expect($auto->started_at->format('H:i'))->toBe('10:30')
        ->and($auto->ended_at->format('H:i'))->toBe('11:30');
});

it('gives the time back to the auto session once the manual one is deleted', function () {
    recordActivity($this->project, '2026-02-26 10:30', '2026-02-26 12:30');
    $manual = Session::factory()->for($this->project)->create(['started_at' => '2026-02-26 11:20:00', 'ended_at' => '2026-02-26 12:00:00']);
    $day = CarbonImmutable::parse('2026-02-26');

    ReconstructDailySessions::make()->handle($day, mode: SessionReconstructMode::Replace);
    DeleteSession::make()->handle($manual);
    ReconstructDailySessions::make()->handle($day, mode: SessionReconstructMode::Replace);

    expect(loggedTimes()->all())->toBe(['10:30-12:35']);
});

it('does not create a session from the end padding alone', function (string $manualEnd) {
    Session::factory()->for($this->project)->create(['started_at' => '2026-02-26 10:30:00', 'ended_at' => $manualEnd]);
    recordActivity($this->project, '2026-02-26 10:30', '2026-02-26 11:00');

    expect(ReconstructDailySessions::make()->handle(CarbonImmutable::parse('2026-02-26')))->toBeEmpty();
})->with([
    'ending after the last event' => '2026-02-26 11:02:00',
    'ending on the last event' => '2026-02-26 11:00:00',
]);

it('adds activity that continued after a previous reconstruction', function () {
    recordActivity($this->project, '2026-02-26 10:00', '2026-02-26 11:00');
    $this->travelTo(CarbonImmutable::parse('2026-02-26 11:01:00'));
    ReconstructDailySessions::make()->handle(CarbonImmutable::parse('2026-02-26'));

    recordActivity($this->project, '2026-02-26 11:05', '2026-02-26 12:30');
    $this->travelTo(CarbonImmutable::parse('2026-02-26 18:00:00'));
    ReconstructDailySessions::make()->handle(CarbonImmutable::parse('2026-02-26'));

    expect(loggedTimes()->all())->toBe(['10:00-11:01', '11:01-12:35']);
});

it('reconstructs activity running past midnight when the next day already has sessions', function () {
    recordActivity($this->project, '2026-02-25 23:00', '2026-02-25 23:58');
    ActivityEvent::factory()->recycle($this->project)->create(['occurred_at' => '2026-02-25 23:59:00']);
    recordActivity($this->project, '2026-02-26 00:01', '2026-02-26 00:31');

    $from = CarbonImmutable::parse('2026-02-25');
    ReconstructDailySessions::make()->handle(CarbonImmutable::parse('2026-02-26'));
    ReconstructSessionsFromDate::make()->handle($from, SessionReconstructMode::Replace);

    expect(Session::query()->sum('duration_minutes'))->toBeGreaterThanOrEqual(90);
});

it('restores the previous sessions when a replacement fails', function () {
    recordActivity($this->project, '2026-02-26 10:00', '2026-02-26 11:00');
    $day = CarbonImmutable::parse('2026-02-26');
    ReconstructDailySessions::make()->handle($day);

    $fake = CreateSession::fake();
    $fake->shouldReceive('auto')->andReturnSelf();
    $fake->shouldReceive('handle')->andThrow(new RuntimeException('Failure'));
    app()->forgetInstance(ReconstructDailySessions::class);

    expect(fn () => ReconstructDailySessions::make()->handle($day, mode: SessionReconstructMode::Replace))
        ->toThrow(RuntimeException::class)
        ->and(loggedTimes()->all())->toBe(['10:00-11:05']);
});
