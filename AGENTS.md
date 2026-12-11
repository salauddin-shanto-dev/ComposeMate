# ComposeMate — Agent Workspace Guide

## Project Summary
**ComposeMate** is a lightweight, production-conscious, provider-independent AI writing assistant built as an interview-ready portfolio application. It supports three stateless writing operations (`generate`, `rewrite`, `improve`) plus regenerate and one-click copy.

## Tech Stack
- **Backend:** PHP 8.2+, Laravel 12, Laravel HTTP Client, Pest (testing)
- **Frontend:** React 18/19, TypeScript (strict), Vite, native `fetch` + `AbortController`
- **Initial LLM Provider:** Google Gemini API (native REST API, free tier)

## Strict Non-Goals (Never Implement)
- No database, migrations, Eloquent models, or saved prompt history
- No authentication, user accounts, billing, or subscriptions
- No queues, WebSockets, or SSE streaming
- No additional live LLM providers in MVP (Gemini only, behind a provider-agnostic interface)
- No heavy frontend state libraries (no Redux, Zustand, etc.)

## Repository Layout
```text
composemate/
├── AGENTS.md                   # This file
├── Makefile                    # Full-stack dev, setup, test, and check targets
├── README.md                   # Project docs & guide to adding new LLM providers
├── .agents/
│   ├── rules/                  # Persistent architectural & execution rules
│   └── skills/                 # Reusable stage verification & adapter skills
├── docs/                       # Specs, workflow plan, atomic tasks, human actions, interview prep
├── backend/                    # Laravel 12 stateless JSON API
└── frontend/                   # React + TypeScript + Vite SPA
```

## Source of Truth & Execution Order
1. Architectural specs live in `docs/01-project-brief.md` through `docs/04-testing-and-dod.md`.
2. **Always follow `docs/TASKS.md` strictly in order (`T-01`, `T-02`, ...).**
3. Check `docs/HUMAN_ACTIONS.md` before executing any task that depends on a developer-only step (`H-01`..`H-04`).
4. Never mark a task `[x]` in `docs/TASKS.md` until its objective verification command passes.
5. At the end of every stage, apply `.agents/skills/stage-verification-mentor/SKILL.md`.
