<?php

declare(strict_types=1);

use App\Actions\Session\CreateSession;
use App\Actions\Session\ReconstructDailySessions;
use App\Actions\Session\UpdateSession;
use App\Data\SessionData;
use App\Enums\SessionReconstructMode;
use App\Jobs\GenerateActivityReportJob;
use App\Models\ActivityEvent;
use App\Models\ActivityReport;
use App\Models\Client;
use App\Models\Project;
use App\Models\Session;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

pest()->group('session');

beforeEach(function () {
    config(['app.display_timezone' => 'Europe/Paris']);

    // 00:30 → 01:30 on March 1st in Paris, still February 28th in UTC
    $this->times = new SessionData(
        startedAt: CarbonImmutable::parse('2026-02-28 23:30:00'),
        endedAt: CarbonImmutable::parse('2026-03-01 00:30:00'),
    );

    $this->travelTo(CarbonImmutable::parse('2026-03-01 12:00:00'));
});

it('dates a created session in the display timezone', function () {
    $session = CreateSession::make()->manual()->handle(Project::factory()->create(), $this->times);

    expect($session->date->toDateString())->toBe('2026-03-01');
})->group('actions');

it('dates an updated session in the display timezone', function () {
    $session = Session::factory()->completed()->create();

    expect(UpdateSession::make()->handle($session, $this->times)->date->toDateString())->toBe('2026-03-01');
})->group('actions');

it('reconstructs the local day, including activity right after midnight', function () {
    $project = Project::factory()->create();
    ActivityEvent::factory()->recycle($project)->create(['occurred_at' => '2026-02-28 23:30:00']);

    expect(ReconstructDailySessions::make()->handle(CarbonImmutable::parse('2026-02-28')))->toBeEmpty();

    $generated = ReconstructDailySessions::make()->handle(CarbonImmutable::parse('2026-03-01'), mode: SessionReconstructMode::Replace);

    expect($generated)->toHaveCount(1)
        ->and($generated->first()->date->toDateString())->toBe('2026-03-01');
})->group('actions');

it('reports a session in its local month', function (int $month, int $expectedMinutes) {
    Event::fake();
    Storage::fake(config('activity.reports.disk'));

    $client = Client::factory()->create();
    $project = Project::factory()->for($client)->create();
    CreateSession::make()->manual()->handle($project, $this->times);

    $report = ActivityReport::factory()->for($client)->create(['year' => 2026, 'month' => $month]);

    GenerateActivityReportJob::dispatchSync($report);

    expect($report->fresh()->total_minutes)->toBe($expectedMinutes);
})->with([
    'february' => [2, 0],
    'march' => [3, 60],
])->group('jobs');

it('shows the local day on the dashboard right after midnight', function () {
    $this->travelTo(CarbonImmutable::parse('2026-02-28 23:30:00'));

    $this->get(route('home'))->assertInertia(fn ($page) => $page->where('date', '2026-03-01'));
})->group('controllers');

it('shares the end of the last session of the local day on demand', function () {
    Session::factory()->create([
        'date' => '2026-02-28',
        'started_at' => '2026-02-28 14:00:00',
        'ended_at' => '2026-02-28 15:00:00',
    ]);
    CreateSession::make()->manual()->handle(Project::factory()->create(), $this->times);

    $this->get(route('home'))->assertInertia(fn ($page) => $page
        ->missing('todayLastSessionEnd')
        ->reloadOnly('todayLastSessionEnd', fn ($page) => $page
            ->where('todayLastSessionEnd', '2026-03-01T00:30:00.000000Z')
        )
    );
})->group('controllers');
