<?php

declare(strict_types=1);

use App\Actions\Session\EditManualSession;
use App\Data\TimeRange;
use App\Enums\RoundingStrategy;
use App\Exceptions\SessionNotEditableException;
use App\Exceptions\SessionOverlapException;
use App\Models\Project;
use App\Models\Session;
use Carbon\CarbonImmutable;

pest()->group('session');

beforeEach(function () {
    config(['app.display_timezone' => 'UTC']);
    $this->travelTo(CarbonImmutable::parse('2026-02-26 17:00:00'));

    $this->project = Project::factory()->create(['rounding' => RoundingStrategy::Quarter]);

    $this->auto = Session::factory()->auto()->for($this->project)->create([
        'started_at' => '2026-02-26 10:30:00',
        'ended_at' => '2026-02-26 11:30:00',
    ]);

    $this->manual = Session::factory()->for($this->project)->create([
        'started_at' => '2026-02-26 14:00:34',
        'ended_at' => '2026-02-26 15:00:12',
        'description' => 'Call',
        'notes' => 'Some notes',
    ]);
});

function editRange(string $start, string $end): TimeRange
{
    return new TimeRange(CarbonImmutable::parse("2026-02-26 {$start}"), CarbonImmutable::parse("2026-02-26 {$end}"));
}

describe('EditManualSession action', function () {
    it('updates every field and recalculates minutes', function () {
        $otherProject = Project::factory()->create(['rounding' => RoundingStrategy::Quarter]);

        $sessions = EditManualSession::make()->handle($this->manual, $otherProject, editRange('14:30', '15:20'), 'Meeting');

        $session = $this->manual->fresh();

        expect($sessions)->toHaveCount(1)
            ->and($session->project_id)->toBe($otherProject->id)
            ->and($session->started_at->format('H:i'))->toBe('14:30')
            ->and($session->ended_at->format('H:i'))->toBe('15:20')
            ->and($session->duration_minutes)->toBe(50)
            ->and($session->rounded_minutes)->toBe(60)
            ->and($session->description)->toBe('Meeting')
            ->and($session->notes)->toBeNull();
    });

    it('keeps the recorded seconds of untouched times', function () {
        EditManualSession::make()->handle($this->manual, $this->project, editRange('14:00', '15:00'), 'Renamed');

        expect($this->manual->fresh()->started_at->format('H:i:s'))->toBe('14:00:34')
            ->and($this->manual->fresh()->ended_at->format('H:i:s'))->toBe('15:00:12');
    });

    it('fits to the available time without touching the auto session', function () {
        EditManualSession::make()->handle($this->manual, $this->project, editRange('11:20', '12:00'));

        expect($this->manual->fresh()->started_at->format('H:i'))->toBe('11:30')
            ->and($this->manual->fresh()->ended_at->format('H:i'))->toBe('12:00')
            ->and($this->auto->fresh()->ended_at->format('H:i'))->toBe('11:30');
    });

    it('creates an additional session when the range surrounds another one', function () {
        $sessions = EditManualSession::make()->handle($this->manual, $this->project, editRange('10:00', '12:00'));

        expect($sessions->map(fn (Session $session) => $session->timeRange()->startedAt->format('H:i'))->all())->toBe(['10:00', '11:30'])
            ->and($sessions->first()->id)->toBe($this->manual->id)
            ->and(Session::count())->toBe(3);
    });

    it('throws when no time is available', function () {
        expect(fn () => EditManualSession::make()->handle($this->manual, $this->project, editRange('10:40', '11:00')))
            ->toThrow(SessionOverlapException::class);
    });

    it('refuses auto and running sessions', function () {
        $running = Session::factory()->for($this->project)->create(['started_at' => '2026-02-26 16:00:00']);

        foreach ([$this->auto, $running] as $session) {
            expect(fn () => EditManualSession::make()->handle($session, $this->project, editRange('12:00', '13:00')))
                ->toThrow(SessionNotEditableException::class);
        }
    });
})->group('actions');

describe('edit manual session controller', function () {
    it('delegates to EditManualSession and redirects back', function () {
        EditManualSession::fake()
            ->shouldReceive('handle')
            ->once()
            ->with(
                Mockery::on(fn ($session) => $session->id === $this->manual->id),
                Mockery::on(fn ($project) => $project->id === $this->project->id),
                Mockery::type(TimeRange::class),
                'Meeting',
                null,
            )
            ->andReturn(collect([$this->manual]));

        $this->put(route('sessions.update-manual', $this->manual), [
            'project_id' => $this->project->id,
            'started_at' => '2026-02-26T14:00',
            'ended_at' => '2026-02-26T15:00',
            'description' => 'Meeting',
        ])->assertRedirect()->assertSessionHasNoErrors();
    });

    it('ignores the edited session when listing gaps', function () {
        $this->getJson(route('sessions.gaps', ['date' => '2026-02-26', 'except' => $this->manual->id]))
            ->assertOk()
            ->assertJsonCount(1, 'gaps')
            ->assertJsonPath('gaps.0.started_at', '2026-02-26T11:30:00+00:00')
            ->assertJsonPath('gaps.0.ended_at', '2026-02-26T17:00:00+00:00');
    });
})->group('controllers');
