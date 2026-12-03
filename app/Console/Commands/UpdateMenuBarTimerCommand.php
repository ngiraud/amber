<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\MenuBarService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Update the menu bar elapsed time label for the active session')]
#[Signature('menubar:update-timer')]
class UpdateMenuBarTimerCommand extends Command
{
    public function handle(MenuBarService $menuBarService): void
    {
        $menuBarService->updateLabel();
    }
}
