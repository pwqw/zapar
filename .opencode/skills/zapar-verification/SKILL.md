---
name: Zapar Verification
description: Use before declaring any zapar change complete, to run the exact frontend, backend, guard, and static-analysis gates this repository requires.
---

# Zapar Verification

This skill defines the exact gates that must pass before declaring any zapar change complete.

## Frontend gates

```bash
pnpm typecheck      # TypeScript type checking
pnpm check          # Oxlint + Oxfmt
pnpm test           # Vitest unit tests
pnpm build          # Vite production build (catches missing SFCs)
pnpm test:guards    # Guard unit tests (includes agentic-docs-guard)
pnpm guard:all      # All guards, including feature purity
node scripts/guards/feature-purity-guard.mjs   # A feature branch edits no central file
```

Note: `typecheck` does not detect missing SFCs; only `vp build` does.

## Diagnostics

Not gates: run them as context, and report them as such.

```bash
bash scripts/worktree.sh doctor                  # duplicates and residual rebase/merge
bash scripts/worktree.sh list                    # every checkout, branch, HEAD and state
```

## Backend gates

```bash
composer validate   # composer.json validity
composer cs         # PHP-CS-Fixer (format check)
composer lint       # Mago lint
composer analyze    # PHPStan static analysis
```

## Backend tests (PHPUnit)

PHPUnit runs **only** from the overlay `/opt/koel-test` with `env -i`. Never run
`php artisan test` in the container (`.env` fixes `sqlite-persistent`).

```bash
env -i PATH="$PATH" php /opt/koel-test/vendor/bin/phpunit --configuration /opt/koel-test/phpunit.xml
```

Never run two PHPUnit processes concurrently — they share `public/sandbox` and produce
`mkdir(): File exists`.

## Policy

- 100% clean output, including pre-existing warnings.
- Fix the cause a warning points at, never the warning itself.
- Do not add docblocks, `@property`, types, casts, or ignore comments just to make a check pass.

## Guard wiring

The `agentic-docs-guard` validates:
- Skill files: `.opencode/skills/*/SKILL.md` have valid frontmatter with `name` and `description`.
- Subagent files: `.opencode/agents/*.md` have valid frontmatter with `description` and `mode`.
- Command files: `.opencode/commands/**/*.md` are non-empty, their frontmatter parses, and a declared
  `description` is not empty.
- `opencode.json` is valid JSON.
- References in AGENTS.md to `docs/zapar/` files exist.
- Every `scripts/*.sh` referenced from AGENTS.md, a skill, a subagent or a command exists.

Run `pnpm test:guards` to validate. The guard is wired into `guard:all` and
`regression-guardrails.yml`.

The `feature-purity-guard` proves a feature branch only changed its own directories and carries no
merge commit:

```bash
git diff $(git merge-base main <branch>)..<branch>
git log --merges $(git merge-base main <branch>)..<branch>
```

Only `feat/NN-*` branches are audited; `fix/` and `chore/` may touch central files. A feature
integrates `main` by rebasing on it; a merge commit fails the guard. The guard is part of
`guard:all` and runs in CI; run it explicitly before opening or updating a feature pull request.
