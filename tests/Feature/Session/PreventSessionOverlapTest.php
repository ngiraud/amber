<?php

declare(strict_types=1);

use App\Actions\Session\CreateSession;
use App\Actions\Session\ReconstructDailySessions;
use App\Actions\Session\StopSession;
use App\Actions\Session\UpdateSession;
use App\Data\SessionData;
use App\Exceptions\SessionOverlapException;
use App\Models\ActivityEvent;
use App\Models\Project;
use App\Models\Session;
use App\Settings\ActivitySettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;

pest()->group('session');

beforeEach(function () {
    Event::fake();
    config(['app.display_timezone' => 'Europe/Paris']);
    $this->travelTo(CarbonImmutable::parse('2026-02-26 17:00:00'));

    $this->project = Project::factory()->create();
    $this->existing = Session::factory()->for($this->project)->create([
        'started_at' => '2026-02-26 09:00:00',
        'ended_at' => '2026-02-26 10:00:34',
    ]);
});

function sessionTimes(string $start, string $end): SessionData
{
    return new SessionData(
        startedAt: CarbonImmutable::parse("2026-02-26 {$start}"),
        endedAt: CarbonImmutable::parse("2026-02-26 {$end}"),
    );
}

describe('CreateSession action', function () {
    it('accepts a session that does not overlap', function (string $start, string $end) {
        $session = CreateSession::make()->manual()->handle($this->project, sessionTimes($start, $end));

        expect($session->exists)->toBeTrue();
    })->with([
        'right before' => ['08:00', '09:00'],
        'right after, within the same minute' => ['10:00', '11:00'],
        'later' => ['14:00', '15:00'],
    ]);

    it('accepts an overlap with a session of another project', function () {
        $session = CreateSession::make()->manual()->handle(Project::factory()->create(), sessionTimes('09:00', '10:00'));

        expect($session->exists)->toBeTrue();
    });

    it('rejects an overlap with a session of the same project', function (string $start, string $end) {
        expect(fn () => CreateSession::make()->manual()->handle($this->project, sessionTimes($start, $end)))
            ->toThrow(SessionOverlapException::class);
    })->with([
        'identical' => ['09:00', '10:00'],
        'inside' => ['09:15', '09:30'],
        'around' => ['08:00', '11:00'],
        'over the start' => ['08:30', '09:30'],
        'over the end' => ['09:30', '10:30'],
    ]);

    it('rejects an overlap with the running session', function () {
        Session::factory()->for($this->project)->create(['started_at' => '2026-02-26 16:00:00']);

        expect(fn () => CreateSession::make()->manual()->handle($this->project, sessionTimes('15:30', '16:30')))
            ->toThrow(SessionOverlapException::class);
    });
})->group('actions');

describe('UpdateSession action', function () {
    it('does not conflict with itself', function () {
        $updated = UpdateSession::make()->handle($this->existing, sessionTimes('09:10', '09:50'));

        expect($updated->duration_minutes)->toBe(40);
    });

    it('rejects times overlapping another session', function () {
        $session = Session::factory()->for($this->project)->create([
            'started_at' => '2026-02-26 11:00:00',
            'ended_at' => '2026-02-26 12:00:00',
        ]);

        expect(fn () => UpdateSession::make()->handle($session, sessionTimes('09:30', '12:00')))
            ->toThrow(SessionOverlapException::class);
    });

    it('always allows stopping the running session', function () {
        $running = Session::factory()->for($this->project)->create(['started_at' => '2026-02-26 09:30:00']);

        expect(StopSession::make()->handle($running)->ended_at)->not->toBeNull();
    });
})->group('actions');

describe('ReconstructDailySessions action', function () {
    it('does not end a session in the future', function () {
        ActivityEvent::factory()->recycle($this->project)->create(['occurred_at' => now()->subMinutes(20)]);
        ActivityEvent::factory()->recycle($this->project)->create(['occurred_at' => now()->subMinute()]);

        $generated = ReconstructDailySessions::make()->handle(CarbonImmutable::today());

        expect($generated)->toHaveCount(1)
            ->and($generated->first()->ended_at->equalTo(now()))->toBeTrue();
    });

    it('skips activity that is too recent to have a duration', function () {
        ActivityEvent::factory()->recycle($this->project)->create(['occurred_at' => now()]);

        expect(ReconstructDailySessions::make()->handle(CarbonImmutable::today()))->toBeEmpty();
    });

    it('does not pad a block over the next one', function () {
        $settings = app(ActivitySettings::class);
        $settings->idle_timeout_minutes = 10;
        $settings->block_end_padding_minutes = 30;

        ActivityEvent::factory()->recycle($this->project)->create(['occurred_at' => '2026-02-26 14:00:00']);
        ActivityEvent::factory()->recycle($this->project)->create(['occurred_at' => '2026-02-26 14:20:00']);

        $generated = ReconstructDailySessions::make()->handle(CarbonImmutable::today());

        expect($generated)->toHaveCount(2)
            ->and($generated->first()->ended_at->format('H:i'))->toBe('14:20');
    });
})->group('actions');

describe('store session controller', function () {
    it('returns a validation error when no time is available, in the display timezone', function () {
        app()->setLocale('en');

        $this->post(route('sessions.store'), [
            'project_id' => $this->project->id,
            'started_at' => '2026-02-26T10:15',
            'ended_at' => '2026-02-26T10:45',
        ])->assertRedirect()->assertSessionHasErrors([
            'started_at' => 'This overlaps a session of the same project (02/26/2026 10:00 AM → 02/26/2026 11:00 AM).',
        ]);

        expect(Session::count())->toBe(1);
    });

    it('accepts a session ending now in the display timezone', function () {
        $this->post(route('sessions.store'), [
            'project_id' => $this->project->id,
            'started_at' => '2026-02-26T17:00',
            'ended_at' => '2026-02-26T18:00',
        ])->assertSessionHasNoErrors();

        expect(Session::count())->toBe(2);
    });

    it('rejects a session ending in the future', function () {
        $this->post(route('sessions.store'), [
            'project_id' => $this->project->id,
            'started_at' => '2026-02-26T17:00',
            'ended_at' => '2026-02-26T18:01',
        ])->assertInvalid(['ended_at']);
    });
})->group('controllers');
