# ComposeMate — Atomic Execution Tracker

Follow tasks strictly in order (`T-01` -> `T-15`). Never mark a task `[x]` until its verification command passes cleanly. At the end of each stage, run the `.agents/skills/stage-verification-mentor/SKILL.md` workflow.

---

## Stage 1: Laravel 12 Scaffolding, Config, CORS & Rate Limiting

- [x] **T-01: Scaffold Laravel 12 API backend and install Pest**
  - **Depends on:** `H-01`
  - **Shell commands:**
    ```bash
    composer create-project laravel/laravel:^12.0 backend --no-interaction
    cd backend && php artisan install:api --without-migration-prompt --no-interaction
    cd backend && composer require pestphp/pest --dev --with-all-dependencies --no-interaction
    cd backend && ./vendor/bin/pest --init --no-interaction
    ```
  - **Files to create/modify:**
    - `backend/` (Laravel 12 skeleton, `routes/api.php`, `tests/Pest.php`, `phpunit.xml`)
  - **Verification:**
    ```bash
    cd backend && php artisan --version && ./vendor/bin/pest
    ```

- [x] **T-02: Configure `.env.example`, `config/llm.php`, CORS, and named `throttle:ai` rate limiter**
  - **Depends on:** `T-01`
  - **Shell commands:**
    ```bash
    cd backend && php artisan config:publish cors
    ```
  - **Files to create/modify:**
    - `backend/.env.example` (add `LLM_PROVIDER`, `LLM_API_KEY`, `LLM_BASE_URL`, `LLM_MODEL`, `LLM_TIMEOUT`, `LLM_TEMPERATURE`, `LLM_MAX_TOKENS`, `FRONTEND_URL`)
    - `backend/config/llm.php` (create provider-agnostic LLM config reading exclusively from `env()`)
    - `backend/config/cors.php` (restrict `allowed_origins` to `[env('FRONTEND_URL', 'http://localhost:5173')]` for `api/*`)
    - `backend/app/Providers/AppServiceProvider.php` (define `RateLimiter::for('ai', ...)` at 20 requests/min per IP)
  - **Verification:**
    ```bash
    cd backend && php artisan config:show llm && php artisan config:show cors
    ```

---

## Stage 2: Provider-Independent LLM Core

- [x] **T-03: Create `LLMServiceInterface`, `readonly` LLM DTOs, and custom LLM exception hierarchy**
  - **Depends on:** `T-02`
  - **Shell commands:**
    ```bash
    mkdir -p backend/app/Services/LLM/Contracts backend/app/DTOs backend/app/Exceptions/LLM
    ```
  - **Files to create/modify:**
    - `backend/app/Services/LLM/Contracts/LLMServiceInterface.php`
    - `backend/app/DTOs/LLMOptionsDTO.php`
    - `backend/app/DTOs/LLMResponseDTO.php`
    - `backend/app/Exceptions/LLM/LLMException.php`
    - `backend/app/Exceptions/LLM/LLMConfigurationException.php`
    - `backend/app/Exceptions/LLM/LLMRateLimitException.php`
    - `backend/app/Exceptions/LLM/LLMTimeoutException.php`
    - `backend/app/Exceptions/LLM/LLMProviderException.php`
  - **Verification:**
    ```bash
    find backend/app/Services/LLM/Contracts backend/app/DTOs backend/app/Exceptions/LLM -name '*.php' -exec php -l {} +
    ```

- [x] **T-04: Implement `GeminiProvider`, `LLMManager`, and service container binding**
  - **Depends on:** `T-03`
  - **Shell commands:**
    ```bash
    mkdir -p backend/app/Services/LLM/Providers
    ```
  - **Files to create/modify:**
    - `backend/app/Services/LLM/Providers/GeminiProvider.php` (native REST `{base_url}/models/{model}:generateContent`, `x-goog-api-key` header, timeout & error normalization)
    - `backend/app/Services/LLM/LLMManager.php` (resolves `config('llm.default')`, validates provider & API key, returns `LLMServiceInterface`)
    - `backend/app/Providers/AppServiceProvider.php` (bind `LLMServiceInterface` via `LLMManager`)
  - **Verification:**
    ```bash
    php -l backend/app/Services/LLM/Providers/GeminiProvider.php && php -l backend/app/Services/LLM/LLMManager.php && cd backend && php artisan about
    ```

---

## Stage 3: Writing Domain & HTTP API Layer

