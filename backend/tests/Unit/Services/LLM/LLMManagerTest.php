<?php

declare(strict_types=1);

use App\Exceptions\LLM\LLMConfigurationException;
use App\Services\LLM\LLMManager;
use App\Services\LLM\Providers\GeminiProvider;
use Illuminate\Config\Repository;

it('resolves the configured gemini provider from llm.default', function (): void {
    $config = new Repository([
        'llm' => [
            'default' => 'gemini',
            'timeout' => 30,
            'temperature' => 0.7,
            'max_tokens' => 1500,
            'providers' => [
                'gemini' => [
                    'api_key' => 'test-secret-key',
                    'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
                    'model' => 'gemini-2.5-flash',
                    'timeout' => 30,
                    'temperature' => 0.7,
                    'max_tokens' => 1500,
                ],
            ],
        ],
    ]);

    $manager = new LLMManager($config);
    $driver = $manager->driver();

    expect($driver)->toBeInstanceOf(GeminiProvider::class);
});

it('throws LLMConfigurationException for an unknown provider', function (): void {
    $config = new Repository([
        'llm' => [
            'default' => 'unknown-provider',
            'providers' => [],
        ],
    ]);

    $manager = new LLMManager($config);

    expect(fn () => $manager->driver())
        ->toThrow(LLMConfigurationException::class);
});

it('throws LLMConfigurationException when the gemini api key is empty', function (): void {
    $config = new Repository([
        'llm' => [
            'default' => 'gemini',
            'providers' => [
                'gemini' => [
                    'api_key' => '',
                    'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
                    'model' => 'gemini-2.5-flash',
                ],
            ],
        ],
    ]);

    $manager = new LLMManager($config);

    expect(fn () => $manager->driver())
        ->toThrow(LLMConfigurationException::class);
});
