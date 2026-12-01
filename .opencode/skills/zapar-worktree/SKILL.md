---
name: Zapar Worktree
description: Use when starting a conversation, choosing which worktree or branch to work in, moving the session to the right directory, creating or removing a worktree, or recovering from a residual rebase or merge.
---

# Zapar Worktree

A branch is found by its name, never by a directory name. Existing checkouts keep the name they
were created with (`v2-platform`, `v2-gdoc`, ...), so never assume a path: resolve it.

## Resolve the branch, then the worktree

```bash
bash scripts/worktree.sh path <branch>
```

If the branch has no worktree, create it. `ensure` never creates branches, only checkouts:

```bash
bash scripts/worktree.sh ensure <branch> [base]
```

`base` defaults to `main`, the trunk. A missing branch is a feature-branch problem, not a worktree
problem; decide the branch with the `zapar-feature-branch` skill first:

```bash
git switch -c feat/NN-slug main
```

## Move the session

Call `tools.opencode.session.move({ directory })` from Code Mode with the path printed above.

Do not run destination-dependent tools in the same `execute` call that moves the session: the move
takes effect at the next safe boundary. Move first, then read the branch, HEAD and status in a
separate call.

## Verify before editing

```bash
git branch --show-current
git rev-parse --short HEAD
git status --short
git merge-base main HEAD
```

There is no staleness to check: a feature that is behind `main` is caught up with `git rebase main`.
Merging `main` into a feature is not allowed; the purity guard fails a branch that carries a merge
commit.

## Ownership

- `main` lives in the main checkout.
- Every other branch, including a bootstrap branch, lives in its own worktree.
- One branch, one worktree: `doctor` fails when a branch is checked out twice.

## Doctor

```bash
bash scripts/worktree.sh doctor
bash scripts/worktree.sh doctor --json
```

It reports duplicate checkouts, a rebase or merge left in progress, dirty trees (warning) and a
non-sqlite `.env` (warning). A `FAIL` exits 1 and must be fixed before continuing.

## Recovery

| Symptom | Action |
|---|---|
| No worktree for the branch | `bash scripts/worktree.sh ensure <branch>` |
| `rebase in progress` | `git -C <path> rebase --abort`, then confirm a clean tree and the old tip |
| `merge in progress` | `git -C <path> merge --abort` |
| Uncommitted changes | Commit or stash them; never continue over them |
| Branch checked out twice | Report it and stop; remove the stale checkout by hand |
| Behind `main` | `git rebase main` in the feature, then resolve there |

`doctor` never repairs anything. It reports; the operator decides.

## Removing a worktree

When a branch lands and is deleted, remove its checkout:

```bash
bash scripts/worktree.sh remove <branch>
bash scripts/worktree.sh remove <branch> --force   # discards local changes
```

The main worktree is never removable.
