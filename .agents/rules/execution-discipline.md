# Execution Discipline Rules

Follow these workflow habits on every task:

1. **One Atomic Step at a Time:** Work strictly in the order defined in `docs/TASKS.md` (`T-01`, `T-02`, ...). Complete one atomic task (or explicitly requested stage) before starting the next.
2. **Respect Human Action Gates:** If a task lists a dependency on `H-01`..`H-04` in `docs/HUMAN_ACTIONS.md`, pause and confirm the developer has completed that action before proceeding.
3. **Verify Before Checking Off:** Never mark a task `[x]` in `docs/TASKS.md` until you have executed its exact verification command and observed a clean pass.
4. **No Unrequested Abstractions:** Implement only what is specified in `docs/01-project-brief.md` through `docs/04-testing-and-dod.md`. Do not introduce repositories, event buses, caching layers, databases, auth, or extra libraries unless explicitly requested.
5. **Stage Checkpoints:** At the end of each stage, run the stage verification checks, update `docs/TASKS.md`, and deliver the mentor summary defined in `.agents/skills/stage-verification-mentor/SKILL.md`.
