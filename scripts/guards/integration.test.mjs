import { execFileSync, spawnSync } from 'node:child_process'
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { test } from 'node:test'
import assert from 'node:assert/strict'

const script = resolve('scripts/integration.sh')

function git(cwd, ...args) {
  return execFileSync('git', args, { cwd, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] })
}

function run(cwd, ...args) {
  return spawnSync('bash', [script, ...args], { cwd, encoding: 'utf8' })
}

function createTrunk() {
  const cwd = mkdtempSync(join(tmpdir(), 'zapar-integration-'))
  git(cwd, 'init', '-b', 'main')
  git(cwd, 'config', 'user.email', 'test@example.com')
  git(cwd, 'config', 'user.name', 'Test')
  writeFileSync(join(cwd, 'base.txt'), 'base\n')
  git(cwd, 'add', '.')
  git(cwd, 'commit', '--no-verify', '-m', 'base')

  for (const branch of ['feat/02-alpha', 'feat/03-beta']) {
    git(cwd, 'switch', '-c', branch, 'main')
    writeFileSync(join(cwd, `${branch.replace(/\//g, '-')}.txt`), `${branch}\n`)
    git(cwd, 'add', '.')
    git(cwd, 'commit', '--no-verify', '-m', branch)
  }

  git(cwd, 'switch', 'main')
  return cwd
}

test('refresh rebuilds integration/dev from main and merges the requested features', () => {
  const cwd = createTrunk()
  try {
    const result = run(cwd, 'refresh', 'feat/02-alpha')
    assert.equal(result.status, 0, result.stderr)

    assert.equal(git(cwd, 'branch', '--show-current').trim(), 'integration/dev')
    assert.equal(git(cwd, 'rev-list', '--merges', '--count', 'main..integration/dev').trim(), '1')
    assert.equal(
      git(cwd, 'rev-list', '--first-parent', '--no-merges', '--count', 'main..integration/dev').trim(),
      '0',
    )
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('add merges another feature into the current preview', () => {
  const cwd = createTrunk()
  try {
    assert.equal(run(cwd, 'refresh', 'feat/02-alpha').status, 0)

    const result = run(cwd, 'add', 'feat/03-beta')
    assert.equal(result.status, 0, result.stderr)
    assert.equal(git(cwd, 'rev-list', '--merges', '--count', 'main..integration/dev').trim(), '2')
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('status reports the base, the merged features and the absence of own commits', () => {
  const cwd = createTrunk()
  try {
    assert.equal(run(cwd, 'refresh', 'feat/02-alpha').status, 0)

    const result = run(cwd, 'status')
    assert.equal(result.status, 0)
    assert.match(result.stdout, /preview:\s+integration\/dev/)
    assert.match(result.stdout, /merges:\s+1/)
    assert.match(result.stdout, /own:\s+0 commit\(s\)/)
    assert.match(result.stdout, /feat\/02-alpha/)
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('clean returns to main and deletes the preview branch', () => {
  const cwd = createTrunk()
  try {
    assert.equal(run(cwd, 'refresh', 'feat/02-alpha').status, 0)

    const result = run(cwd, 'clean')
    assert.equal(result.status, 0, result.stderr)
    assert.equal(git(cwd, 'branch', '--show-current').trim(), 'main')

    const branches = git(cwd, 'branch', '--list', 'integration/dev').trim()
    assert.equal(branches, '')
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('a conflicting merge is discarded instead of resolved in the preview', () => {
  const cwd = createTrunk()
  try {
    for (const branch of ['feat/04-left', 'feat/05-right']) {
      git(cwd, 'switch', '-c', branch, 'main')
      writeFileSync(join(cwd, 'shared.txt'), `${branch}\n`)
      git(cwd, 'add', '.')
      git(cwd, 'commit', '--no-verify', '-m', branch)
    }
    git(cwd, 'switch', 'main')

    const result = run(cwd, 'refresh', 'feat/04-left', 'feat/05-right')
    assert.notEqual(result.status, 0)
    assert.match(result.stderr, /conflict merging feat\/05-right/)
    assert.equal(git(cwd, 'branch', '--show-current').trim(), 'main')
    assert.equal(git(cwd, 'branch', '--list', 'integration/dev').trim(), '')
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('refresh fails for an unknown branch without creating the preview', () => {
  const cwd = createTrunk()
  try {
    const result = run(cwd, 'refresh', 'feat/99-missing')
    assert.notEqual(result.status, 0)
    assert.match(result.stderr, /does not exist/)
    assert.equal(git(cwd, 'branch', '--list', 'integration/dev').trim(), '')
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('refresh --push publishes the preview with force-with-lease', () => {
  const cwd = createTrunk()
  const remote = mkdtempSync(join(tmpdir(), 'zapar-integration-remote-'))
  try {
    git(remote, 'init', '--bare')
    git(cwd, 'remote', 'add', 'origin', remote)
    git(cwd, 'push', 'origin', 'main')

    const result = run(cwd, 'refresh', '--push', 'feat/02-alpha')

    assert.equal(result.status, 0, result.stderr)
    assert.match(result.stdout, /pushed integration\/dev/)
    assert.equal(
      git(remote, 'rev-parse', 'refs/heads/integration/dev').trim(),
      git(cwd, 'rev-parse', 'integration/dev').trim(),
    )
  } finally {
    rmSync(cwd, { recursive: true, force: true })
    rmSync(remote, { recursive: true, force: true })
  }
})

test('refresh --push refuses to overwrite a remote preview it has not fetched', () => {
  const cwd = createTrunk()
  const remote = mkdtempSync(join(tmpdir(), 'zapar-integration-remote-'))
  const other = mkdtempSync(join(tmpdir(), 'zapar-integration-other-'))
  try {
    git(remote, 'init', '--bare')
    git(cwd, 'remote', 'add', 'origin', remote)
    git(cwd, 'push', 'origin', 'main')
    assert.equal(run(cwd, 'refresh', '--push', 'feat/02-alpha').status, 0)

    git(other, 'clone', remote, '.')
    git(other, 'config', 'user.email', 'test@example.com')
    git(other, 'config', 'user.name', 'Test')
    git(other, 'switch', 'integration/dev')
    writeFileSync(join(other, 'other.txt'), 'other\n')
    git(other, 'add', '.')
    git(other, 'commit', '--no-verify', '-m', 'advance remote preview')
    git(other, 'push', 'origin', 'integration/dev')

    const result = run(cwd, 'refresh', '--push', 'feat/02-alpha')

    assert.notEqual(result.status, 0)
    assert.match(result.stderr, /stale info|rejected/)
  } finally {
    rmSync(cwd, { recursive: true, force: true })
    rmSync(remote, { recursive: true, force: true })
    rmSync(other, { recursive: true, force: true })
  }
})
