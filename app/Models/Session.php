<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\TimeRange;
use App\Enums\SessionSource;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Session extends Model
{
    /** @use HasFactory<\Database\Factories\SessionFactory> */
    use HasFactory, HasUlids;

    protected $perPage = 50;

    public static function findActive(array $relationships = []): ?static
    {
        return static::query()->active()->with($relationships)->first();
    }

    public static function hasActive(): bool
    {
        return static::query()->active()->exists();
    }

    public static function findOverlapping(string $projectId, CarbonInterface $startedAt, ?CarbonInterface $endedAt, ?self $except = null): ?static
    {
        return static::query()
            ->where('project_id', $projectId)
            ->when($except !== null, fn (Builder $query) => $query->whereKeyNot($except->id))
            ->overlapping($startedAt, $endedAt)
            ->oldest('started_at')
            ->first();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return HasMany<ActivityEvent, $this>
     */
    public function activityEvents(): HasMany
    {
        return $this->hasMany(ActivityEvent::class);
    }

    public function isActive(): bool
    {
        return is_null($this->ended_at);
    }

    /**
     * Auto sessions are derived from activity and running ones are still being recorded.
     */
    public function isEditable(): bool
    {
        return $this->source === SessionSource::Manual && ! $this->isActive();
    }

    public function timeRange(): TimeRange
    {
        return new TimeRange(
            CarbonImmutable::instance($this->started_at),
            CarbonImmutable::instance($this->ended_at ?? now()),
        );
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('ended_at');
    }

    /**
     * Sessions sharing at least one minute with the given range. Shorter overlaps are ignored
     * because timers record seconds while manual entries only have minute precision.
     */
    #[Scope]
    protected function overlapping(Builder $query, CarbonInterface $startedAt, ?CarbonInterface $endedAt): void
    {
        $query
            ->where(fn (Builder $q) => $q
                ->whereNull('ended_at')
                ->orWhere('ended_at', '>=', $startedAt->copy()->addMinute()))
            ->when($endedAt !== null, fn (Builder $q) => $q
                ->where('started_at', '<=', $endedAt->copy()->subMinute()));
    }

    /**
     * @return array{
     *   date: 'date',
     *   started_at: 'datetime',
     *   ended_at: 'datetime',
     *   source: 'App\\Enums\\SessionSource',
     *   is_validated: 'boolean',
     * }
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'source' => SessionSource::class,
            'is_validated' => 'boolean',
        ];
    }
}
