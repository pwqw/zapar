import { execFileSync, spawnSync } from 'node:child_process'
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
  CENTRAL_FILES,
  findViolations,
  isCentralFile,
  isPlatformCapability,
} from './feature-purity-guard.mjs'

const script = resolve('scripts/guards/feature-purity-guard.mjs')

function createRepo() {
  const cwd = mkdtempSync(join(tmpdir(), 'zapar-purity-'))
  const git = (...args) => execFileSync('git', args, { cwd, encoding: 'utf8' })

  git('init', '-b', 'main')
  git('config', 'user.email', 'test@example.com')
  git('config', 'user.name', 'Test')
  writeFileSync(join(cwd, 'README.md'), 'base\n')
  git('add', '.')
  git('commit', '--no-verify', '-m', 'base')

  git('switch', '-c', 'feat/02-good')
  mkdirSync(join(cwd, 'app/Features/Good'), { recursive: true })
  writeFileSync(join(cwd, 'app/Features/Good/FeatureServiceProvider.php'), '<?php\n')
  git('add', '.')
  git('commit', '--no-verify', '-m', 'good')

  git('switch', '-c', 'feat/03-bad', 'main')
  mkdirSync(join(cwd, 'app/Models'), { recursive: true })
  writeFileSync(join(cwd, 'app/Models/User.php'), '<?php // changed\n')
  git('add', '.')
  git('commit', '--no-verify', '-m', 'bad')

  git('switch', '-c', 'fix/central-hotfix', 'main')
  mkdirSync(join(cwd, 'app/Models'), { recursive: true })
  writeFileSync(join(cwd, 'app/Models/User.php'), '<?php // hotfix\n')
  git('add', '.')
  git('commit', '--no-verify', '-m', 'hotfix')

  git('switch', '-c', 'feat/01a-acl', 'main')
  mkdirSync(join(cwd, 'app/Models'), { recursive: true })
  writeFileSync(join(cwd, 'app/Models/User.php'), '<?php // capability\n')
  git('add', '.')
  git('commit', '--no-verify', '-m', 'capability')

  git('switch', 'main')

  return cwd
}

test('classifies exact paths and ownership prefixes', () => {
  assert.ok(isCentralFile('app/Models/User.php'))
  assert.ok(isCentralFile('app/Policies/SongPolicy.php'))
  assert.ok(isCentralFile('app/Providers/AppServiceProvider.php'))
  assert.ok(isCentralFile('resources/lang/en/sso.php'))
  assert.ok(!isCentralFile('app/Features/Acl/Policies/SongPolicy.php'))
  assert.ok(!isCentralFile('app/Features/Acl/Models/User.php'))
  assert.deepEqual(findViolations(['docs/zapar/features/02-a.md', CENTRAL_FILES[0]]), [CENTRAL_FILES[0]])
})

test('recognizes the platform capability branches', () => {
  for (const branch of ['feat/01a-acl', 'feat/01b-consent', 'feat/01c-anonymous', 'feat/01d-google-sso', 'feat/01e-forced-plus']) {
    assert.ok(isPlatformCapability(branch))
  }

  assert.ok(!isPlatformCapability('feat/01-platform'))
  assert.ok(!isPlatformCapability('feat/02-encyclopedia'))
  assert.ok(!isPlatformCapability('fix/something'))
})

test('fails when a feature touches a central file and ignores fix branches', () => {
  const cwd = createRepo()

  try {
    const result = spawnSync(process.execPath, [script, '--base', 'main'], { cwd, encoding: 'utf8' })

    assert.equal(result.status, 1)
    assert.match(result.stdout, /^feat\/03-bad: 1 central file/m)
    assert.match(result.stdout, /app\/Models\/User\.php/)
    assert.doesNotMatch(result.stdout, /^feat\/02-good: /m)
    assert.doesNotMatch(result.stdout, /^fix\/central-hotfix: /m)
    assert.doesNotMatch(result.stdout, /^feat\/01a-acl: /m)
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('--warn reports the violation without failing', () => {
  const cwd = createRepo()

  try {
    const result = spawnSync(process.execPath, [script, '--base', 'main', '--warn'], { cwd, encoding: 'utf8' })

    assert.equal(result.status, 0)
    assert.match(result.stdout, /^feat\/03-bad: 1 central file/m)
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('a trunk advance does not turn a feature into a violation', () => {
  const cwd = createRepo()
  const git = (...args) => execFileSync('git', args, { cwd, encoding: 'utf8' })

  try {
    git('branch', '-D', 'feat/03-bad')
    git('switch', 'main')
    mkdirSync(join(cwd, 'app/Models'), { recursive: true })
    writeFileSync(join(cwd, 'app/Models/User.php'), '<?php // trunk moves\n')
    git('add', '.')
    git('commit', '--no-verify', '-m', 'trunk moves ahead')

    const result = spawnSync(process.execPath, [script, '--base', 'main'], { cwd, encoding: 'utf8' })

    assert.equal(result.status, 0)
    assert.match(result.stdout, /^OK: no feature branch touches a central file or merges the trunk\.$/m)
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('merging main into a feature is flagged and must be rebased', () => {
  const cwd = createRepo()
  const git = (...args) => execFileSync('git', args, { cwd, encoding: 'utf8' })

  try {
    git('branch', '-D', 'feat/03-bad')
    git('switch', 'main')
    mkdirSync(join(cwd, 'app/Models'), { recursive: true })
    writeFileSync(join(cwd, 'app/Models/User.php'), '<?php // trunk moves\n')
    git('add', '.')
    git('commit', '--no-verify', '-m', 'trunk moves ahead')

    git('switch', 'feat/02-good')
    git('merge', '--no-edit', 'main')
    writeFileSync(join(cwd, 'app/Features/Good/Extra.php'), '<?php\n')
    git('add', '.')
    git('commit', '--no-verify', '-m', 'feature moves on')

    const result = spawnSync(process.execPath, [script, '--base', 'main'], { cwd, encoding: 'utf8' })

    assert.equal(result.status, 1)
    assert.match(result.stdout, /^feat\/02-good: 1 merge commit\(s\) on the branch$/m)
    assert.match(result.stdout, /rebase instead of merging/)
    assert.doesNotMatch(result.stdout, /central file/)

    const warned = spawnSync(process.execPath, [script, '--base', 'main', '--warn'], { cwd, encoding: 'utf8' })

    assert.equal(warned.status, 0)
    assert.match(warned.stdout, /^feat\/02-good: 1 merge commit\(s\) on the branch$/m)
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})

test('a merge on a branch that is not audited is ignored', () => {
  const cwd = createRepo()
  const git = (...args) => execFileSync('git', args, { cwd, encoding: 'utf8' })

  try {
    git('branch', '-D', 'feat/03-bad')
    git('switch', 'main')
    mkdirSync(join(cwd, 'app/Models'), { recursive: true })
    writeFileSync(join(cwd, 'app/Models/Album.php'), '<?php // trunk moves\n')
    git('add', '.')
    git('commit', '--no-verify', '-m', 'trunk moves ahead')

    git('switch', 'fix/central-hotfix')
    git('merge', '--no-edit', 'main')

    const result = spawnSync(process.execPath, [script, '--base', 'main'], { cwd, encoding: 'utf8' })

    assert.equal(result.status, 0)
    assert.match(result.stdout, /^OK: no feature branch touches a central file or merges the trunk\.$/m)
  } finally {
    rmSync(cwd, { recursive: true, force: true })
  }
})
