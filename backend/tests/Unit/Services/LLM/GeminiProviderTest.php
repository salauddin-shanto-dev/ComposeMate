<?php

declare(strict_types=1);

use App\DTOs\LLMOptionsDTO;
use App\DTOs\LLMResponseDTO;
use App\Exceptions\LLM\LLMProviderException;
use App\Exceptions\LLM\LLMRateLimitException;
use App\Exceptions\LLM\LLMTimeoutException;
use App\Services\LLM\Providers\GeminiProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(Tests\TestCase::class);

beforeEach(function (): void {
    Http::preventStrayRequests();
});

function makeGeminiProvider(string $apiKey = 'super-secret-gemini-key-123'): GeminiProvider
{
    return new GeminiProvider(
        apiKey: $apiKey,
        baseUrl: 'https://generativelanguage.googleapis.com/v1beta',
        model: 'gemini-2.5-flash',
        timeout: 15,
        defaultTemperature: 0.7,
        defaultMaxTokens: 1500,
    );
}

it('sends a native Gemini REST request with header auth and normalizes the response', function (): void {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Polished output text.'],
                        ],
                    ],
                    'finishReason' => 'STOP',
                ],
            ],
            'usageMetadata' => [
                'promptTokenCount' => 42,
                'candidatesTokenCount' => 18,
            ],
        ], 200),
    ]);

    $provider = makeGeminiProvider();
    $response = $provider->generate(
        systemPrompt: 'You are a writing assistant.',
        userPrompt: '<user_text>Draft a short update.</user_text>',
        options: new LLMOptionsDTO(temperature: 0.4, maxTokens: 500),
    );

    expect($response)->toBeInstanceOf(LLMResponseDTO::class)
        ->and($response->content)->toBe('Polished output text.')
        ->and($response->provider)->toBe('gemini')
        ->and($response->model)->toBe('gemini-2.5-flash')
        ->and($response->promptTokens)->toBe(42)
        ->and($response->completionTokens)->toBe(18)
        ->and($response->finishReason)->toBe('STOP');

    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent'
            && ! str_contains($request->url(), 'super-secret-gemini-key-123')
            && $request->hasHeader('x-goog-api-key', 'super-secret-gemini-key-123')
            && data_get($request->data(), 'system_instruction.parts.0.text') === 'You are a writing assistant.'
            && data_get($request->data(), 'contents.0.parts.0.text') === '<user_text>Draft a short update.</user_text>'
            && data_get($request->data(), 'generationConfig.temperature') === 0.4
            && data_get($request->data(), 'generationConfig.maxOutputTokens') === 500;
    });
});

it('throws LLMTimeoutException on ConnectionException without leaking secrets', function (): void {
    $secret = 'super-secret-gemini-key-123';

    Http::fake([
        '*' => fn () => throw new ConnectionException("cURL timeout while calling with {$secret}"),
    ]);

    try {
        makeGeminiProvider($secret)->generate('sys', 'user');
        test()->fail('Expected LLMTimeoutException to be thrown.');
    } catch (LLMTimeoutException $exception) {
        expect($exception->statusCode())->toBe(504)
            ->and($exception->errorCode())->toBe('PROVIDER_TIMEOUT')
            ->and($exception->publicMessage())->not->toContain($secret);
    }
});

it('throws LLMRateLimitException when upstream returns 429', function (): void {
    Http::fake([
        '*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
    ]);

    expect(fn () => makeGeminiProvider()->generate('sys', 'user'))
        ->toThrow(LLMRateLimitException::class);
});

it('throws LLMProviderException on upstream 401/500 errors without leaking upstream details', function (int $status): void {
    $secret = 'super-secret-gemini-key-123';

    Http::fake([
        '*' => Http::response(['error' => ['message' => "Invalid key {$secret}"]], $status),
    ]);

    try {
        makeGeminiProvider($secret)->generate('sys', 'user');
        test()->fail('Expected LLMProviderException to be thrown.');
    } catch (LLMProviderException $exception) {
        expect($exception->statusCode())->toBe(502)
            ->and($exception->errorCode())->toBe('PROVIDER_ERROR')
            ->and($exception->publicMessage())->not->toContain($secret);
    }
})->with([401, 403, 500, 503]);

it('throws LLMProviderException when upstream returns malformed or empty text output', function (array $body): void {
    Http::fake([
        '*' => Http::response($body, 200),
    ]);

    expect(fn () => makeGeminiProvider()->generate('sys', 'user'))
        ->toThrow(LLMProviderException::class);
})->with([
    'missing candidates' => [[]],
    'empty parts' => [['candidates' => [['content' => ['parts' => []]]]]],
    'whitespace only text' => [['candidates' => [['content' => ['parts' => [['text' => '   ']]]]]]],
]);
