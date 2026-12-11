# ComposeMate — Human Actions (Developer-Only Steps)

These steps require your local environment, external accounts, secrets, or live browser interaction and cannot be performed autonomously by the agent.

---

## `H-01` — Verify Local Toolchain Prerequisites
- **Blocks:** `T-01` (Laravel 12 scaffolding) and `T-10` (React + Vite scaffolding)
- **Steps:**
  1. Run the following checks in your terminal:
     ```bash
     php -v
     composer -V
     node -v
     npm -v
     ```
  2. Confirm:
     - **PHP** is `8.2+` (with `curl`, `mbstring`, `openssl`, `tokenizer`, `xml` extensions enabled)
     - **Composer** is `2.x`
     - **Node.js** is `20+`
     - **npm** is `10+`
  3. Install or upgrade any missing tool before approving `T-01`.

---

## `H-02` — Generate a Free-Tier Gemini API Key & Confirm Model Name
- **Blocks:** `H-03` and `T-14` (does **not** block Stages 1–6, which use `Http::fake()`)
- **Steps:**
  1. Open [Google AI Studio](https://aistudio.google.com/apikey) and sign in with your Google account.
  2. Click **Create API key** and copy the generated key.
  3. Confirm the currently active free-tier Gemini Flash model ID (expected default: `gemini-3.5-flash-lite`) in the Google AI Studio model list or Gemini API docs.
  4. Keep the key private — never paste it into chat, git commits, or frontend files.

---

## `H-03` — Configure `LLM_API_KEY` in `backend/.env`
- **Blocks:** `T-14` (live end-to-end smoke test)
- **Steps:**
  1. Ensure `backend/.env` exists (created automatically by `make setup` or copied from `backend/.env.example`).
  2. Open `backend/.env` locally and set:
     ```env
     LLM_PROVIDER=gemini
     LLM_API_KEY=your-real-gemini-api-key-here
     LLM_BASE_URL=https://generativelanguage.googleapis.com/v1beta
     LLM_MODEL=gemini-3.5-flash-lite
     LLM_TIMEOUT=30
     LLM_TEMPERATURE=0.7
     LLM_MAX_TOKENS=1500
     FRONTEND_URL=http://localhost:5173
     ```
  3. Confirm `backend/.env` is ignored by git:
     ```bash
     git status
     ```
     (`backend/.env` must **not** appear as untracked or staged.)

---

## `H-04` — Run the Final Live Browser Smoke Test
- **Blocks:** `T-14` sign-off
- **Steps:**
  1. Start both servers from the repo root:
     ```bash
     make dev
     ```
  2. Open `http://localhost:5173` in your browser.
  3. Verify all 5 core user flows end-to-end:
     - **Generate:** Choose `Professional Email`, enter context, pick tone/language, submit, confirm clean output.
     - **Rewrite:** Switch to `Rewrite`, paste casual text, pick `Formal`, submit, confirm rewritten output.
     - **Improve:** Switch to `Improve`, paste text with grammar errors, submit, confirm corrected output.
     - **Copy:** Click **Copy**, confirm visual confirmation feedback and clipboard content.
     - **Regenerate:** Click **Regenerate** (and test clicking rapidly to confirm previous in-flight request is canceled cleanly without stale output flashing).
  4. Press `Ctrl+C` in the terminal running `make dev` and confirm both Laravel (`127.0.0.1:8000`) and Vite (`localhost:5173`) stop cleanly with no orphaned processes.
