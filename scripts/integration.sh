#!/usr/bin/env bash
# Rebuild and inspect the local, ephemeral `integration/dev` preview branch.
#
# `integration/dev` is merge-only: it has no commits of its own, is never tagged,
# never deployed and never used as a base. It may be pushed to origin to run CI
# (`refresh --push`), but it is not a release branch. It lives in the main
# checkout only during a preview window, because `make dev` uses a fixed
# container and port. Resolve a conflict in the feature, never here.
set -euo pipefail

INTEGRATION_BRANCH="integration/dev"
TRUNK_BRANCH="main"

usage() {
  cat <<'EOF'
Usage: scripts/integration.sh <command> [branches...]

Commands:
  refresh [--push] [branch...]
                       Rebuild integration/dev from main and merge the given branches.
                       --push publishes the preview with --force-with-lease so CI runs.
  add <branch...>      Merge branches into the current integration/dev preview.
  status               Show the preview branch, its base and the merged features.
  clean                Return to main and delete the local integration/dev branch.
  --help               Show this help.

The preview is merge-only. It may be pushed for CI, but it is never tagged or
deployed and is never used as a base. Resolve a conflict in the feature (rebase
on main or fix the feature) and run `refresh` again.
EOF
}

die() {
  printf 'ERROR: %s\n' "$*" >&2
  exit 1
}

note() {
  printf '%s\n' "$*"
}

current_branch() {
  git branch --show-current
}

require_clean_tree() {
  local changes
  changes="$(git status --porcelain --untracked-files=no)"
  [[ -z "$changes" ]] || die "the tree is dirty; commit or stash the changes before touching the preview"
}

main_worktree() {
  git worktree list --porcelain | awk 'NR == 1 { sub(/^worktree /, ""); print; exit }'
}

require_main_checkout() {
  local toplevel main_path
  toplevel="$(git rev-parse --show-toplevel)"
  main_path="$(main_worktree)"
  [[ "$toplevel" == "$main_path" ]] \
    || die "the preview lives in the main checkout ($main_path), not in $toplevel"
}

require_branch() {
  local branch="$1"
  git rev-parse --verify --quiet "refs/heads/$branch" >/dev/null \
    || die "branch $branch does not exist"
}

refresh_trunk() {
  git switch "$TRUNK_BRANCH" >/dev/null
  if git remote get-url origin >/dev/null 2>&1; then
    if git fetch origin "$TRUNK_BRANCH" >/dev/null 2>&1; then
      git merge --ff-only "origin/$TRUNK_BRANCH" >/dev/null
    else
      note "warning: could not fetch origin/$TRUNK_BRANCH; rebuilding from the local $TRUNK_BRANCH"
    fi
  fi
}

discard_preview() {
  git merge --abort >/dev/null 2>&1 || true
  git switch "$TRUNK_BRANCH" >/dev/null 2>&1 || true
  git branch -D "$INTEGRATION_BRANCH" >/dev/null 2>&1 || true
}

merge_feature() {
  local branch="$1"
  require_branch "$branch"
  note "merging $branch"
  if ! git merge --no-ff --no-edit "$branch" >/dev/null; then
    discard_preview
    die "conflict merging $branch. Resolve it in $branch (rebase on $TRUNK_BRANCH or fix the feature), then run refresh again. The preview was discarded."
  fi
}

push_preview_branch() {
  git remote get-url origin >/dev/null 2>&1 \
    || die "no origin remote; add one before pushing the preview"

  local remote_ref="refs/remotes/origin/$INTEGRATION_BRANCH"
  local lease=""
  if git rev-parse --verify --quiet "$remote_ref" >/dev/null; then
    lease="$(git rev-parse "$remote_ref")"
  fi

  git push --force-with-lease="refs/heads/$INTEGRATION_BRANCH:$lease" origin "$INTEGRATION_BRANCH"
  note "pushed $INTEGRATION_BRANCH; CI runs tests, guards, lint and build. It never tags or deploys."
}

