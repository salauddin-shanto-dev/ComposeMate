<?php

declare(strict_types=1);

namespace App\Services\LLM;

use App\Exceptions\LLM\LLMConfigurationException;
use App\Services\LLM\Contracts\LLMServiceInterface;
use App\Services\LLM\Providers\GeminiProvider;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

final readonly class LLMManager
{
    public function __construct(
        private ConfigRepository $config,
    ) {}

    public function driver(?string $provider = null): LLMServiceInterface
    {
        $providerName = trim((string) ($provider ?? $this->config->get('llm.default', '')));

        return match ($providerName) {
            'gemini' => $this->createGeminiProvider(),
            default => throw new LLMConfigurationException('The configured AI provider is not supported.'),
        };
    }

    private function createGeminiProvider(): GeminiProvider
    {
        $settings = $this->config->get('llm.providers.gemini', []);

        if (! is_array($settings)) {
            throw new LLMConfigurationException();
        }

        $apiKey = trim((string) ($settings['api_key'] ?? ''));
        $baseUrl = trim((string) ($settings['base_url'] ?? ''));
        $model = trim((string) ($settings['model'] ?? ''));

        if ($apiKey === '' || $baseUrl === '' || $model === '') {
            throw new LLMConfigurationException();
        }

        return new GeminiProvider(
            apiKey: $apiKey,
            baseUrl: $baseUrl,
            model: $model,
            timeout: (int) ($settings['timeout'] ?? $this->config->get('llm.timeout', 30)),
            defaultTemperature: (float) ($settings['temperature'] ?? $this->config->get('llm.temperature', 0.7)),
            defaultMaxTokens: (int) ($settings['max_tokens'] ?? $this->config->get('llm.max_tokens', 1500)),
        );
    }
}
