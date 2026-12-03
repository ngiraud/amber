<?php

declare(strict_types=1);

namespace App\ViewModels;

use App\Models\Session;
use App\Support\LocalDate;
use Inertia\Inertia;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;

class TodayLastSessionEndViewModel implements ProvidesInertiaProperties
{
    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        return [
            'todayLastSessionEnd' => Inertia::optional(fn () => Session::query()
                ->whereNotNull('ended_at')
                ->whereDate('date', LocalDate::today())
                ->latest('ended_at')
                ->first()
                ?->ended_at),
        ];
    }
}
