<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Models\Session;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SessionOverlapException extends RuntimeException
{
    public function __construct(public readonly Session $session)
    {
        parent::__construct($session->ended_at === null
            ? __('app.session.overlap_active', ['start' => $this->format($session->started_at)])
            : __('app.session.overlap', [
                'start' => $this->format($session->started_at),
                'end' => $this->format($session->ended_at),
            ]));
    }

    /**
     * Rendered as a validation error so the form stays open with the user's input.
     */
    public function render(Request $request): RedirectResponse
    {
        return back()->withErrors(['started_at' => $this->getMessage()]);
    }

    private function format(CarbonInterface $instant): string
    {
        return $instant->copy()->setTimezone(config('app.display_timezone'))->isoFormat('L LT');
    }
}
