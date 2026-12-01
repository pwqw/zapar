import { execFileSync, spawnSync } from 'node:child_process'
import { existsSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { test } from 'node:test'
import assert from 'node:assert/strict'

const script = resolve('scripts/worktree.sh')

function git(cwd, ...args) {
  return execFileSync('git', args, { cwd, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] })
}

function run(cwd, ...args) {
  return spawnSync('bash', [script, ...args], { cwd, encoding: 'utf8' })
}

function createTrunk() {
  const parent = mkdtempSync(join(tmpdir(), 'zapar-worktree-'))
  const cwd = join(parent, 'repo')
  mkdirSync(cwd)
  mkdirSync(join(parent, 'worktrees'))

  git(cwd, 'init', '-b', 'main')
  git(cwd, 'config', 'user.email', 'test@example.com')
  git(cwd, 'config', 'user.name', 'Test')
  writeFileSync(join(cwd, 'base.txt'), 'base\n')
  git(cwd, 'add', '.')
  git(cwd, 'commit', '--no-verify', '-m', 'base')

  for (const branch of ['feat/02-alpha', 'feat/03-beta', 'fix/hotfix']) {
    git(cwd, 'switch', '-c', branch, 'main')
    writeFileSync(join(cwd, `${branch.replace(/\//g, '-')}.txt`), `${branch}\n`)
    git(cwd, 'add', '.')
    git(cwd, 'commit', '--no-verify', '-m', branch)
  }

  git(cwd, 'switch', 'main')

  git(cwd, 'worktree', 'add', join(parent, 'worktrees', 'v2-alpha'), 'feat/02-alpha')
  git(cwd, 'worktree', 'add', join(parent, 'worktrees', 'v2-beta'), 'feat/03-beta')

  return { parent, cwd }
}

