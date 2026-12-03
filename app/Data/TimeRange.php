<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

class TimeRange
{
    public function __construct(
        public readonly CarbonImmutable $startedAt,
        public readonly CarbonImmutable $endedAt,
    ) {}

    public function minutes(): int
    {
        return (int) $this->startedAt->diffInMinutes($this->endedAt);
    }

    public function isSameMinutes(self $other): bool
    {
        return $this->startedAt->isSameMinute($other->startedAt) && $this->endedAt->isSameMinute($other->endedAt);
    }

    /**
     * Times of the range in the display timezone, e.g. "11:16 → 12:14".
     */
    public function format(): string
    {
        $timezone = config('app.display_timezone');

        return "{$this->startedAt->setTimezone($timezone)->isoFormat('LT')} → {$this->endedAt->setTimezone($timezone)->isoFormat('LT')}";
    }

    /**
     * @return array{started_at: string, ended_at: string, minutes: int}
     */
    public function toArray(): array
    {
        return [
            'started_at' => $this->startedAt->toIso8601String(),
            'ended_at' => $this->endedAt->toIso8601String(),
            'minutes' => $this->minutes(),
        ];
    }
}
