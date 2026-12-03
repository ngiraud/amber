<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Session\CheckManualSessionReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Check if a manual timer session has been running long enough to send a reminder notification')]
#[Signature('session:check-reminder')]
class CheckManualSessionReminderCommand extends Command
{
    public function handle(CheckManualSessionReminder $action): void
    {
        $action->handle();
    }
}
