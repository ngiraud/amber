<?php

declare(strict_types=1);

use App\Ai\Agents\ReportSummarizer;
use App\Enums\AiProvider;
use App\Exceptions\ClaudeCodeException;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Laravel\Ai\Exceptions\ProviderOverloadedException;

pest()->group('ai');

describe('Claude Code provider', function () {
    it('returns the structured answer of the local Claude Code', function () {
        Process::fake(['*' => Process::result(json_encode([
            'is_error' => false,
            'result' => '',
            'structured_output' => ['summaries' => [['id' => 'line-1', 'summary' => 'Fait.']]],
            'usage' => ['input_tokens' => 2, 'cache_creation_input_tokens' => 10, 'output_tokens' => 5],
        ]))]);

        $response = app(ReportSummarizer::class)->prompt('ID: line-1', provider: AiProvider::ClaudeCode->value);

        expect($response['summaries'])->toBe([['id' => 'line-1', 'summary' => 'Fait.']])
            ->and($response->usage->inputTokens)->toBe(12);
    });

    it('gives Claude no tool nor settings, and never an API key', function () {
        Process::fake(['*' => Process::result(json_encode(['is_error' => false, 'structured_output' => ['summaries' => []]]))]);

        app(ReportSummarizer::class)->prompt('ID: line-1', provider: AiProvider::ClaudeCode->value);

        Process::assertRan(function (PendingProcess $process): bool {
            $option = fn (string $name): string => $process->command[array_search($name, $process->command, true) + 1];

            return $option('--tools') === ''
                && $option('--setting-sources') === ''
                && $option('--model') === 'haiku'
                && in_array('--no-session-persistence', $process->command, true)
                && $process->input === 'ID: line-1'
                && $process->environment['ANTHROPIC_API_KEY'] === false
                && $process->environment['ANTHROPIC_AUTH_TOKEN'] === false;
        });
    });

    it('explains why Claude Code failed', function (string $output, int $exitCode, string $message) {
        Process::fake(['*' => Process::result($output, exitCode: $exitCode)]);

        expect(fn () => app(ReportSummarizer::class)->prompt('Hi', provider: AiProvider::ClaudeCode->value))
            ->toThrow(ClaudeCodeException::class, __($message));
    })->with([
        'not installed' => ['', 127, 'app.claude_code.not_installed'],
        'not signed in' => ['{"is_error":true,"api_error":"no_credential"}', 1, 'app.claude_code.not_signed_in'],
        'limit reached' => ['{"is_error":true,"api_error_status":429}', 1, 'app.claude_code.limit_reached'],
        'unknown model' => ['{"is_error":true,"api_error_status":404,"result":"Unknown model"}', 1, 'Unknown model'],
        'malformed output' => ['not json', 0, 'app.claude_code.failed'],
        'missing structured answer' => ['{"is_error":false,"result":"ok"}', 0, 'app.claude_code.failed'],
    ]);

    it('lets an overloaded service be retried', function () {
        Process::fake(['*' => Process::result('{"is_error":true,"api_error_status":529}', exitCode: 1)]);

        expect(fn () => app(ReportSummarizer::class)->prompt('Hi', provider: AiProvider::ClaudeCode->value))
            ->toThrow(ProviderOverloadedException::class);
    });
});

describe('Claude Code settings', function () {
    it('can be chosen without an API key', function () {
        $this->put(route('settings.ai'), ['enabled' => true, 'provider' => 'claude-code', 'summary_language' => 'fr'])->assertValid();
    });
})->group('controllers');
