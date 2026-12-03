<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Native\Desktop\Facades\AutoUpdater;

#[Description('Check for application updates')]
#[Signature('updates:check')]
class CheckForUpdatesCommand extends Command
{
    public function handle(): void
    {
        if (! config('nativephp.updater.enabled', true)) {
            return;
        }

        AutoUpdater::checkForUpdates();
    }
}
