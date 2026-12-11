# ComposeMate

**ComposeMate** is a lightweight, stateless, provider-independent AI writing assistant built with **Laravel 12** (JSON API) and **React + TypeScript + Vite** (SPA).

It is designed as a clean, production-conscious reference architecture demonstrating third-party LLM integration behind a vendor-agnostic interface, strict input validation, prompt-injection fencing, centralized error normalization, request cancellation, and deterministic automated testing.

---

## Screenshots

### Main Interface
![ComposeMate Main Interface](docs/screenshots/main-interface.png)

### Generated Output
![ComposeMate Generated Output](docs/screenshots/generated-output.png)


## Core Features

1. **Generate Text** — Drafts new text (`professional_email`, `workplace_message`, `job_application`, `customer_support`) from context, tone, language, and optional instructions.
2. **Rewrite Text** — Rewrites existing text in a target tone while preserving original meaning.
3. **Improve Grammar & Clarity** — Fixes spelling, grammar, readability, and flow without changing intent.
4. **Regenerate** — Re-runs the last request cleanly while canceling any stale in-flight request via `AbortController`.
5. **One-Click Copy** — Copies generated plain text to the clipboard with visual confirmation.

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 12, Laravel HTTP Client, Pest 3
- **Frontend:** React 19, TypeScript (`strict: true`), Vite, native `fetch` + `AbortController`
- **Initial LLM Provider:** Google Gemini API (native REST `:generateContent`)
- **Explicit Non-Goals (Stateless MVP):** No database, no authentication/billing, no queues/WebSockets/SSE streaming, no Redux/Zustand/Axios.

---

## Architecture & Request Lifecycle

```text
React (Vite / TypeScript)
  -> POST /api/v1/ai/{generate|rewrite|improve}
  -> Laravel Throttle Middleware (throttle:ai — 20 req/min per IP)
  -> Form Request (validation, backed Enums, max:4000 / max:500 caps)
  -> Thin Controller (maps validated payload -> WritingRequestDTO)
  -> ProcessWritingAction + PromptBuilder (systemPrompt + <user_text>-fenced userPrompt)
  -> LLMManager (resolves active LLMServiceInterface from config/llm.php)
  -> GeminiProvider (native REST call via Laravel Http + timeout/error normalization)
  -> LLMResponseDTO -> Standardized JSON Response
```

### Repository Structure

```text
composemate/
├── Makefile                    # One-command setup, dev, test, and check targets
├── README.md                   # Project documentation & provider extension guide
├── docs/                       # Specs, workflow plan, atomic tasks, human actions, interview prep
├── backend/                    # Laravel 12 stateless JSON API
│   ├── app/
│   │   ├── Actions/Writing/ProcessWritingAction.php
│   │   ├── DTOs/{LLMOptionsDTO,LLMResponseDTO,WritingRequestDTO}.php
│   │   ├── Enums/{TaskType,Tone,WritingOperation}.php
│   │   ├── Exceptions/LLM/{LLMException,LLMConfigurationException,LLMProviderException,LLMRateLimitException,LLMTimeoutException}.php
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/WritingAssistantController.php
│   │   │   └── Requests/Api/V1/{GenerateTextRequest,RewriteTextRequest,ImproveTextRequest}.php
│   │   └── Services/
│   │       ├── LLM/{Contracts/LLMServiceInterface,Providers/GeminiProvider,LLMManager}.php
│   │       └── Writing/PromptBuilder.php
│   ├── config/{llm,cors}.php
│   ├── routes/api.php
│   └── tests/
│       ├── Feature/Api/V1/WritingAssistantTest.php
│       └── Unit/Services/LLM/{LLMManagerTest,GeminiProviderTest}.php
└── frontend/                   # React + TypeScript + Vite SPA
    └── src/
        ├── api/writingApi.ts
        ├── components/{WritingForm,OutputPanel}.tsx
        ├── types/writing.ts
        ├── App.tsx
        └── main.tsx
```

---

## Local Setup & Quickstart

