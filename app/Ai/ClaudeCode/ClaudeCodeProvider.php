<?php

declare(strict_types=1);

namespace App\Ai\ClaudeCode;

use Illuminate\Contracts\Events\Dispatcher;
use Laravel\Ai\Contracts\Gateway\StepTextGateway;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Providers\Concerns\GeneratesText;
use Laravel\Ai\Providers\Concerns\HasTextGateway;
use Laravel\Ai\Providers\Concerns\StreamsText;
use Laravel\Ai\Providers\Provider;
use Override;

/**
 * Lets the AI SDK use the Claude Code installed on this computer, with the account it is signed in to.
 */
class ClaudeCodeProvider extends Provider implements TextProvider
{
    use GeneratesText;
    use HasTextGateway;
    use StreamsText;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(StepTextGateway $textGateway, protected array $config, protected Dispatcher $events)
    {
        $this->textGateway = $textGateway;
    }

    /**
     * Claude Code handles its own credentials: Amber never reads them.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function providerCredentials(): array
    {
        return [];
    }

    public function defaultTextModel(): string
    {
        return 'sonnet';
    }

    public function cheapestTextModel(): string
    {
        return 'haiku';
    }

    public function smartestTextModel(): string
    {
        return 'opus';
    }
}
