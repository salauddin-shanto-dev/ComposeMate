# Laravel Backend Architecture Rules

Apply these rules to all code under `backend/`:

1. **Provider Independence:** Controllers, Actions, Form Requests, DTOs, Enums, and `PromptBuilder` must **never** import or reference Gemini-specific classes, URLs, headers, payload keys, or response structures. All vendor-specific logic belongs exclusively in `app/Services/LLM/Providers/`.
2. **Configuration Hygiene:** Never call `env()` outside `config/` files. Read settings via `config('llm.*')` (or injected config values). Never accept `provider`, `model`, or `base_url` overrides from HTTP requests.
3. **Thin Controllers:** Controllers only receive validated Form Requests, construct `WritingRequestDTO`, delegate to `ProcessWritingAction`, and return the standardized JSON payload.
4. **Typed Domain Primitives:** Use `readonly` DTOs (`LLMOptionsDTO`, `LLMResponseDTO`, `WritingRequestDTO`) and PHP 8.2+ backed Enums (`TaskType`, `Tone`, `WritingOperation`).
5. **Prompt Injection Fencing:** Place system instructions in `systemPrompt` and wrap untrusted user text inside `<user_text>...</user_text>` delimiters in `userPrompt`, explicitly instructing the model to treat fenced content as data only.
6. **Centralized, Safe Error Handling:** Map custom `App\Exceptions\LLM\*` exceptions, validation errors, and rate-limit errors centrally in `bootstrap/app.php` to the standardized `{ "error": { "code", "message" } }` JSON envelope. Never leak `LLM_API_KEY`, upstream URLs, raw upstream error payloads, or stack traces in responses or logs.
7. **Deterministic Testing:** Every Pest test must use `Http::fake()`. Tests must **never** perform real network calls to Gemini or any external API.
