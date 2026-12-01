#!/usr/bin/env bash
# Resolve, create and audit the git worktrees that hold the zapar branches.
#
# A branch is always found by its name, never by the directory name: checkouts
# created before this script existed keep whatever name they have. Every branch
# other than the trunk lives under <dirname(main worktree)>/worktrees/.
set -euo pipefail

DEFAULT_BASE="main"

usage() {
  cat <<'EOF'
Usage: scripts/worktree.sh <command> [args]

Commands:
  list [--json]          Every worktree with branch, path, HEAD and state.
  path <branch>          Print the worktree path; exit 1 when the branch has none.
  ensure <branch> [base] Create the worktree for an existing branch (never creates branches).
  remove <branch> [--force]  Remove the worktree that owns the branch.
  env [branch|dir]       Normalize a worktree .env for local dev (mariadb + APP_KEY).
  env --all              Normalize every worktree .env.
  normalize_env <dir>    Normalize the .env in <dir> (used by make env).
  doctor [--json]        Audit duplicate checkouts and residual state; exit 1 on a hard failure.
EOF
}

die() {
  printf 'ERROR: %s\n' "$*" >&2
  exit 1
}

WT_PATHS=()
WT_HEADS=()
WT_BRANCHES=()

load_worktrees() {
  WT_PATHS=()
  WT_HEADS=()
  WT_BRANCHES=()

  local path="" head="" branch="" line
  while IFS= read -r line || [[ -n "$line" ]]; do
    case "$line" in
      "worktree "*) path="${line#worktree }" ;;
      "HEAD "*) head="${line#HEAD }" ;;
      "branch "*) branch="${line#branch }"; branch="${branch#refs/heads/}" ;;
      "detached") branch="" ;;
      "")
        if [[ -n "$path" ]]; then
          WT_PATHS+=("$path")
          WT_HEADS+=("$head")
          WT_BRANCHES+=("$branch")
          path=""
          head=""
          branch=""
        fi
        ;;
    esac
  done < <(git worktree list --porcelain)

  if [[ -n "$path" ]]; then
    WT_PATHS+=("$path")
    WT_HEADS+=("$head")
    WT_BRANCHES+=("$branch")
  fi
}

