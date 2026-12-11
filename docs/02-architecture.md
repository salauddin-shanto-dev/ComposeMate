# ComposeMate — Architecture & Engineering Standards

## 1. High-Level Request Lifecycle
```text
React (Vite/TS)
  -> POST /api/v1/ai/{generate|rewrite|improve}
  -> Laravel Throttle Middleware (rate limit)
  -> Form Request (validation, enums, character caps)
  -> Thin Controller (maps validated payload -> WritingRequestDTO)
  -> ProcessWritingAction + PromptBuilder (builds systemPrompt + fenced userPrompt)
  -> LLMManager (resolves configured LLMServiceInterface from config/llm.php)
  -> GeminiProvider (native REST call via Laravel Http client + error normalization)
  -> LLMResponseDTO -> Standardized JSON Response
```

## 2. Provider-Independent LLM Abstraction (Critical Requirement)
Controllers, Actions, Form Requests, and Prompts must **never** import or reference Gemini-specific classes, payload structures, or response keys.

### Core Components
- `app/Services/LLM/Contracts/LLMServiceInterface.php`
  - `generate(string $systemPrompt, string $userPrompt, ?LLMOptionsDTO $options = null): LLMResponseDTO`
- `app/DTOs/LLMOptionsDTO.php` — `readonly` DTO (`temperature`, `maxTokens`).
- `app/DTOs/LLMResponseDTO.php` — `readonly` DTO (`content`, `provider`, `model`, `promptTokens`, `completionTokens`, `finishReason`).
- `app/Services/LLM/LLMManager.php` — Resolves the active provider from `config('llm.default')`, validates required config/API key, and returns an `LLMServiceInterface` instance. Bound via `AppServiceProvider`.
- `app/Services/LLM/Providers/GeminiProvider.php` — Implements `LLMServiceInterface` against Gemini's **native REST API**:
  - Endpoint: `{base_url}/models/{model}:generateContent`
  - Auth header: `x-goog-api-key: {api_key}` (never in query string or logs).
  - Request maps `systemPrompt` -> `system_instruction` and `userPrompt` -> `contents`.
  - Response extracts `candidates[0].content.parts[0].text` and `usageMetadata`.
  - *Why native over OpenAI-compatible endpoint:* Demonstrates true protocol translation in the adapter; avoids beta quirks; makes adding an `OpenAICompatibleProvider` later a clean, documented extension path.

### Configuration (`config/llm.php`)
- Never call `env()` outside `config/` files.
- Required environment variables (documented in `backend/.env.example`):
```env
LLM_PROVIDER=gemini
LLM_API_KEY=
LLM_BASE_URL=[https://generativelanguage.googleapis.com/v1beta](https://generativelanguage.googleapis.com/v1beta)
LLM_MODEL=gemini-2.5-flash
LLM_TIMEOUT=30
LLM_TEMPERATURE=0.7
LLM_MAX_TOKENS=1500
```

### Custom Domain Exceptions (`app/Exceptions/LLM/`)
- `LLMException` (base)
- `LLMConfigurationException` -> HTTP `503` (`SERVICE_MISCONFIGURED`)
- `LLMRateLimitException` -> HTTP `429` (`RATE_LIMIT_EXCEEDED`)
- `LLMTimeoutException` -> HTTP `504` (`PROVIDER_TIMEOUT`)
- `LLMProviderException` -> HTTP `502` (`PROVIDER_ERROR`) — covers 401/403/5xx, malformed JSON, and empty output.

## 3. Target Folder Structure
```text
composemate/
├── Makefile
├── README.md
├── docs/
├── backend/                              # Laravel 12 API
│   ├── app/
│   │   ├── Actions/Writing/ProcessWritingAction.php
│   │   ├── DTOs/{LLMOptionsDTO,LLMResponseDTO,WritingRequestDTO}.php
│   │   ├── Enums/{TaskType,Tone,WritingOperation}.php
│   │   ├── Exceptions/LLM/{LLMException,LLMConfigurationException,LLMProviderException,LLMRateLimitException,LLMTimeoutException}.php
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/WritingAssistantController.php
│   │   │   └── Requests/Api/V1/{GenerateTextRequest,RewriteTextRequest,ImproveTextRequest}.php
│   │   └── Services/
│   │       ├── LLM/
│   │       │   ├── Contracts/LLMServiceInterface.php
│   │       │   ├── Providers/GeminiProvider.php
│   │       │   └── LLMManager.php
│   │       └── Writing/PromptBuilder.php
│   ├── config/llm.php
│   ├── routes/api.php
│   └── tests/
│       ├── Feature/Api/V1/WritingAssistantTest.php
│       └── Unit/Services/LLM/{LLMManagerTest,GeminiProviderTest}.php
└── frontend/                             # React + TypeScript + Vite
    └── src/
        ├── api/writingApi.ts
        ├── components/{WritingForm,OutputPanel}.tsx
        ├── types/writing.ts
        ├── App.tsx
        └── main.tsx
```

## 4. Security & Reliability Rules
1. **Zero Secret Exposure:** Never send `LLM_API_KEY`, upstream URLs, raw upstream errors, or stack traces to the frontend or logs.
2. **Prompt Injection Fencing:** Place behavioral instructions in `systemPrompt` and wrap untrusted user text inside `<user_text>...</user_text>` tags in `userPrompt`, explicitly instructing the model to treat delimited text as data only.
3. **Input & Output Caps:** Enforce strict character limits in Form Requests (`max:4000` for input text/context, `max:500` for additional instructions) and `LLM_MAX_TOKENS` in provider config.
4. **Rate Limiting:** Apply named Laravel rate limiter (`throttle:ai`, e.g., 20 requests/min per IP) on `/api/v1/ai/*`.
5. **No User-Controlled Provider Overrides:** Never accept `provider`, `model`, or `base_url` from public request payloads.
6. **CORS:** Restrict `config/cors.php` to the configured frontend origin (`FRONTEND_URL`, default `http://localhost:5173`).
7. **Safe Frontend Rendering:** Render generated text as plain text only. Never use `dangerouslySetInnerHTML`.