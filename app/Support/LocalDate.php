<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Converts between UTC instants (as stored) and calendar days in the user's display timezone.
 *
 * Calendar days are represented as midnight UTC, matching Eloquent's `date` cast.
 */
class LocalDate
{
    public static function today(): CarbonImmutable
    {
        return self::fromInstant(CarbonImmutable::now());
    }

    public static function fromInstant(CarbonInterface $instant): CarbonImmutable
    {
        return CarbonImmutable::parse(
            CarbonImmutable::instance($instant)->setTimezone(self::timezone())->toDateString(),
            'UTC',
        );
    }

    /**
     * UTC instants at which the given calendar day starts and ends for the user.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    public static function bounds(CarbonInterface $date): array
    {
        $day = CarbonImmutable::parse($date->toDateString(), self::timezone());

        return [$day->startOfDay()->utc(), $day->endOfDay()->utc()];
    }

    private static function timezone(): string
    {
        return config('app.display_timezone');
    }
}
