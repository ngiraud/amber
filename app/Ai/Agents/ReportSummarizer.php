<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Settings\AiSettings;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Attributes\UseCheapestModel;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

#[MaxTokens(8192)]
#[Timeout(300)]
#[UseCheapestModel]
class ReportSummarizer implements Agent, HasProviderOptions, HasStructuredOutput
{
    use Promptable;

    public function __construct(protected readonly AiSettings $settings) {}

    public function instructions(): string
    {
        $language = $this->settings->summary_language;

        return "You are a professional activity report writer for software developers.
For each line provided, write a concise summary (1-2 sentences) suitable for a client-facing report.
Write summaries in {$language}. Focus on what was accomplished, not technical noise.
Do not mention commit hashes, branch names, or file paths unless meaningful to the client.";
    }

    /**
     * Local models skip their slow thinking phase, get enough context for a whole batch, and stay
     * close to the facts. Hosted reasoning models may reject a temperature, so it is only set here.
     *
     * @return array<string, mixed>
     */
    public function providerOptions(Lab|string $provider): array
    {
        return $provider === Lab::Ollama ? ['think' => false, 'num_ctx' => 16384, 'temperature' => 0.3] : [];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'summaries' => $schema->array()
                ->items(
                    $schema->object([
                        'id' => $schema->string()->required(),
                        'summary' => $schema->string()->required(),
                    ])
                )
                ->required(),
        ];
    }
}