- [ ] **T-05: Create backed Enums, `WritingRequestDTO`, and `PromptBuilder` with `<user_text>` fencing**
  - **Depends on:** `T-04`
  - **Shell commands:**
    ```bash
    mkdir -p backend/app/Enums backend/app/Services/Writing
    ```
  - **Files to create/modify:**
    - `backend/app/Enums/TaskType.php`
    - `backend/app/Enums/Tone.php`
    - `backend/app/Enums/WritingOperation.php`
    - `backend/app/DTOs/WritingRequestDTO.php`
    - `backend/app/Services/Writing/PromptBuilder.php` (builds `systemPrompt` and `<user_text>`-fenced `userPrompt` for `generate`, `rewrite`, `improve`)
  - **Verification:**
    ```bash
    find backend/app/Enums backend/app/Services/Writing backend/app/DTOs -name '*.php' -exec php -l {} +
    ```

- [ ] **T-06: Create Form Requests and `ProcessWritingAction`**
  - **Depends on:** `T-05`
  - **Shell commands:**
    ```bash
    mkdir -p backend/app/Http/Requests/Api/V1 backend/app/Actions/Writing
    ```
  - **Files to create/modify:**
    - `backend/app/Http/Requests/Api/V1/GenerateTextRequest.php`
    - `backend/app/Http/Requests/Api/V1/RewriteTextRequest.php`
    - `backend/app/Http/Requests/Api/V1/ImproveTextRequest.php`
    - `backend/app/Actions/Writing/ProcessWritingAction.php`
  - **Verification:**
    ```bash
    find backend/app/Http/Requests/Api/V1 backend/app/Actions/Writing -name '*.php' -exec php -l {} +
    ```

- [ ] **T-07: Implement `WritingAssistantController`, `/api/v1/ai/*` routes, and centralized JSON exception rendering**
  - **Depends on:** `T-06`
  - **Shell commands:**
    ```bash
    mkdir -p backend/app/Http/Controllers/Api/V1
    ```
  - **Files to create/modify:**
    - `backend/app/Http/Controllers/Api/V1/WritingAssistantController.php`
    - `backend/routes/api.php` (register `POST /v1/ai/{generate,rewrite,improve}` with `throttle:ai`)
    - `backend/bootstrap/app.php` (centralized JSON rendering for `ValidationException` -> `422`, `ThrottleRequestsException` -> `429`, `LLMConfigurationException` -> `503`, `LLMRateLimitException` -> `429`, `LLMTimeoutException` -> `504`, `LLMProviderException` -> `502`, with zero secret leakage)
  - **Verification:**
    ```bash
    cd backend && php artisan route:list --path=api/v1/ai
    ```

---

## Stage 4: Automated Testing (Pest with `Http::fake()`)

- [ ] **T-08: Write Pest unit tests for `LLMManager` and `GeminiProvider`**
  - **Depends on:** `T-07`
  - **Shell commands:**
    ```bash
    mkdir -p backend/tests/Unit/Services/LLM
    ```
  - **Files to create/modify:**
    - `backend/tests/Unit/Services/LLM/LLMManagerTest.php` (resolves `gemini`, throws `LLMConfigurationException` on unknown provider or empty API key)
    - `backend/tests/Unit/Services/LLM/GeminiProviderTest.php` (native REST payload & `x-goog-api-key` header assertion, `ConnectionException` -> `LLMTimeoutException`, HTTP `429` -> `LLMRateLimitException`, HTTP `401`/`500` & empty/malformed body -> `LLMProviderException`, secret non-leakage)
  - **Verification:**
    ```bash
    cd backend && ./vendor/bin/pest tests/Unit/Services/LLM
    ```

- [ ] **T-09: Write Pest feature tests for `/api/v1/ai/*` covering all 10 required scenarios**
  - **Depends on:** `T-08`
  - **Shell commands:**
    ```bash
    mkdir -p backend/tests/Feature/Api/V1
    ```
  - **Files to create/modify:**
    - `backend/tests/Feature/Api/V1/WritingAssistantTest.php` (generate, rewrite, improve happy paths; 422 validation errors for invalid enum/empty/oversized input; 503 missing API key; 504 timeout; 429 upstream rate limit; 502 malformed/empty/5xx upstream response; security assertion that `LLM_API_KEY` never appears in any response)
  - **Verification:**
    ```bash
    cd backend && ./vendor/bin/pest
    ```

---