### Prerequisites
- PHP 8.2+ (with `curl`, `mbstring`, `openssl`, `tokenizer`, `xml`)
- Composer 2.x
- Node.js 20+ & npm 10+
- A free-tier Gemini API key from [Google AI Studio](https://aistudio.google.com/apikey)

### 1. Install dependencies & initialize `.env` files
```bash
make setup
```

### 2. Configure `backend/.env`
Set your Gemini API key in `backend/.env` (never committed to git):
```env
FRONTEND_URL=http://localhost:5173

LLM_PROVIDER=gemini
LLM_API_KEY=your-gemini-api-key
LLM_BASE_URL=https://generativelanguage.googleapis.com/v1beta
LLM_MODEL=gemini-3.5-flash-lite
LLM_TIMEOUT=30
LLM_TEMPERATURE=0.7
LLM_MAX_TOKENS=1500
```

Frontend configuration (`frontend/.env`, optional — defaults to `http://127.0.0.1:8000`):
```env
VITE_API_BASE_URL=http://127.0.0.1:8000
```

### 3. Start both servers
```bash
make dev
```
- **Laravel API:** `http://127.0.0.1:8000`
- **Vite Frontend:** `http://localhost:5173`
- Press `Ctrl+C` to stop both processes cleanly.

### Available `make` Targets
```bash
make help       # List all targets
make setup      # Install Composer & npm deps, create .env files, generate APP_KEY
make dev        # Run Laravel API and Vite concurrently
make backend    # Run Laravel API only
make frontend   # Run Vite dev server only
make test       # Run Pest test suite (backend)
make check      # Run Pest + TypeScript strict check + Vite production build
```

---

## API Contract Summary

All endpoints live under `/api/v1/ai`, require `Accept: application/json` and `Content-Type: application/json`, and are protected by `throttle:ai` (20 requests/minute per IP).

| Method & Path | Required Fields | Optional Fields |
|---|---|---|
| `POST /api/v1/ai/generate` | `task_type`, `context` (10–4000), `tone`, `language` (<=50) | `additional_instructions` (<=500) |
| `POST /api/v1/ai/rewrite` | `text` (5–4000), `tone`, `language` (<=50) | `additional_instructions` (<=500) |
| `POST /api/v1/ai/improve` | `text` (5–4000), `language` (<=50) | `additional_instructions` (<=500) |

### Standardized Error Mapping
| HTTP | `error.code` | Cause |
|---|---|---|
| `422` | `VALIDATION_ERROR` | Invalid enum, missing/short/oversized input (includes `error.details`) |
| `429` | `RATE_LIMIT_EXCEEDED` | Application `throttle:ai` limit or upstream HTTP 429 |
| `502` | `PROVIDER_ERROR` | Upstream 4xx/5xx, malformed JSON, or empty model output |
| `503` | `SERVICE_MISCONFIGURED` | Empty `LLM_API_KEY` or unsupported `LLM_PROVIDER` |
| `504` | `PROVIDER_TIMEOUT` | Upstream connection/read timeout (`ConnectionException`) |

---

## Security & Reliability Guardrails

- **Zero Secret Exposure:** `LLM_API_KEY` is sent only via the `x-goog-api-key` HTTP header (never in URLs, responses, frontend bundles, or logs). Server-side failure logs record only provider, model, and HTTP/upstream status codes.
- **Prompt Injection Fencing:** System instructions stay in `system_instruction`, while untrusted user text is wrapped in `<user_text>...</user_text>` (with closing-tag escaping to prevent tag breakout).
- **No Client-Controlled Provider Overrides:** Public requests cannot specify `provider`, `model`, or `base_url`.
- **Plain-Text Frontend Rendering:** Output is rendered strictly as React text nodes with `white-space: pre-wrap`—never `dangerouslySetInnerHTML`.
- **Locked-Down CORS:** `backend/config/cors.php` restricts `api/*` to `FRONTEND_URL`.

---

## Testing

All Pest tests use `Http::preventStrayRequests()` and `Http::fake()` so no test ever makes a real network request:

```bash
make test    # Runs 30 Pest unit & feature tests
make check   # Runs Pest + npx tsc --noEmit + npm run build
```

---

## How to Add a New LLM Provider

Because `WritingAssistantController`, `ProcessWritingAction`, `PromptBuilder`, and all Form Requests depend **only** on `LLMServiceInterface` and `LLMResponseDTO`, adding another vendor (e.g., `OpenAICompatibleProvider` or `AnthropicProvider`) requires **zero changes to domain or HTTP code**:

### Step 1: Add provider config in `backend/config/llm.php`
```php
'providers' => [
    'gemini' => [ /* ... */ ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY', ''),
        'base_url' => rtrim((string) env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('LLM_TIMEOUT', 30),
        'temperature' => (float) env('LLM_TEMPERATURE', 0.7),
        'max_tokens' => (int) env('LLM_MAX_TOKENS', 1500),
    ],
],
```

### Step 2: Implement `LLMServiceInterface`
Create `backend/app/Services/LLM/Providers/OpenAICompatibleProvider.php`:
- Implement `generate(string $systemPrompt, string $userPrompt, ?LLMOptionsDTO $options = null): LLMResponseDTO`.
- Inject scalar config via `readonly` constructor properties (never call `env()` inside the adapter).
- Send credentials in the `Authorization: Bearer ...` header via Laravel's `Http::timeout($this->timeout)->acceptJson()`.
- Normalize errors identically:
  - `ConnectionException` -> `LLMTimeoutException` (`504`)
  - HTTP `429` -> `LLMRateLimitException` (`429`)
  - HTTP `4xx`/`5xx`, invalid JSON, or empty content -> `LLMProviderException` (`502`)
- Return `LLMResponseDTO` with normalized `content`, `provider`, `model`, `promptTokens`, `completionTokens`, and `finishReason`.

### Step 3: Register the driver in `backend/app/Services/LLM/LLMManager.php`
Add one `match` arm in `LLMManager::driver()`:
```php
return match ($providerName) {
    'gemini' => $this->createGeminiProvider(),
    'openai' => $this->createOpenAIProvider(),
    default => throw new LLMConfigurationException('The configured AI provider is not supported.'),
};
```

### Step 4: Add unit tests with `Http::fake()`
Create `backend/tests/Unit/Services/LLM/OpenAICompatibleProviderTest.php` mirroring `GeminiProviderTest.php`, then switch `LLM_PROVIDER=openai` in `backend/.env` and run `make check`.