has_worktree() {
  local branch="$1" index
  for ((index = 0; index < ${#WT_BRANCHES[@]}; index++)); do
    if [[ "${WT_BRANCHES[$index]}" == "$branch" ]]; then
      return 0
    fi
  done
  return 1
}

find_worktree_path() {
  local branch="$1" index
  for ((index = 0; index < ${#WT_BRANCHES[@]}; index++)); do
    if [[ "${WT_BRANCHES[$index]}" == "$branch" ]]; then
      printf '%s' "${WT_PATHS[$index]}"
      return 0
    fi
  done
  return 1
}

branch_head() {
  git rev-parse --verify --quiet "refs/heads/$1" 2>/dev/null || true
}

worktree_git_dir() {
  git -C "$1" rev-parse --absolute-git-dir 2>/dev/null || true
}

worktree_is_dirty() {
  local changes
  changes="$(git -C "$1" status --porcelain --untracked-files=no 2>/dev/null || true)"
  [[ -n "$changes" ]]
}

worktree_rebase_in_progress() {
  local git_dir
  git_dir="$(worktree_git_dir "$1")"
  [[ -n "$git_dir" && ( -d "$git_dir/rebase-merge" || -d "$git_dir/rebase-apply" ) ]]
}

worktree_merge_in_progress() {
  local git_dir
  git_dir="$(worktree_git_dir "$1")"
  [[ -n "$git_dir" && -f "$git_dir/MERGE_HEAD" ]]
}

worktree_state() {
  local path="$1" state="clean"
  if worktree_is_dirty "$path"; then
    state="dirty"
  fi

  if worktree_rebase_in_progress "$path"; then
    state="$state+rebase"
  elif worktree_merge_in_progress "$path"; then
    state="$state+merge"
  fi

  printf '%s' "$state"
}

json_escape() {
  local value="$1"
  value="${value//\\/\\\\}"
  value="${value//\"/\\\"}"
  printf '%s' "$value"
}

json_bool() {
  if "$@"; then
    printf 'true'
  else
    printf 'false'
  fi
}

worktree_slug() {
  printf '%s' "${1//\//-}"
}

env_set() {
  local file="$1" key="$2" value="$3"
  if grep -q "^${key}=" "$file"; then
    sed -i.bak "s|^${key}=.*|${key}=${value}|" "$file"
    rm -f "$file.bak"
  else
    printf '%s=%s\n' "$key" "$value" >> "$file"
  fi
}

normalize_env() {
  local dir="${1:-}"
  [[ -n "$dir" ]] || die "normalize_env needs a directory"
  [[ -d "$dir" ]] || die "directory does not exist: $dir"

  local env_file="$dir/.env"
  if [[ ! -f "$env_file" ]]; then
    if [[ ! -f "$dir/.env.example" ]]; then
      return 0
    fi
    cp "$dir/.env.example" "$env_file"
  fi

  local current_app_key
  current_app_key="$(grep '^APP_KEY=' "$env_file" 2>/dev/null | head -n 1 | cut -d= -f2- || true)"
  if [[ -z "${current_app_key:-}" ]]; then
    env_set "$env_file" APP_KEY "base64:$(openssl rand -base64 32)"
  fi

  env_set "$env_file" APP_ENV local

  local db_slug
  db_slug="$(basename "$(cd "$dir" && pwd)")"
  db_slug="${db_slug//-/_}"

  env_set "$env_file" DB_CONNECTION mysql
  env_set "$env_file" DB_HOST mariadb
  env_set "$env_file" DB_PORT 3306
  env_set "$env_file" DB_DATABASE "koel_${db_slug}"
  env_set "$env_file" DB_USERNAME root
  env_set "$env_file" DB_PASSWORD root
  env_set "$env_file" DB_URL ""

  env_set "$env_file" MEDIA_PATH /var/www/html/media
  env_set "$env_file" MAIL_MAILER log
  env_set "$env_file" QUEUE_CONNECTION sync
  env_set "$env_file" CACHE_DRIVER file
  env_set "$env_file" SESSION_DRIVER file
}

cmd_env() {
  local as_json=0
  local targets=()
  while [[ $# -gt 0 ]]; do
    case "$1" in
      --json) as_json=1; shift ;;
      --all) targets+=("__ALL__"); shift ;;
      -h|--help) usage; exit 0 ;;
      *) targets+=("$1"); shift ;;
    esac
  done

  load_worktrees

  local dirs=() branches=()
  if [[ " ${targets[*]:-} " == *" __ALL__ "* ]]; then
    local index
    for ((index = 0; index < ${#WT_BRANCHES[@]}; index++)); do
      [[ -z "${WT_BRANCHES[$index]}" ]] && continue
      dirs+=("${WT_PATHS[$index]}")
      branches+=("${WT_BRANCHES[$index]}")
    done
  elif [[ ${#targets[@]} -eq 0 ]]; then
    dirs+=("$PWD")
    branches+=("(cwd)")
  else
    local target
    for target in "${targets[@]}"; do
      if has_worktree "$target"; then
        dirs+=("$(find_worktree_path "$target")")
        branches+=("$target")
      elif [[ -d "$target" ]]; then
        dirs+=("$target")
        branches+=("(dir)")
      else
        die "not a branch or directory: $target"
      fi
    done
  fi

  local index
  for ((index = 0; index < ${#dirs[@]}; index++)); do
    normalize_env "${dirs[$index]}"
    if [[ "$as_json" -eq 1 ]]; then
      printf '{"branch":"%s","path":"%s","normalized":true}\n' \
        "$(json_escape "${branches[$index]}")" "$(json_escape "${dirs[$index]}")"
    else
      printf 'normalized %s (%s)\n' "${branches[$index]}" "${dirs[$index]}"
    fi
  done
}

cmd_list() {
  local as_json=0
  while [[ $# -gt 0 ]]; do
    case "$1" in
      --json) as_json=1; shift ;;
      -h|--help) usage; exit 0 ;;
      *) die "unknown argument: $1" ;;
    esac
  done

  load_worktrees

  local index separator=""
  if [[ "$as_json" -eq 1 ]]; then
    printf '{"mainWorktree":"%s","worktrees":[' "$(json_escape "${WT_PATHS[0]:-}")"
    for ((index = 0; index < ${#WT_PATHS[@]}; index++)); do
      printf '%s{"branch":"%s","path":"%s","head":"%s","dirty":%s,"rebaseInProgress":%s}' \
        "$separator" \
        "$(json_escape "${WT_BRANCHES[$index]}")" \
        "$(json_escape "${WT_PATHS[$index]}")" \
        "${WT_HEADS[$index]}" \
        "$(json_bool worktree_is_dirty "${WT_PATHS[$index]}")" \
        "$(json_bool worktree_rebase_in_progress "${WT_PATHS[$index]}")"
      separator=","
    done
    printf ']}\n'
    return 0
  fi

  printf '%-34s %-46s %-11s %s\n' BRANCH PATH HEAD STATE
  for ((index = 0; index < ${#WT_PATHS[@]}; index++)); do
    printf '%-34s %-46s %-11s %s\n' \
      "${WT_BRANCHES[$index]:-(detached)}" \
      "${WT_PATHS[$index]}" \
      "${WT_HEADS[$index]:0:9}" \
      "$(worktree_state "${WT_PATHS[$index]}")"
  done
}

cmd_path() {
  local branch="${1:-}"
  [[ -n "$branch" ]] || die "path needs a branch name"
  [[ $# -eq 1 ]] || die "path takes exactly one branch name"

  load_worktrees

  local path
  if path="$(find_worktree_path "$branch")"; then
    printf '%s\n' "$path"
    return 0
  fi

  die "no worktree for $branch; run scripts/worktree.sh ensure $branch"
}

cmd_ensure() {
  local branch="${1:-}" base="${2:-$DEFAULT_BASE}"
  [[ -n "$branch" ]] || die "ensure needs a branch name"
  [[ $# -le 2 ]] || die "ensure takes a branch and an optional base (default: $DEFAULT_BASE)"

  [[ -n "$(branch_head "$base")" ]] || die "base branch $base does not exist"
  [[ -n "$(branch_head "$branch")" ]] \
    || die "branch $branch does not exist; create it from $base first: git switch -c $branch $base"

  load_worktrees

  local path
  if path="$(find_worktree_path "$branch")"; then
    printf '%s\n' "$path"
    return 0
  fi

  local destination
  destination="$(dirname "${WT_PATHS[0]}")/worktrees/$(worktree_slug "$branch")"
  [[ ! -e "$destination" ]] || die "$destination already exists"

  mkdir -p "$(dirname "$destination")"
  git worktree add "$destination" "$branch" >/dev/null
  normalize_env "$destination"
  printf '%s\n' "$destination"
}

cmd_remove() {
  local branch="${1:-}" force=0
  [[ -n "$branch" ]] || die "remove needs a branch name"
  shift

  while [[ $# -gt 0 ]]; do
    case "$1" in
      --force) force=1; shift ;;
      *) die "unknown argument: $1" ;;
    esac
  done

  load_worktrees

  local path
  if ! path="$(find_worktree_path "$branch")"; then
    die "no worktree for $branch"
  fi

  if [[ "$path" == "${WT_PATHS[0]}" ]]; then
    die "refusing to remove the main worktree ($path)"
  fi

  local args=(worktree remove "$path")
  [[ "$force" -eq 1 ]] && args+=(--force)
  git "${args[@]}" >/dev/null
  printf 'removed %s (%s)\n' "$branch" "$path"
}

FINDING_SEVERITIES=()
FINDING_BRANCHES=()
FINDING_MESSAGES=()
FAILURES=0
WARNINGS=0

add_finding() {
  local severity="$1" branch="$2" message="$3"
  FINDING_SEVERITIES+=("$severity")
  FINDING_BRANCHES+=("$branch")
  FINDING_MESSAGES+=("$message")
  if [[ "$severity" == "FAIL" ]]; then
    FAILURES=$((FAILURES + 1))
  else
    WARNINGS=$((WARNINGS + 1))
  fi
}

first_index_of() {
  local branch="$1" index
  for ((index = 0; index < ${#WT_BRANCHES[@]}; index++)); do
    if [[ "${WT_BRANCHES[$index]}" == "$branch" ]]; then
      printf '%s' "$index"
      return 0
    fi
  done
  printf '0'
}

collect_doctor_findings() {
  FINDING_SEVERITIES=()
  FINDING_BRANCHES=()
  FINDING_MESSAGES=()
  FAILURES=0
  WARNINGS=0

  load_worktrees

  local index other count
  for ((index = 0; index < ${#WT_BRANCHES[@]}; index++)); do
    [[ -n "${WT_BRANCHES[$index]}" ]] || continue

    count=0
    for ((other = 0; other < ${#WT_BRANCHES[@]}; other++)); do
      if [[ "${WT_BRANCHES[$other]}" == "${WT_BRANCHES[$index]}" ]]; then
        count=$((count + 1))
      fi
    done

    if [[ "$count" -gt 1 && "$index" -eq "$(first_index_of "${WT_BRANCHES[$index]}")" ]]; then
      add_finding FAIL "${WT_BRANCHES[$index]}" \
        "branch is checked out in $count worktrees; one branch owns one worktree"
    fi
  done

  for ((index = 0; index < ${#WT_PATHS[@]}; index++)); do
    local path="${WT_PATHS[$index]}"
    local label="${WT_BRANCHES[$index]:-(detached)}"

    if worktree_rebase_in_progress "$path"; then
      add_finding FAIL "$label" "rebase in progress in $path; run git -C $path rebase --abort"
    fi

    if worktree_merge_in_progress "$path"; then
      add_finding FAIL "$label" "merge in progress in $path; run git -C $path merge --abort"
    fi

    if worktree_is_dirty "$path"; then
      add_finding WARN "$label" "uncommitted changes in $path"
    fi

    if [[ -f "$path/.env" ]]; then
      local db_connection
      db_connection="$(grep '^DB_CONNECTION=' "$path/.env" 2>/dev/null | head -n 1 | cut -d= -f2- || true)"
      if [[ "$db_connection" != "sqlite-persistent" && "$db_connection" != "sqlite" && "$db_connection" != "mysql" && "$db_connection" != "mariadb" ]]; then
        add_finding WARN "$label" ".env is not sqlite or mysql ($path)"
      fi
    fi
  done

  collect_integration_findings
}

collect_integration_findings() {
  local integration="integration/dev"
  local has_local=0 has_remote=0
  git rev-parse --verify --quiet "refs/heads/$integration" >/dev/null && has_local=1
  git rev-parse --verify --quiet "refs/remotes/origin/$integration" >/dev/null && has_remote=1

  if [[ "$has_local" -eq 0 && "$has_remote" -eq 0 ]]; then
    return 0
  fi

  if [[ "$has_local" -eq 0 ]]; then
    add_finding WARN "$integration" "remote preview exists without a local checkout; run scripts/integration.sh refresh to rebuild it"
    return 0
  fi

  local own_commits preview_path
  own_commits="$(git rev-list --first-parent --no-merges --count "main..$integration" 2>/dev/null || printf '0')"
  if [[ "$own_commits" -gt 0 ]]; then
    add_finding FAIL "$integration" "has $own_commits commit(s) of its own; rebuild it with scripts/integration.sh refresh"
  fi

  if [[ "${WT_BRANCHES[0]:-}" == "$integration" ]]; then
    add_finding WARN "$integration" "main checkout is on the preview branch; return to main and run scripts/integration.sh clean"
  elif preview_path="$(find_worktree_path "$integration")"; then
    if [[ "$preview_path" != "${WT_PATHS[0]}" ]]; then
      add_finding FAIL "$integration" "preview is checked out in $preview_path; it must live in the main checkout only"
    fi
  else
    add_finding WARN "$integration" "local preview branch without a checkout; run scripts/integration.sh clean"
  fi
}

cmd_doctor() {
  local as_json=0
  while [[ $# -gt 0 ]]; do
    case "$1" in
      --json) as_json=1; shift ;;
      -h|--help) usage; exit 0 ;;
      *) die "unknown argument: $1" ;;
    esac
  done

  collect_doctor_findings

  local index separator
  if [[ "$as_json" -eq 1 ]]; then
    printf '{"ok":%s,"mainWorktree":"%s","worktrees":[' \
      "$(if [[ "$FAILURES" -eq 0 ]]; then printf true; else printf false; fi)" \
      "$(json_escape "${WT_PATHS[0]:-}")"

    separator=""
    for ((index = 0; index < ${#WT_PATHS[@]}; index++)); do
      printf '%s{"branch":"%s","path":"%s","head":"%s","dirty":%s,"rebaseInProgress":%s}' \
        "$separator" \
        "$(json_escape "${WT_BRANCHES[$index]}")" \
        "$(json_escape "${WT_PATHS[$index]}")" \
        "${WT_HEADS[$index]}" \
        "$(json_bool worktree_is_dirty "${WT_PATHS[$index]}")" \
        "$(json_bool worktree_rebase_in_progress "${WT_PATHS[$index]}")"
      separator=","
    done

    printf '],"findings":['
    separator=""
    for ((index = 0; index < ${#FINDING_SEVERITIES[@]}; index++)); do
      printf '%s{"severity":"%s","branch":"%s","message":"%s"}' \
        "$separator" \
        "${FINDING_SEVERITIES[$index]}" \
        "$(json_escape "${FINDING_BRANCHES[$index]}")" \
        "$(json_escape "${FINDING_MESSAGES[$index]}")"
      separator=","
    done
    printf ']}\n'

    [[ "$FAILURES" -eq 0 ]] || exit 1
    return 0
  fi

  printf '%-34s %-46s %-11s %s\n' BRANCH PATH HEAD STATE
  for ((index = 0; index < ${#WT_PATHS[@]}; index++)); do
    printf '%-34s %-46s %-11s %s\n' \
      "${WT_BRANCHES[$index]:-(detached)}" \
      "${WT_PATHS[$index]}" \
      "${WT_HEADS[$index]:0:9}" \
      "$(worktree_state "${WT_PATHS[$index]}")"
  done

  if [[ ${#FINDING_SEVERITIES[@]} -gt 0 ]]; then
    printf '\n'
    for ((index = 0; index < ${#FINDING_SEVERITIES[@]}; index++)); do
      printf '%s %s: %s\n' \
        "${FINDING_SEVERITIES[$index]}" \
        "${FINDING_BRANCHES[$index]}" \
        "${FINDING_MESSAGES[$index]}"
    done
  fi

  printf '\n%s: %d worktrees, %d failures, %d warnings.\n' \
    "$(if [[ "$FAILURES" -eq 0 ]]; then printf OK; else printf FAIL; fi)" \
    "${#WT_PATHS[@]}" "$FAILURES" "$WARNINGS"

  [[ "$FAILURES" -eq 0 ]] || exit 1
}

subcommand="${1:-}"
[[ $# -gt 0 ]] && shift

case "$subcommand" in
  list) cmd_list "$@" ;;
  path) cmd_path "$@" ;;
  ensure) cmd_ensure "$@" ;;
  remove) cmd_remove "$@" ;;
  env) cmd_env "$@" ;;
  normalize_env) normalize_env "${1:-}";;
  doctor) cmd_doctor "$@" ;;
  -h|--help|help) usage ;;
  "") usage >&2; exit 1 ;;
  *) usage >&2; exit 1 ;;
esac
