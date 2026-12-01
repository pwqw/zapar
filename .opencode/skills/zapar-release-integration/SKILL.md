---
name: Zapar Release Integration
description: Use when cutting a zapar release on main, creating a zapar_vX.X.X tag, or deciding what shipping a delivery requires now that release is no longer assembled.
---

# Zapar Release

There is no `release` branch to assemble, and no feature stack to reconcile. `main` is the trunk and
production; a delivery is an annotated tag on `main` and the deploy that the tag push triggers.
`main` runs the full suite on every push and deploys nothing.

## Cutting a release

1. Confirm `main` is green: the full gate suite from the `zapar-verification` skill, plus
   `pnpm run test:guards` and `node scripts/guards/feature-purity-guard.mjs`.
2. Confirm every feature meant for the delivery is merged into `main`.
3. Confirm `.version` is the version being released (`vX.X.X`).
4. Cut the annotated tag and leave the push for explicit approval:

```bash
git switch main
git pull --ff-only
git tag -a zapar_vX.X.X -m "zapar vX.X.X"
git push origin zapar_vX.X.X
```

`X.X.X` must equal `.version` without the leading `v`. For a fix after the base tag, use the next
`zapar_vX.X.X-Y` (`Y` starts at 1 and grows); the base tag must already exist. Tags never move;
never reuse, skip or move a number.

## What a release contains

- The scaffolding and platform bootstrap (already in `main`).
- Every feature module merged since the previous tag.
- Infrastructure and documentation that landed on `main`.

## Rules

- Tags are annotated and immutable. Deleting and re-creating one is forbidden.
- A docs or platform commit does not bump the version by itself; a delivery or an upstream advance
  does.
- Shipping is a tag push, not a push to `main`. See the `zapar-deploy` skill.
- `deploy-tag.yml` validates the tag, runs the full suite, builds the tagged SHA and deploys it.
- If a feature is not merged, it is not in the release. There is no assembly step that pulls it in.
- Rollback is a normal deploy of the previous tag's SHA, never a rewrite of history (see
  `zapar-deploy`).

## Hard rules

- Never re-introduce a `release` branch or an assembly script.
- Never move or delete release tags.
- Only a validated `zapar_vX.X.X` tag deploys; `main` never does.
