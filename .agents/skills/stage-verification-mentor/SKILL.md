---
name: stage-verification-mentor
description: Standard end-of-stage workflow to verify code, update docs/TASKS.md, and present a concise technical mentor breakdown with interview Q&As.
---

# Stage Verification & Mentor Breakdown

Run this workflow at the end of every stage (Stages 1–7) before moving to the next stage.

## Checklist
1. **Run Verification Commands:**
   - Backend stages (1–4): run Pest (`cd backend && ./vendor/bin/pest`) and any relevant `php artisan` checks (`route:list`, `config:show llm`).
   - Frontend stages (5–6): run `cd frontend && npx tsc --noEmit && npm run build`.
   - Final stage (7): run `make check` from repo root.
2. **Update Tracker:**
   - Mark completed atomic tasks `[x]` in `docs/TASKS.md` only after their verification commands pass.
3. **Confirm Guardrails:**
   - No `env()` calls outside `config/`.
   - No Gemini-specific symbols outside `backend/app/Services/LLM/Providers/`.
   - No secrets in responses, logs, or frontend code.
4. **Deliver Mentor Breakdown:**
   Present a concise, scannable summary containing these exact four sections:
   - **What was implemented:** Bullet list of files/components built and verified.
   - **Why / trade-offs:** Key architectural decisions and why simpler or alternative options were chosen or rejected.
   - **How to verify locally:** Exact copy-pasteable commands the developer can run to see it working.
   - **2 likely interview Q&As:** Two realistic senior/mid-level interview questions grounded directly in the stage's code, with sharp, defensible answers.
