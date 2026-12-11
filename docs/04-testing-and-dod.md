# ComposeMate — Testing, Developer Experience & Definition of Done

## 1. Automated Testing Requirements (Pest)
All tests must use `Http::fake()`. **No test may make real network calls to Gemini.**

Minimum required test cases:
1. Successful text generation (`POST /api/v1/ai/generate`) returns normalized JSON structure.
2. Successful text rewriting (`POST /api/v1/ai/rewrite`) preserves normalized structure and sends correct prompt.
3. Successful grammar/clarity improvement (`POST /api/v1/ai/improve`).
4. Input validation failures return `422` (`VALIDATION_ERROR`) for invalid enum, empty text, or oversized input.
5. Provider resolution via `LLMManager` based on `config('llm.default')` (including unknown provider error).
6. Missing API credentials (`LLM_API_KEY=''`) returns `503` (`SERVICE_MISCONFIGURED`).
7. Provider timeout (`ConnectionException`) returns `504` (`PROVIDER_TIMEOUT`).
8. Provider rate-limit (`429` from upstream) returns `429` (`RATE_LIMIT_EXCEEDED`).
9. Unexpected/malformed/empty provider response returns `502` (`PROVIDER_ERROR`).
10. Security assertion: configured `LLM_API_KEY` never appears anywhere in success or error response bodies.

## 2. Frontend Verification Requirements
- TypeScript strict check passes (`npx tsc --noEmit`).
- Production build succeeds (`npm run build`).
- UI covers all 3 modes (Generate, Rewrite, Improve), tone selector, language selector, text input, optional instructions, loading state, validation/API error display, Copy button, and Regenerate button (canceling prior in-flight requests via `AbortController`).

## 3. Root `Makefile` Developer Experience
Provide a root `Makefile` so the developer can manage the full stack with single commands:
- `make help` — List available commands.
- `make setup` — Install backend (Composer) and frontend (npm) dependencies and copy `.env.example` files if missing.
- `make dev` — Run Laravel API (`127.0.0.1:8000`) and Vite frontend (`localhost:5173`) concurrently with clean Ctrl+C shutdown.
- `make backend` / `make frontend` — Run each service individually.
- `make test` — Run Pest test suite.
- `make check` — Run Pest tests + frontend TypeScript check + frontend build.

## 4. Final Deliverables (Definition of Done)
- Working Laravel 12 + React/TS end-to-end application.
- Passing Pest test suite + clean TypeScript build.
- Root `Makefile` verified.
- `README.md` covering setup, `.env` configuration, request lifecycle, and a step-by-step guide to adding another provider (e.g., `OpenAICompatibleProvider` or `AnthropicProvider`).
- `docs/INTERVIEW_PREP.md` summarizing real interview Q&A grounded in the implemented codebase.