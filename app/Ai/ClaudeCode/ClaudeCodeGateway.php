<?php

declare(strict_types=1);

namespace App\Ai\ClaudeCode;

use App\Exceptions\ClaudeCodeException;
use App\Services\ActivitySources\Concerns\ResolvesHomePath;
use Generator;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;
use Laravel\Ai\Contracts\Gateway\StepTextGateway;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Gateway\StepContext;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Gateway\TextGenerationOptions;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\ObjectSchema;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use LogicException;

class ClaudeCodeGateway implements StepTextGateway
{
    use ResolvesHomePath;

    /** A packaged app does not inherit the PATH of the user's shell. */
    protected const array INSTALL_DIRECTORIES = ['~/.local/bin', '~/.claude/local', '/opt/homebrew/bin', '/usr/local/bin'];

    /** Variables that would replace the signed-in account, and could bill an API key instead. */
    protected const array IGNORED_VARIABLES = [
        'ANTHROPIC_API_KEY',
        'ANTHROPIC_AUTH_TOKEN',
        'ANTHROPIC_BASE_URL',
        'CLAUDE_CODE_USE_BEDROCK',
        'CLAUDE_CODE_USE_VERTEX',
        'CLAUDECODE',
    ];

    /**
     * Claude only receives the text of the prompt: it has no tool, no settings and no project to read.
     */
    public function generateTextStep(
        TextProvider $provider,
        string $model,
        ?string $instructions,
        array $messages,
        array $tools,
        ?array $schema,
        ?TextGenerationOptions $options,
        ?int $timeout,
        StepContext $stepContext,
    ): StepResponse {
        if ($tools !== []) {
            throw new LogicException('The Claude Code provider does not support tools.');
        }

        $command = [
            'claude', '--print',
            '--model', $model,
            '--tools', '',
            '--setting-sources', '',
            '--strict-mcp-config',
            '--no-session-persistence',
            '--output-format', 'json',
            '--system-prompt', $instructions ?? '',
        ];

        if (filled($schema)) {
            array_push($command, '--json-schema', json_encode((new ObjectSchema($schema))->toSchema(), JSON_THROW_ON_ERROR));
        }

        $output = $this->run($command, $messages, $timeout ?? 60, $provider->name());
        $structured = $output['structured_output'] ?? null;

        if (filled($schema) && ! is_array($structured)) {
            throw ClaudeCodeException::failed();
        }

        return new StepResponse(
            text: is_string($output['result'] ?? null) ? $output['result'] : '',
            toolCalls: [],
            finishReason: FinishReason::Stop,
            usage: $this->usage($output),
            meta: new Meta($provider->name(), $model),
            structured: is_array($structured) ? $structured : null,
        );
    }

    public function generateStreamStep(
        string $invocationId,
        TextProvider $provider,
        string $model,
        ?string $instructions,
        array $messages,
        array $tools,
        ?array $schema,
        ?TextGenerationOptions $options,
        ?int $timeout,
        StepContext $stepContext,
    ): Generator {
        throw new LogicException('The Claude Code provider does not support streaming.');
    }

    /**
     * @param  list<string>  $command
     * @param  Message[]  $messages
     * @return array<array-key, mixed>
     */
    protected function run(array $command, array $messages, int $timeout, string $providerName): array
    {
        try {
            $result = Process::path(sys_get_temp_dir())
                ->env($this->environment())
                ->timeout($timeout)
                ->input(implode("\n\n", array_map(fn (Message $message): string => $message->content ?? '', $messages)))
                ->run($command);
        } catch (ProcessTimedOutException $e) {
            throw ClaudeCodeException::timedOut($e);
        }

        if ($result->exitCode() === 127) {
            throw ClaudeCodeException::notInstalled();
        }

        $output = json_decode($result->output(), true);

        if (! is_array($output)) {
            throw ClaudeCodeException::failed($result->errorOutput());
        }

        if ($result->successful() && ($output['is_error'] ?? false) === false) {
            return $output;
        }

        $status = $output['api_error_status'] ?? null;

        throw match (true) {
            ($output['api_error'] ?? null) === 'no_credential', $status === 401 => ClaudeCodeException::notSignedIn(),
            $status === 429 => ClaudeCodeException::limitReached(),
            in_array($status, [503, 529], true) => ProviderOverloadedException::forProvider($providerName),
            default => ClaudeCodeException::failed(is_string($output['result'] ?? null) ? $output['result'] : ''),
        };
    }

    /**
     * @return array<string, string|false>
     */
    protected function environment(): array
    {
        $directories = array_map($this->expandTilde(...), self::INSTALL_DIRECTORIES);

        return [
            ...array_fill_keys(self::IGNORED_VARIABLES, false),
            'PATH' => implode(PATH_SEPARATOR, [getenv('PATH') ?: '/usr/bin:/bin', ...$directories]),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $output
     */
    protected function usage(array $output): TextUsage
    {
        $tokens = fn (string $key): int => (int) data_get($output, "usage.{$key}", 0);

        $cacheRead = $tokens('cache_read_input_tokens');
        $cacheWrite = $tokens('cache_creation_input_tokens');

        return new TextUsage(
            inputTokens: $tokens('input_tokens') + $cacheRead + $cacheWrite,
            outputTokens: $tokens('output_tokens'),
            cacheReadInputTokens: $cacheRead,
            cacheWriteInputTokens: $cacheWrite,
        );
    }
}
