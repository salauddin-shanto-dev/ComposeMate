# ComposeMate — Workflow Plan

## 1. Requirement Analysis & Scope Confirmation

**Objective:** Build **ComposeMate**, a stateless, provider-independent AI writing assistant with a **Laravel 12** JSON API (`backend/`) and a **React + TypeScript + Vite** SPA (`frontend/`).

### In Scope (MVP)
- **3 AI Writing Operations:**
  - `POST /api/v1/ai/generate` — Generate text by `task_type`, `context`, `tone`, `language`, and optional `additional_instructions`.
  - `POST /api/v1/ai/rewrite` — Rewrite `text` in a target `tone` and `language` with optional `additional_instructions`.
  - `POST /api/v1/ai/improve` — Fix grammar, spelling, clarity, and flow for `text` in `language` with optional `additional_instructions`.
- **Provider-Independent LLM Layer:** `LLMServiceInterface`, `LLMManager`, `readonly` DTOs, custom domain exceptions, and a single initial adapter (`GeminiProvider`) calling Gemini's native REST API (`:generateContent` with `x-goog-api-key` header).
- **Frontend UX:** Mode switcher (Generate / Rewrite / Improve), tone & language selectors, input & instructions fields, loading state, validation/API error display, one-click Copy with feedback, and Regenerate with `AbortController` request cancellation.
- **Verification & Portfolio Docs:** 10 deterministic Pest test scenarios (`Http::fake()`), strict TypeScript + Vite build check, root `Makefile`, `README.md`, and `docs/INTERVIEW_PREP.md`.

### Strict Non-Goals
- No database, migrations, Eloquent models, or persisted history.
- No authentication, user accounts, billing, or subscriptions.
- No queues, WebSockets, or SSE streaming.
- No additional live LLM providers in MVP (Gemini only; architecture stays open for extension).
- No Redux, Zustand, or Axios.

### Key Architectural Guardrails
1. **Strict Provider Isolation:** Zero Gemini imports, headers, or payload/response keys outside `backend/app/Services/LLM/Providers/`.
2. **Config-Only Environment Access:** Never call `env()` outside `backend/config/`.
3. **Zero Secret Leakage:** `LLM_API_KEY`, upstream URLs, raw upstream error payloads, and stack traces never reach API responses, logs, or frontend bundles.
4. **Prompt Injection Fencing:** System rules live in `systemPrompt`; untrusted user input is fenced in `<user_text>...</user_text>` inside `userPrompt`.
5. **Input & Rate Guards:** Form Request character caps (`max:4000` input, `max:500` instructions), `LLM_MAX_TOKENS`, CORS restricted to `FRONTEND_URL`, and `throttle:ai` (20 req/min/IP).
6. **Plain-Text Frontend Output:** Render AI output as plain text only — never use `dangerouslySetInnerHTML`.

---

## 2. Prerequisite Tool Checks

Before starting `T-01`, confirm local toolchain versions (tracked as `H-01` in `docs/HUMAN_ACTIONS.md`):

```bash
php -v          # Required: PHP 8.2+ (with curl, mbstring, openssl, tokenizer, xml)
composer -V     # Required: Composer 2.x
node -v         # Required: Node.js 20+
npm -v          # Required: npm 10+
```

---

## 3. Dependency Graph & Human Action Gates

Tasks execute strictly sequentially (`T-01` -> `T-15`). Notice that `H-02` and `H-03` (Gemini API key setup) do **not** block Stages 1–6 because all automated backend tests use `Http::fake()`; they gate only `T-14` (live end-to-end smoke test).

```mermaid
flowchart TD
    H01["H-01: Verify PHP 8.2+, Composer, Node 20+, npm"] --> T01

    subgraph S1["Stage 1: Backend Scaffolding & Config"]
        T01["T-01: Scaffold Laravel 12 + Pest"] --> T02["T-02: .env.example, config/llm.php, CORS, throttle:ai"]
    end

    subgraph S2["Stage 2: Provider-Independent LLM Core"]
        T02 --> T03["T-03: LLMServiceInterface, DTOs, LLM Exceptions"]
        T03 --> T04["T-04: GeminiProvider, LLMManager, DI Binding"]
    end

    subgraph S3["Stage 3: Writing Domain & HTTP API"]
        T04 --> T05["T-05: Enums, WritingRequestDTO, PromptBuilder"]
        T05 --> T06["T-06: Form Requests & ProcessWritingAction"]
        T06 --> T07["T-07: Controller, Routes, Centralized JSON Errors"]
    end

    subgraph S4["Stage 4: Automated Testing (Pest)"]
        T07 --> T08["T-08: Unit Tests (LLMManager & GeminiProvider)"]
        T08 --> T09["T-09: Feature Tests (10 Scenarios + Secret Check)"]
    end

    subgraph S5["Stage 5: Frontend Scaffolding & UI"]
        T09 --> T10["T-10: Scaffold React + TS + Vite & Domain Types"]
        T10 --> T11["T-11: WritingForm, OutputPanel & Responsive CSS"]
    end

    subgraph S6["Stage 6: Frontend API & UX"]
        T11 --> T12["T-12: Typed fetch Client with AbortController"]
        T12 --> T13["T-13: Wire App.tsx (Loading, Errors, Copy, Regenerate)"]
    end

    H02["H-02: Create Gemini API Key & Confirm Model"] --> H03["H-03: Set LLM_API_KEY in backend/.env"]
    H03 --> T14
    H04["H-04: Run Live Browser Smoke Test (make dev)"] --> T14

    subgraph S7["Stage 7: E2E Verification & Docs"]
        T13 --> T14["T-14: make check + Live Smoke Test Verification"]
        T14 --> T15["T-15: README.md & docs/INTERVIEW_PREP.md"]
    end
```
