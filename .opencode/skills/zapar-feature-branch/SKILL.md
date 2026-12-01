---
name: Zapar Feature Branch
description: Use when creating, committing to, or opening a pull request from a zapar branch (feat/NN-*, fix/*, chore/*), or when deciding which branch a change belongs to.
---

# Zapar Feature Branch

Every unit of work in this repository lives on a short-lived branch reviewed by pull request against
`main`. This skill covers branching, committing and opening that PR.

## Branching from the trunk

Always branch from `main`:

```bash
git switch main
git pull
git switch -c feat/NN-slug
```

`main` is the trunk: it already contains the scaffolding and the platform. There is no `00` or `01`
base to fork from, and no feature branch is a base for another branch.

## Naming

- Prefixes: `feat/`, `fix/`, `chore/`, `docs/`.
- Counter `NN` is monotonically increasing per feature; `00` is the bootstrap scaffolding and `01`
  the bootstrap platform. Features start at `02`.
- Slug in kebab-case, descriptive of the feature.
- One feature per branch. Do not mix topics.

## Where does this change belong?

| Change type | Branch | Notes |
|---|---|---|
| New feature module | `feat/NN-slug` | From `main`, `NN` = 02..NN |
| A seam or shared contract | `chore/<slug>` or the feature that introduces it | Filter, hook slot, shared type, settings key, ACL, auth |
| Urgent fix to production | `fix/slug` | From `main`, PR to `main` |
| CI, deploy, Docker, scripts, agent instructions | `chore/<slug>` | Infrastructure, no product code |
| Fork documentation (`docs/zapar/`) | `docs/<slug>` or `chore/<slug>` | A module page travels with its feature |

## Commits

- Conventional Commits: `feat:`, `fix:`, `chore:`, `test:`, `refactor:`, `docs:`, `ci:`.
- Never attribute work to AI (no "Generated with Claude Code", "Co-Authored-By: Claude/..." etc.).
- Focus on feature/purpose, not implementation details.
- Keep PR descriptions short.

## Keeping the branch mergeable

A module stays mergeable by staying pure: it edits only its own directories and its own docs page,
so it cannot collide with another module.

If `main` advanced, rebase the feature on it:

```bash
git switch feat/NN-slug
git rebase main
# resolve the conflict here, on the feature
```

Never merge `main` into a feature and never resolve a conflict on `main`. The purity guard fails a
feature branch that carries a merge commit, so a merge has to be undone by rebasing.

Work in the worktree that owns the branch: resolve it with `scripts/worktree.sh path <branch>` (see
the `zapar-worktree` skill) instead of assuming a directory.

If a conflict reveals a missing platform seam, add the seam through its own PR to `main` first, then
rebase the feature on `main` again. Do not edit the central file inside the feature.

## Before opening a PR

Run all gates (see `zapar-verification` skill), including
`node scripts/guards/feature-purity-guard.mjs`. Then:

```bash
git push -u origin feat/NN-slug
# Open PR against main
```

CI runs on the pull request against `main`; `integration/dev` is retired. Once the PR is green and
reviewed, merge it into `main`. That merge is the delivery; an annotated `zapar_vX.X.X` tag on `main`
is the release.

## Merging

- Merge `--no-ff` (or squash, if the PR is one logical commit) into `main`.
- Delete the branch after it lands.
- Merges require `--no-verify` when the local Vite+ hooks fail with `npx: not found` in this
  environment.

## Hard rules

- Never commit directly to `main`.
- A feature branches from `main` and returns to `main` by PR.
- No feature branch is a base for another branch.
- A module edits only its own directories and its own page; a missing seam goes to `main` first.
- A feature integrates `main` by rebasing; it never merges `main`, and the purity guard fails a branch that carries a merge commit.
- No history rewriting on `main`.
- Deploy is pinned by SHA; only a validated annotated `zapar_vX.X.X` tag deploys. `main` never
  deploys.
- Zapar never runs `php artisan koel:release`.