test('list --json reports every worktree with branch, path and HEAD', () => {
  const { parent, cwd } = createTrunk()
  try {
    const result = run(cwd, 'list', '--json')
    assert.equal(result.status, 0)

    const data = JSON.parse(result.stdout)
    assert.equal(data.mainWorktree, cwd)
    assert.equal(data.worktrees.length, 3)

    const alpha = data.worktrees.find(worktree => worktree.branch === 'feat/02-alpha')
    assert.equal(alpha.path, join(parent, 'worktrees', 'v2-alpha'))
    assert.equal(alpha.head, git(cwd, 'rev-parse', 'feat/02-alpha').trim())
    assert.equal(alpha.dirty, false)
    assert.equal(alpha.rebaseInProgress, false)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('path prints the worktree that owns the branch', () => {
  const { parent, cwd } = createTrunk()
  try {
    const result = run(cwd, 'path', 'feat/03-beta')
    assert.equal(result.status, 0)
    assert.equal(result.stdout.trim(), join(parent, 'worktrees', 'v2-beta'))
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('path fails for a branch without a worktree and points at ensure', () => {
  const { parent, cwd } = createTrunk()
  try {
    const result = run(cwd, 'path', 'feat/09-missing')
    assert.equal(result.status, 1)
    assert.match(result.stderr, /no worktree for feat\/09-missing/)
    assert.match(result.stderr, /scripts\/worktree\.sh ensure feat\/09-missing/)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('ensure creates the worktree for an existing branch once', () => {
  const { parent, cwd } = createTrunk()
  try {
    git(cwd, 'branch', 'feat/04-gamma', 'main')

    const first = run(cwd, 'ensure', 'feat/04-gamma')
    assert.equal(first.status, 0)
    const path = join(parent, 'worktrees', 'feat-04-gamma')
    assert.equal(first.stdout.trim(), path)
    assert.ok(existsSync(path))
    assert.equal(git(cwd, 'rev-parse', '--abbrev-ref', 'HEAD').trim(), 'main')
    assert.equal(git(path, 'rev-parse', '--abbrev-ref', 'HEAD').trim(), 'feat/04-gamma')

    const second = run(cwd, 'ensure', 'feat/04-gamma')
    assert.equal(second.status, 0)
    assert.equal(second.stdout.trim(), path)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('ensure tells the operator to branch from the base when the branch is missing', () => {
  const { parent, cwd } = createTrunk()
  try {
    const result = run(cwd, 'ensure', 'feat/05-delta')

    assert.equal(result.status, 1)
    assert.match(result.stderr, /git switch -c feat\/05-delta main/)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('ensure honours a custom base', () => {
  const { parent, cwd } = createTrunk()
  try {
    const result = run(cwd, 'ensure', 'feat/02-alpha', 'gone')

    assert.equal(result.status, 1)
    assert.match(result.stderr, /base branch gone does not exist/)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('remove deletes the worktree that owns the branch', () => {
  const { parent, cwd } = createTrunk()
  try {
    const result = run(cwd, 'remove', 'feat/03-beta')

    assert.equal(result.status, 0)
    assert.equal(existsSync(join(parent, 'worktrees', 'v2-beta')), false)
    assert.equal(run(cwd, 'path', 'feat/03-beta').status, 1)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('remove refuses the main worktree', () => {
  const { parent, cwd } = createTrunk()
  try {
    const result = run(cwd, 'remove', 'main')

    assert.equal(result.status, 1)
    assert.match(result.stderr, /refusing to remove the main worktree/)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('doctor passes on a healthy trunk', () => {
  const { parent, cwd } = createTrunk()
  try {
    const result = run(cwd, 'doctor')
    assert.equal(result.status, 0)
    assert.match(result.stdout, /OK: 3 worktrees, 0 failures, 0 warnings\./)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('doctor fails on a rebase left in progress', () => {
  const { parent, cwd } = createTrunk()
  try {
    mkdirSync(join(cwd, '.git', 'worktrees', 'v2-alpha', 'rebase-merge'), { recursive: true })

    const result = run(cwd, 'doctor', '--json')
    assert.equal(result.status, 1)

    const data = JSON.parse(result.stdout)
    assert.equal(data.ok, false)
    assert.ok(data.findings.some(finding =>
      finding.severity === 'FAIL' &&
      finding.branch === 'feat/02-alpha' &&
      /rebase in progress/.test(finding.message)))
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('doctor warns about a dirty worktree without failing', () => {
  const { parent, cwd } = createTrunk()
  try {
    writeFileSync(join(parent, 'worktrees', 'v2-alpha', 'dirty.txt'), 'dirty\n')
    git(join(parent, 'worktrees', 'v2-alpha'), 'add', '.')

    const result = run(cwd, 'doctor')
    assert.equal(result.status, 0)
    assert.match(result.stdout, /WARN feat\/02-alpha: uncommitted changes/)
    assert.match(result.stdout, /0 failures/)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('doctor warns about a local integration/dev branch without a checkout', () => {
  const { parent, cwd } = createTrunk()
  try {
    git(cwd, 'branch', 'integration/dev', 'main')

    const result = run(cwd, 'doctor')
    assert.equal(result.status, 0)
    assert.match(result.stdout, /WARN integration\/dev: local preview branch without a checkout/)
    assert.match(result.stdout, /0 failures/)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('doctor warns about a remote integration/dev branch without a local checkout', () => {
  const { parent, cwd } = createTrunk()
  try {
    git(cwd, 'update-ref', 'refs/remotes/origin/integration/dev', 'main')

    const result = run(cwd, 'doctor')
    assert.equal(result.status, 0)
    assert.match(result.stdout, /WARN integration\/dev: remote preview exists without a local checkout/)
    assert.match(result.stdout, /0 failures/)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('doctor accepts a local preview with a fetched remote', () => {
  const { parent, cwd } = createTrunk()
  try {
    git(cwd, 'branch', 'integration/dev', 'main')
    git(cwd, 'update-ref', 'refs/remotes/origin/integration/dev', 'main')

    const result = run(cwd, 'doctor')
    assert.equal(result.status, 0)
    assert.doesNotMatch(result.stdout, /FAIL integration\/dev/)
    assert.match(result.stdout, /0 failures/)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('doctor fails when integration/dev has commits of its own', () => {
  const { parent, cwd } = createTrunk()
  try {
    git(cwd, 'switch', '-c', 'integration/dev', 'main')
    writeFileSync(join(cwd, 'own.txt'), 'own\n')
    git(cwd, 'add', '.')
    git(cwd, 'commit', '--no-verify', '-m', 'own commit')
    git(cwd, 'switch', 'main')

    const result = run(cwd, 'doctor', '--json')
    assert.equal(result.status, 1)

    const data = JSON.parse(result.stdout)
    assert.ok(data.findings.some(finding =>
      finding.severity === 'FAIL' &&
      finding.branch === 'integration/dev' &&
      /has 1 commit\(s\) of its own/.test(finding.message)))
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('doctor fails when integration/dev is checked out outside the main checkout', () => {
  const { parent, cwd } = createTrunk()
  try {
    git(cwd, 'branch', 'integration/dev', 'main')
    git(cwd, 'worktree', 'add', join(parent, 'worktrees', 'preview'), 'integration/dev')

    const result = run(cwd, 'doctor', '--json')
    assert.equal(result.status, 1)

    const data = JSON.parse(result.stdout)
    assert.ok(data.findings.some(finding =>
      finding.severity === 'FAIL' &&
      finding.branch === 'integration/dev' &&
      /must live in the main checkout only/.test(finding.message)))
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})

test('doctor warns when the main checkout is on integration/dev', () => {
  const { parent, cwd } = createTrunk()
  try {
    git(cwd, 'switch', '-c', 'integration/dev', 'main')

    const result = run(cwd, 'doctor')
    assert.equal(result.status, 0)
    assert.match(result.stdout, /WARN integration\/dev: main checkout is on the preview branch/)
    assert.match(result.stdout, /0 failures/)
  } finally {
    rmSync(parent, { recursive: true, force: true })
  }
})
