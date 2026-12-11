# React & TypeScript Frontend Rules

Apply these rules to all code under `frontend/`:

1. **Strict TypeScript:** Keep `strict: true` enabled in `tsconfig.json`. Never use `any` for API payloads, responses, or component props; define explicit interfaces and union types in `src/types/writing.ts`.
2. **Native Fetch & Cancellation:** Use the browser's native `fetch` API inside `src/api/writingApi.ts` with `AbortController` support so new or regenerated requests cancel stale in-flight requests cleanly. Do not add Axios or heavy state libraries (no Redux/Zustand).
3. **Backend-Only AI Calls:** Never call Gemini or any external LLM API directly from the browser. All requests go through the Laravel API (`VITE_API_BASE_URL`, defaulting to `http://127.0.0.1:8000`).
4. **Zero Secrets in Frontend:** Never store, embed, or log `LLM_API_KEY` or any provider credentials in `frontend/` or `VITE_*` variables.
5. **Plain-Text Rendering Only:** Render AI-generated output strictly as plain text (e.g., preserving line breaks via CSS `white-space: pre-wrap`). **Never** use `dangerouslySetInnerHTML` or inject raw HTML/Markdown parsers that execute HTML.