cmd_refresh() {
  local push_preview=0
  local branches=()
  while [[ $# -gt 0 ]]; do
    case "$1" in
      --push) push_preview=1 ;;
      -h|--help) usage; exit 0 ;;
      --*) die "unknown argument: $1" ;;
      *) branches+=("$1") ;;
    esac
    shift
  done

  require_main_checkout
  require_clean_tree

  local branch
  for branch in "${branches[@]}"; do
    require_branch "$branch"
  done

  refresh_trunk
  git switch -C "$INTEGRATION_BRANCH" "$TRUNK_BRANCH" >/dev/null

  for branch in "${branches[@]}"; do
    merge_feature "$branch"
  done

  note "preview ready: $INTEGRATION_BRANCH from $TRUNK_BRANCH ($(git rev-parse --short "$TRUNK_BRANCH"))"

  if [[ "$push_preview" -eq 1 ]]; then
    push_preview_branch
  fi

  note "run the gates, then ask the human to run: make dev (in $(git rev-parse --show-toplevel), branch $INTEGRATION_BRANCH)"
}

cmd_add() {
  require_main_checkout
  require_clean_tree

  [[ "$(current_branch)" == "$INTEGRATION_BRANCH" ]] \
    || die "add needs the $INTEGRATION_BRANCH branch checked out; run refresh first"
  [[ $# -gt 0 ]] || die "add needs at least one branch"

  local branch
  for branch in "$@"; do
    merge_feature "$branch"
  done

  note "added to $INTEGRATION_BRANCH; ask the human to reload the preview"
}

cmd_status() {
  local main_head integration_head merge_count own_commits upstream
  main_head="$(git rev-parse --short "$TRUNK_BRANCH")"

  note "trunk:     $TRUNK_BRANCH @ $main_head"
  note "checkout:  $(current_branch) ($(git rev-parse --show-toplevel))"

  if ! git rev-parse --verify --quiet "refs/heads/$INTEGRATION_BRANCH" >/dev/null; then
    note "preview:   absent"
    return 0
  fi

  integration_head="$(git rev-parse --short "$INTEGRATION_BRANCH")"
  merge_count="$(git rev-list --merges --count "$TRUNK_BRANCH..$INTEGRATION_BRANCH")"
  own_commits="$(git rev-list --first-parent --no-merges --count "$TRUNK_BRANCH..$INTEGRATION_BRANCH")"

  note "preview:   $INTEGRATION_BRANCH @ $integration_head"
  note "base:      $TRUNK_BRANCH @ $main_head"
  note "merges:    $merge_count"
  note "own:       $own_commits commit(s) (must be 0)"

  if [[ "$merge_count" -gt 0 ]]; then
    note "features:"
    git log --merges --first-parent --format='  %h %s' "$TRUNK_BRANCH..$INTEGRATION_BRANCH"
  fi

  upstream="$(git config --get "branch.$INTEGRATION_BRANCH.remote" || true)"
  if git rev-parse --verify --quiet "refs/remotes/origin/$INTEGRATION_BRANCH" >/dev/null; then
    note "remote:    origin/$INTEGRATION_BRANCH @ $(git rev-parse --short "refs/remotes/origin/$INTEGRATION_BRANCH") (CI only; never tagged or deployed)"
  elif [[ -n "$upstream" ]]; then
    note "remote:    $upstream configured, but origin/$INTEGRATION_BRANCH is not fetched"
  fi

  if [[ "$own_commits" -ne 0 ]]; then
    note "warning:   $INTEGRATION_BRANCH has commits of its own; rebuild it with refresh"
  fi
}

cmd_clean() {
  require_main_checkout
  require_clean_tree

  if ! git rev-parse --verify --quiet "refs/heads/$INTEGRATION_BRANCH" >/dev/null; then
    note "preview absent; dropping any residual checkout"
    git switch "$TRUNK_BRANCH" >/dev/null 2>&1 || true
    return 0
  fi

  git switch "$TRUNK_BRANCH" >/dev/null
  git branch -D "$INTEGRATION_BRANCH" >/dev/null
  note "deleted the local $INTEGRATION_BRANCH; the checkout is back on $TRUNK_BRANCH"
  note "a remote origin/$INTEGRATION_BRANCH, if it exists, is left untouched"
}

subcommand="${1:-}"
[[ $# -gt 0 ]] && shift

case "$subcommand" in
  refresh) cmd_refresh "$@" ;;
  add) cmd_add "$@" ;;
  status) cmd_status "$@" ;;
  clean) cmd_clean "$@" ;;
  -h|--help|help) usage ;;
  "") usage; exit 1 ;;
  *) die "unknown command: $subcommand" ;;
esac
