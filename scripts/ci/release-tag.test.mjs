import assert from 'node:assert/strict'
import { execFileSync, spawnSync } from 'node:child_process'
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { test } from 'node:test'
import {
  normalizeVersion,
  parseReleaseTag,
  validateReleaseTag,
} from './release-tag.mjs'

const script = resolve('scripts/ci/release-tag.mjs')
const version = 'v9.15.0'

function validate(tag, overrides = {}) {
  return validateReleaseTag({ tag, version, ...overrides })
}

function git(cwd, ...args) {
  return execFileSync('git', args, {
    cwd,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
  })
}

function run(cwd, ...args) {
  return spawnSync(process.execPath, [script, ...args], {
    cwd,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
  })
}

function createRepository() {
  const cwd = mkdtempSync(join(tmpdir(), 'zapar-release-tag-'))
  git(cwd, 'init', '-b', 'main')
  git(cwd, 'config', 'user.email', 'test@example.com')
  git(cwd, 'config', 'user.name', 'Test')
  writeFileSync(join(cwd, '.version'), 'v9.15.0\n')
  writeFileSync(join(cwd, 'base.txt'), 'base\n')
  git(cwd, 'add', '.')
  git(cwd, 'commit', '--no-verify', '-m', 'base')
  git(cwd, 'update-ref', 'refs/remotes/origin/main', 'main')
  return cwd
}

test('parses the base tag and its subversions', () => {
  assert.deepEqual(parseReleaseTag('zapar_v9.15.0'), { version: '9.15.0', revision: null })
  assert.deepEqual(parseReleaseTag('zapar_v9.15.0-1'), { version: '9.15.0', revision: 1 })
  assert.deepEqual(parseReleaseTag('zapar_v9.15.0-12'), { version: '9.15.0', revision: 12 })
})

test('normalizes .version with and without a leading v', () => {
  assert.equal(normalizeVersion('v9.15.0\n'), '9.15.0')
  assert.equal(normalizeVersion('9.15.0'), '9.15.0')
})

test('accepts zapar_v9.15.0 when it matches .version and lives on main', () => {
  const result = validate('zapar_v9.15.0')
  assert.equal(result.ok, true)
  assert.deepEqual(result.errors, [])
})

test('accepts zapar_v9.15.0-1 after the base tag exists', () => {
  const result = validate('zapar_v9.15.0-1', { existingTags: ['zapar_v9.15.0'] })
  assert.equal(result.ok, true)
})

test('accepts zapar_v9.15.0-2 when -1 is the previous subversion', () => {
  const result = validate('zapar_v9.15.0-2', {
    existingTags: ['zapar_v9.15.0', 'zapar_v9.15.0-1'],
  })
  assert.equal(result.ok, true)
})

test('rejects tags that do not match the release pattern', () => {
  for (const tag of ['zapar-v4', 'v9.15.0', 'zapar_v9.15', 'zapar_v9.15.0.1', 'zapar_v9.15.0-0']) {
    const result = validate(tag)
    assert.equal(result.ok, false, tag)
    assert.match(result.errors.join('\n'), /does not match/)
  }
})

test('rejects a tag whose version differs from .version', () => {
  const result = validate('zapar_v9.15.1')
  assert.equal(result.ok, false)
  assert.match(result.errors.join('\n'), /does not match \.version 9\.15\.0/)
})

test('rejects a subversion before its base tag exists', () => {
  const result = validate('zapar_v9.15.0-1')
  assert.equal(result.ok, false)
  assert.match(result.errors.join('\n'), /requires the base tag zapar_v9\.15\.0/)
})

test('rejects a subversion that skips the next number', () => {
  const skipped = validate('zapar_v9.15.0-3', {
    existingTags: ['zapar_v9.15.0', 'zapar_v9.15.0-1'],
  })
  assert.equal(skipped.ok, false)
  assert.match(skipped.errors.join('\n'), /subversion must be 2/)

  const outOfOrder = validate('zapar_v9.15.0-1', {
    existingTags: ['zapar_v9.15.0', 'zapar_v9.15.0-1', 'zapar_v9.15.0-2'],
  })
  assert.equal(outOfOrder.ok, false)
  assert.match(outOfOrder.errors.join('\n'), /subversion must be 3/)
})

test('rejects a lightweight tag', () => {
  const result = validate('zapar_v9.15.0', { tagType: 'commit' })
  assert.equal(result.ok, false)
  assert.match(result.errors.join('\n'), /must be annotated/)
})

test('rejects a tag whose commit is not an ancestor of main', () => {
  const result = validate('zapar_v9.15.0', { ancestorOfMain: false })
  assert.equal(result.ok, false)
  assert.match(result.errors.join('\n'), /not an ancestor of main/)
})

test('the CLI accepts an annotated tag on main', () => {
  const cwd = createRepository()
  try {
    git(cwd, 'tag', '-a', 'zapar_v9.15.0', '-m', 'release')

    const result = run(cwd, 'zapar_v9.15.0', '--main-ref', 'refs/remotes/origin/main')

    assert.equal(result.status, 0, result.stderr)
    assert.match(result.stdout, /OK: release tag is valid/)
    assert.match(result.stdout, /annotated:\s+yes/)
    assert.match(result.stdout, /on main:\s+yes/)
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('the CLI rejects a tag whose commit is only on a feature branch', () => {
  const cwd = createRepository()
  try {
    git(cwd, 'tag', '-a', 'zapar_v9.15.0', '-m', 'release')
    git(cwd, 'switch', '-c', 'feat/02-alpha', 'main')
    writeFileSync(join(cwd, 'feature.txt'), 'feature\n')
    git(cwd, 'add', '.')
    git(cwd, 'commit', '--no-verify', '-m', 'feature')
    git(cwd, 'tag', '-a', 'zapar_v9.15.0-1', '-m', 'subversion')

    const result = run(cwd, 'zapar_v9.15.0-1', '--main-ref', 'refs/remotes/origin/main')

    assert.equal(result.status, 1)
    assert.match(result.stderr, /not an ancestor of main/)
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})