## Stage 5: Frontend Scaffolding & UI Components

- [ ] **T-10: Scaffold React + TypeScript + Vite app and define domain types**
  - **Depends on:** `H-01`, `T-09`
  - **Shell commands:**
    ```bash
    npm create vite@latest frontend -- --template react-ts
    cd frontend && npm install
    ```
  - **Files to create/modify:**
    - `frontend/.env.example` (`VITE_API_BASE_URL=http://127.0.0.1:8000`)
    - `frontend/tsconfig.app.json` (ensure `strict: true`)
    - `frontend/src/types/writing.ts` (`WritingOperation`, `TaskType`, `Tone`, request/response interfaces, `ApiError` type, UI option constants)
  - **Verification:**
    ```bash
    cd frontend && npx tsc --noEmit
    ```

- [ ] **T-11: Build `WritingForm`, `OutputPanel`, and responsive CSS styling**
  - **Depends on:** `T-10`
  - **Shell commands:**
    ```bash
    mkdir -p frontend/src/components
    ```
  - **Files to create/modify:**
    - `frontend/src/components/WritingForm.tsx` (mode tabs for Generate/Rewrite/Improve, task type selector for Generate, tone selector for Generate/Rewrite, language selector, text/context textarea with character counter, optional instructions input, submit button, inline validation/error banner)
    - `frontend/src/components/OutputPanel.tsx` (plain-text-only output rendering with `white-space: pre-wrap`, loading state, provider/model/usage metadata, Copy button with copied feedback, Regenerate button)
    - `frontend/src/App.css` and `frontend/src/index.css` (clean, responsive layout)
  - **Verification:**
    ```bash
    cd frontend && npx tsc --noEmit && npm run build
    ```

---

## Stage 6: Frontend API Integration & UX

- [ ] **T-12: Implement typed `fetch` API client with `AbortController` support**
  - **Depends on:** `T-11`
  - **Shell commands:**
    ```bash
    mkdir -p frontend/src/api
    ```
  - **Files to create/modify:**
    - `frontend/src/api/writingApi.ts` (typed `generateText`, `rewriteText`, `improveText` functions using native `fetch`, `AbortSignal`, `VITE_API_BASE_URL`, and normalized `WritingApiError` parsing for `422` field details and `429`/`502`/`503`/`504` errors)
  - **Verification:**
    ```bash
    cd frontend && npx tsc --noEmit
    ```

- [ ] **T-13: Connect `App.tsx` to Laravel API with loading, error, copy, and regenerate UX**
  - **Depends on:** `T-12`
  - **Shell commands:**
    ```bash
    cd frontend && npx tsc --noEmit && npm run build
    ```
  - **Files to create/modify:**
    - `frontend/src/App.tsx` (manages `AbortController` ref so new submits or Regenerate cancel stale in-flight requests cleanly, stores last submitted payload for Regenerate, handles loading/error/output states, cleans up abort controller on unmount)
  - **Verification:**
    ```bash
    cd frontend && npx tsc --noEmit && npm run build
    ```

---

## Stage 7: End-to-End Verification, README & Interview Prep

- [ ] **T-14: Run full automated check suite (`make check`) and verify live end-to-end smoke test**
  - **Depends on:** `T-13`, `H-02`, `H-03`, `H-04`
  - **Shell commands:**
    ```bash
    make check
    ```
  - **Files to create/modify:**
    - None (fix any integration issues discovered during `make check` or `H-04` smoke testing)
  - **Verification:**
    ```bash
    make check
    ```
    Plus developer confirmation of `H-04` (Generate, Rewrite, Improve, Copy, Regenerate working live in `http://localhost:5173`).

- [ ] **T-15: Author `README.md` and `docs/INTERVIEW_PREP.md`**
  - **Depends on:** `T-14`
  - **Shell commands:**
    ```bash
    make check
    ```
  - **Files to create/modify:**
    - `README.md` (overview, architecture & request lifecycle, local setup via `make`, `.env` configuration, API contract summary, testing, and step-by-step guide to adding a new provider such as `OpenAICompatibleProvider` or `AnthropicProvider`)
    - `docs/INTERVIEW_PREP.md` (grounded technical interview Q&As covering provider independence, error normalization, prompt injection fencing, rate limiting, `AbortController`, and testing with `Http::fake()`)
  - **Verification:**
    ```bash
    test -s README.md && test -s docs/INTERVIEW_PREP.md && make check
    ```
