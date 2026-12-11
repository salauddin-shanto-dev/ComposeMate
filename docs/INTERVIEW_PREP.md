# ComposeMate — Technical Interview Preparation

This guide summarizes the highest-signal interview questions grounded directly in ComposeMate's implementation.

---

## 1. Architecture & Provider Independence

### Q1: How did you keep ComposeMate independent of Google Gemini?
**Answer:**  
All writing domain code (`WritingAssistantController`, `ProcessWritingAction`, `PromptBuilder`, DTOs, Enums, Form Requests) depends exclusively on `App\Services\LLM\Contracts\LLMServiceInterface` and immutable `LLMOptionsDTO` / `LLMResponseDTO`.  
Vendor-specific details—endpoint path (`:generateContent`), `x-goog-api-key` header, `system_instruction`/`contents` payload structure, and `candidates`/`usageMetadata` parsing—exist **only** inside `GeminiProvider`. `LLMManager` reads `config('llm.default')` and constructs the configured driver. Adding OpenAI or Anthropic requires adding a config entry, one adapter class, and one `match` arm in `LLMManager` with zero changes to controllers or actions.

### Q2: Why call Gemini's native REST API instead of using an OpenAI-compatible shim or a vendor SDK?
**Answer:**  
Using Laravel's built-in `Http` client against Gemini's native REST API demonstrates true protocol translation inside the adapter, avoids adding third-party SDK dependencies that can lag behind API changes, and makes deterministic testing trivial via `Http::fake()` and `Http::preventStrayRequests()`.

### Q3: Why bind `LLMServiceInterface` using `bind()` instead of `singleton()` in `AppServiceProvider`?
**Answer:**  
`LLMManager` is a singleton, but `LLMServiceInterface` is resolved through `$app->make(LLMManager::class)->driver()` via `bind()`. That keeps driver instantiation cheap and ensures runtime config changes (especially in Pest tests switching `llm.default` or clearing `api_key`) take effect immediately without stale cached instances.

---

## 2. Error Handling, Security & Validation

### Q4: How do you handle upstream LLM failures without leaking sensitive details to the frontend?
**Answer:**  
`GeminiProvider` normalizes every failure mode into typed domain exceptions under `App\Exceptions\LLM\`:
- `ConnectionException` -> `LLMTimeoutException` (`504 PROVIDER_TIMEOUT`)
- HTTP `429` -> `LLMRateLimitException` (`429 RATE_LIMIT_EXCEEDED`)
- HTTP `401`/`403`/`404`/`5xx`, malformed JSON, or empty output -> `LLMProviderException` (`502 PROVIDER_ERROR`)
- Missing `LLM_API_KEY` or unsupported provider -> `LLMConfigurationException` (`503 SERVICE_MISCONFIGURED`)

Each exception defines `statusCode()`, `errorCode()`, and a safe `publicMessage()`, and `bootstrap/app.php` renders them into `{ "error": { "code", "message" } }`. Raw upstream bodies, URLs, and API keys are never returned to clients or logged; server logs record only provider, model, HTTP status, and upstream status code. Our Pest suite explicitly injects the API key into faked upstream error bodies and asserts it never appears in any response.

### Q5: Why does `WritingAssistantController` inject `ProcessWritingAction` in method parameters instead of the constructor?
**Answer:**  
Laravel resolves controller constructor dependencies *before* validating Form Requests. If `LLM_API_KEY` were empty and `ProcessWritingAction` (which depends on `LLMServiceInterface`) were constructor-injected, an invalid request would fail with `503 SERVICE_MISCONFIGURED` instead of `422 VALIDATION_ERROR`. Method injection resolves `GenerateTextRequest` first (validating input), and only then resolves `ProcessWritingAction` -> `LLMManager::driver()`.

### Q6: How do you mitigate prompt injection and XSS?
**Answer:**  
Defense-in-depth across backend and frontend:
1. **Input caps:** Form Requests cap `context`/`text` at 4,000 chars and `additional_instructions` at 500 chars.
2. **Role separation & fencing:** `PromptBuilder` puts behavioral rules in `system_instruction` and wraps untrusted input in `<user_text>...</user_text>` (and `<additional_instructions>...</additional_instructions>`), escaping any closing tags (`</user_text>` -> `&lt;/user_text&gt;`) to prevent delimiter breakout.
3. **Plain-text rendering:** `OutputPanel.tsx` renders `{result.output}` as a React text node with `white-space: pre-wrap`—never `dangerouslySetInnerHTML`—so even adversarial HTML/JS returned by a model cannot execute.

### Q7: Why have a Laravel `throttle:ai` rate limiter if the LLM provider already rate-limits requests?
**Answer:**  
Application-level rate limiting (`20 req/min` per IP) protects our free-tier/paid quota from runaway clients or abuse, fails fast locally with a clean `429 RATE_LIMIT_EXCEEDED` before spending an outbound HTTP request, and stays consistent even if we swap providers later.

---

## 3. Frontend (React + TypeScript)

### Q8: Why use `AbortController` with native `fetch` in `App.tsx` and `writingApi.ts`?
**Answer:**  
LLM responses can take several seconds. If a user clicks **Regenerate** or submits a new prompt while a prior request is still in flight, the older response could arrive *after* the newer one and overwrite fresh output (an out-of-order race condition). Storing an `AbortController` in a `useRef` lets us abort the previous request immediately, ignore `AbortError`, and guard state updates (`if (abortControllerRef.current === controller)`) so a canceled request can never overwrite results or prematurely clear `isLoading`. We also abort on component unmount.

### Q9: Why use string union types instead of TypeScript `enum` in `src/types/writing.ts`?
**Answer:**  
String literal unions (`'generate' | 'rewrite' | 'improve'`) match the exact JSON contract from Laravel's PHP backed Enums, provide full autocomplete and exhaustive `switch` checking under `strict: true`, and erase completely at compile time (`erasableSyntaxOnly: true`) with zero runtime JS overhead.

---

## 4. Testing & Production Scaling Trade-offs

### Q10: How do you guarantee automated tests never hit the live Gemini API?
**Answer:**  
Every Pest test calls `Http::preventStrayRequests()` in `beforeEach()` and defines explicit `Http::fake()` stubs. Any unmocked outbound HTTP call immediately fails the test suite. All 30 unit and feature tests run deterministically in ~0.35s without requiring an internet connection or API key.

### Q11: What would you change first if ComposeMate needed to scale to thousands of concurrent users?
**Answer:**  
1. **Shared rate-limit store:** Switch `CACHE_STORE` from `file` to Redis so `throttle:ai` enforces limits consistently across multiple app instances.
2. **Per-user auth & quotas:** Introduce authentication and token/request budgets per user (backed by a database) rather than IP-only throttling.
3. **Streaming (SSE) or async jobs:** Add Server-Sent Events for lower perceived time-to-first-token on long generations, while keeping the same `LLMServiceInterface` boundary (e.g., adding a `stream()` method or separate streaming contract).
4. **Observability:** Emit structured latency, token-usage, and error-rate metrics per provider/model so we can detect provider degradation and fail over cleanly.
