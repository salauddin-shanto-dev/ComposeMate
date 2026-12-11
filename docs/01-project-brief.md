# ComposeMate — Project Brief

## 1. Objective
Build **ComposeMate**, a lightweight, production-conscious, provider-independent AI writing assistant using **Laravel 12** (backend API) and **React + TypeScript + Vite** (frontend).

This project is an interview portfolio piece demonstrating clean backend architecture, third-party LLM API integration, error normalization, security hygiene, and automated testing.

## 2. Core MVP Features
1. **Generate Text** — User selects a task type (`professional_email`, `workplace_message`, `job_application`, `customer_support`), provides context/instructions, tone, output language, and optional extra instructions.
2. **Rewrite Text** — User pastes existing text and chooses a target tone (plus optional language/instructions) to rewrite while preserving original meaning.
3. **Improve Grammar & Clarity** — User pastes existing text to fix spelling, grammar, readability, and flow without altering intent.
4. **Regenerate** — Re-run the last request cleanly (canceling any stale in-flight request).
5. **Copy Output** — One-click copy to clipboard with clear visual feedback.

## 3. Tech Stack
- **Backend:** PHP 8.2+, Laravel 12, Laravel HTTP Client, Pest (testing).
- **Frontend:** React 18/19, TypeScript, Vite, native `fetch` API (with `AbortController`), clean responsive CSS (or Tailwind CSS).
- **AI Provider (Initial):** Google Gemini API (free tier) via native REST API.
- **Database / Auth / Queues:** Explicitly excluded from MVP (stateless API).

## 4. Strict Non-Goals (Do Not Implement)
- Authentication, user accounts, billing, or subscriptions.
- Database persistence or saved prompt history.
- Queues, WebSockets, or SSE streaming.
- Multiple live LLM providers in MVP (implement Gemini only; design the abstraction so adding others requires zero business-logic changes).
- Overengineered frontend state libraries (no Redux/Zustand).

## 5. Developer Context & Collaboration Style
- The developer is a mid-level PHP/Laravel engineer strengthening React/TypeScript skills and preparing to defend every design decision in a technical interview.
- Prioritize readable, idiomatic, maintainable code over clever abstractions.
- After completing each task or stage, briefly explain **what was built**, **why it was designed that way**, **how to verify it**, and **what an interviewer might ask**.