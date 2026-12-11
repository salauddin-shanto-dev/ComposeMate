<?php

declare(strict_types=1);

namespace App\Services\LLM\Providers;

use App\DTOs\LLMOptionsDTO;
use App\DTOs\LLMResponseDTO;
use App\Exceptions\LLM\LLMProviderException;
use App\Exceptions\LLM\LLMRateLimitException;
use App\Exceptions\LLM\LLMTimeoutException;
use App\Services\LLM\Contracts\LLMServiceInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final readonly class GeminiProvider implements LLMServiceInterface
{
    public function __construct(
        private string $apiKey,
        private string $baseUrl,
        private string $model,
        private int $timeout = 30,
        private float $defaultTemperature = 0.7,
        private int $defaultMaxTokens = 1500,
    ) {}

    public function generate(
        string $systemPrompt,
        string $userPrompt,
        ?LLMOptionsDTO $options = null,
    ): LLMResponseDTO {
        $endpoint = sprintf(
            '%s/models/%s:generateContent',
            rtrim($this->baseUrl, '/'),
            $this->model,
        );

        $payload = [
            'system_instruction' => [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $userPrompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => $options?->temperature ?? $this->defaultTemperature,
                'maxOutputTokens' => $options?->maxTokens ?? $this->defaultMaxTokens,
            ],
        ];

        try {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->withHeaders([
                    'x-goog-api-key' => $this->apiKey,
                ])
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            throw new LLMTimeoutException(
                'The AI service took too long to respond. Please try again.',
                $exception,
            );
        }

        if ($response->status() === 429) {
            throw new LLMRateLimitException();
        }

        if ($response->failed()) {
            Log::warning('LLM provider request failed.', [
                'provider' => 'gemini',
                'model' => $this->model,
                'http_status' => $response->status(),
                'upstream_status' => $response->json('error.status'),
            ]);

            throw new LLMProviderException();
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new LLMProviderException();
        }

        $content = $this->extractContent($data);

        if ($content === '') {
            throw new LLMProviderException('The AI service returned an empty response. Please try again.');
        }

        $usage = is_array($data['usageMetadata'] ?? null) ? $data['usageMetadata'] : [];
        $finishReason = $data['candidates'][0]['finishReason'] ?? null;

        return new LLMResponseDTO(
            content: $content,
            provider: 'gemini',
            model: $this->model,
            promptTokens: isset($usage['promptTokenCount']) ? (int) $usage['promptTokenCount'] : null,
            completionTokens: isset($usage['candidatesTokenCount']) ? (int) $usage['candidatesTokenCount'] : null,
            finishReason: is_string($finishReason) ? $finishReason : null,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function extractContent(array $data): string
    {
        $parts = $data['candidates'][0]['content']['parts'] ?? null;

        if (! is_array($parts)) {
            return '';
        }

        $segments = [];

        foreach ($parts as $part) {
            if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                $segments[] = $part['text'];
            }
        }

        return trim(implode('', $segments));
    }
}
