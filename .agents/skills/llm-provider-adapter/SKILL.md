---
name: llm-provider-adapter
description: Reusable checklist for implementing, wiring, and testing any LLMServiceInterface provider adapter cleanly without leaking vendor specifics into domain code.
---

# LLM Provider Adapter Checklist

Use this checklist when implementing `GeminiProvider` or adding any future provider (e.g., `OpenAICompatibleProvider`, `AnthropicProvider`).

## 1. Configuration (`backend/config/llm.php`)
- Add or verify the provider entry under `providers.<name>` reading exclusively from `env()` inside `config/llm.php`.
- Include: `api_key`, `base_url`, `model`, `timeout`, `temperature`, `max_tokens`.
- Never expose raw keys or allow runtime overrides from user input.

## 2. Adapter Implementation (`backend/app/Services/LLM/Providers/<Name>Provider.php`)
- Implement `App\Services\LLM\Contracts\LLMServiceInterface`:
  `generate(string $systemPrompt, string $userPrompt, ?LLMOptionsDTO $options = null): LLMResponseDTO`
- Inject configuration via constructor (`readonly` properties) — do not call `env()` or `config()` inside the provider if values are passed from `LLMManager`.
- Use Laravel's `Http::timeout($this->timeout)->acceptJson()` client.
- Pass credentials in HTTP headers (e.g., `x-goog-api-key` or `Authorization: Bearer`), **never** in query strings.
- Translate `systemPrompt`, `userPrompt`, and `LLMOptionsDTO` into the vendor's native JSON payload.

## 3. Error & Response Normalization
- Catch `Illuminate\Http\Client\ConnectionException` -> throw `LLMTimeoutException`.
- Map HTTP `429` -> throw `LLMRateLimitException`.
- Map HTTP `401`, `403`, `4xx`, `5xx` -> throw `LLMProviderException` (never include API keys or raw upstream bodies in the exception message).
- Validate parsed JSON contains non-empty generated text; if missing/malformed/empty -> throw `LLMProviderException`.
- Return a populated `LLMResponseDTO` (`content`, `provider`, `model`, `promptTokens`, `completionTokens`, `finishReason`).

## 4. Manager Registration (`backend/app/Services/LLM/LLMManager.php`)
- Resolve the active provider from `config('llm.default')`.
- Validate that the provider is supported and `api_key` is non-empty; otherwise throw `LLMConfigurationException`.
- Return the `LLMServiceInterface` instance.

## 5. Unit Tests (`backend/tests/Unit/Services/LLM/<Name>ProviderTest.php`)
- Use `Http::fake()` exclusively (zero real network calls).
- Cover: happy path + request payload/header assertions, `ConnectionException` -> `LLMTimeoutException`, HTTP `429` -> `LLMRateLimitException`, HTTP `401`/`500` -> `LLMProviderException`, malformed/empty response -> `LLMProviderException`, and secret non-leakage.
