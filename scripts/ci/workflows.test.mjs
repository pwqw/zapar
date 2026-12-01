import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { test } from 'node:test'

const workflowDirectory = new URL('../../.github/workflows/', import.meta.url)
const workflowFiles = readdirSync(workflowDirectory).filter(
  file => file.endsWith('.yml') || file.endsWith('.yaml'),
)
const suiteWorkflows = [
  'lint-backend.yml',
  'lint-frontend.yml',
  'unit-frontend.yml',
  'test-backend-mariadb.yml',
  'test-backend-pgsql.yml',
  'test-backend-sqlite.yml',
  'test-proxy-auth-e2e.yml',
]

function readWorkflow(file) {
  return readFileSync(new URL(file, workflowDirectory), 'utf8')
}

function triggerBlock(file) {
  const match = readWorkflow(file).match(/^on:\n([\s\S]*?)(?=^\S)/m)

  assert.ok(match, `${file} has no parseable on: block`)

  return match[1]
}

function triggerKeys(file) {
  return [...triggerBlock(file).matchAll(/^  (\w+):/gm)].map(match => match[1])
}

function triggerBody(file, trigger) {
  const lines = triggerBlock(file).split('\n')
  const start = lines.indexOf(`  ${trigger}:`)

  if (start === -1) {
    return null
  }

  const body = lines.slice(start + 1)
  const end = body.findIndex(line => /^  \S/.test(line))

  return (end === -1 ? body : body.slice(0, end)).join('\n')
}

function concurrencyGroup(file) {
  const match = readWorkflow(file).match(/^concurrency:\n(?:[ \t]+.*\n)*?[ \t]+group:[ \t]*(.+)$/m)

  return match ? match[1].trim() : null
}

test('only the CI pipeline triggers on main', () => {
  for (const file of workflowFiles) {
    const content = readWorkflow(file)

    assert.doesNotMatch(content, /workflow_run:/, `${file} still listens to workflow_run`)

    if (file === 'pipeline.yml') {
      continue
    }

    assert.doesNotMatch(content, /^\s*-\s*main\s*$/m, `${file} still lists main as a branch`)
    assert.doesNotMatch(
      content,
      /branches:\s*\[[^\]]*\bmain\b[^\]]*\]/,
      `${file} still lists main in a branches array`,
    )
  }
})

test('deploy-tag only triggers on zapar_v tags', () => {
  const content = readWorkflow('deploy-tag.yml')

  assert.match(content, /tags:\n\s+- 'zapar_v\*'/)
  assert.doesNotMatch(content, /branches:/)
})

test('the suite workflows run on pull requests and manual dispatch, never on push', () => {
  for (const file of suiteWorkflows) {
    const keys = triggerKeys(file)

    assert.ok(keys.includes('pull_request'), `${file} no longer runs on pull requests`)
    assert.ok(keys.includes('workflow_dispatch'), `${file} is no longer manually dispatchable`)
    assert.ok(!keys.includes('push'), `${file} still runs on push`)
  }
})

test('pipeline runs the full suite on push to main and manual dispatch, never deploys', () => {
  const content = readWorkflow('pipeline.yml')

  assert.match(
    content,
    /^on:\n  push:\n    branches:\n      - main\n  workflow_dispatch:/m,
    'pipeline must run on push to main and on manual dispatch',
  )
  assert.doesNotMatch(content, /^  pull_request:/m)
  assert.doesNotMatch(content, /deploy-ssh|^\s+deploy:/m)
})

test('pipeline covers the same reusable suite as deploy-tag, minus the deploy', () => {
  const reusableWorkflows = file =>
    [...readWorkflow(file).matchAll(/uses: \.\/\.github\/workflows\/([\w-]+\.yml)/g)]
      .map(match => match[1])
      .sort()

  const pipeline = reusableWorkflows('pipeline.yml')
  const deploy = reusableWorkflows('deploy-tag.yml').filter(file => file !== 'deploy-ssh.yml')

  assert.deepEqual(pipeline, deploy)
})

test('regression guardrails runs only through dispatch or a caller', () => {
  const keys = triggerKeys('regression-guardrails.yml')

  assert.ok(keys.includes('workflow_dispatch'))
  assert.ok(keys.includes('workflow_call'))
  assert.ok(!keys.includes('push'))
  assert.ok(!keys.includes('pull_request'))
})

test('no workflow references the retired integration/dev preview', () => {
  for (const file of workflowFiles) {
    assert.doesNotMatch(readWorkflow(file), /integration\/dev/, `${file} still references integration/dev`)
  }
})

test('every push trigger is filtered to branches or tags', () => {
  for (const file of workflowFiles) {
    const pushBody = triggerBody(file, 'push')

    if (pushBody === null) {
      continue
    }

    assert.match(
      pushBody,
      /^\s{4}(branches|tags):/m,
      `${file} pushes without a branch or tag filter, so it would run on main`,
    )
  }
})

test('deploy-ssh requires an explicit sha and no longer reacts to a build', () => {
  const content = readWorkflow('deploy-ssh.yml')

  assert.match(content, /workflow_dispatch:/)
  assert.match(content, /workflow_call:/)
  assert.match(content, /inputs:\n\s+sha:/)
  assert.doesNotMatch(content, /workflow_run:/)
})

test('deploy-ssh links storage conditionally and migrates the legacy artwork after the bridge and before the caches', () => {
  const content = readWorkflow('deploy-ssh.yml')
  const bridge = content.indexOf('artisan zapar:upgrade-data --from=9.2 --profile=production')
  const storageRoot = content.indexOf('mkdir -p storage/app/public/images')
  const storageGuard = content.indexOf('if [ ! -e public/storage ] && [ ! -L public/storage ]; then')
  const storageLink = content.indexOf('artisan storage:link --relative')
  const storageReachable = content.indexOf('if [ ! -d public/storage/images ]; then')
  const configClear = content.indexOf('artisan config:clear')
  const legacyArtwork = content.indexOf('artisan zapar:upgrade-legacy-artwork')
  const configCache = content.indexOf('artisan config:cache')

  assert.ok(storageRoot !== -1, 'deploy-ssh.yml does not create storage/app/public/images before the link')
  assert.ok(storageGuard !== -1, 'deploy-ssh.yml does not guard storage:link with a public/storage check')
  assert.ok(storageLink !== -1, 'deploy-ssh.yml does not run storage:link --relative')
  assert.ok(
    storageReachable !== -1,
    'deploy-ssh.yml does not verify that public/storage/images resolves after the link',
  )
  assert.ok(configClear !== -1, 'deploy-ssh.yml does not clear the cached config')
  assert.ok(legacyArtwork !== -1, 'deploy-ssh.yml does not run zapar:upgrade-legacy-artwork')
  assert.ok(configCache !== -1, 'deploy-ssh.yml does not run config:cache')
  assert.ok(bridge < storageRoot, 'the storage/app/public target must be created after the data bridge')
  assert.ok(storageRoot < storageLink, 'storage/app/public/images must exist before storage:link')
  assert.ok(storageGuard < storageLink, 'storage:link must be the guarded command')
  assert.ok(storageLink < storageReachable, 'public/storage/images must be verified after storage:link')
  assert.ok(storageReachable < configClear, 'config:clear must run after the storage reachability check')
  assert.ok(storageLink < configClear, 'config:clear must run after the conditional storage:link')
  assert.match(
    content,
    /if \[ ! -d public\/storage\/images \]; then\n\s+echo[^\n]*\n\s+exit 1\n\s+fi/,
    'the unreachable public/storage/images check must abort the deploy with exit 1',
  )
  assert.ok(configClear < legacyArtwork, 'legacy artwork must be copied after config:clear')
  assert.ok(legacyArtwork < configCache, 'legacy artwork must be copied before config:cache')
  assert.doesNotMatch(content, /storage:link --relative --force/)
})

test('no workflow keys its concurrency on the caller workflow name', () => {
  for (const file of workflowFiles) {
    const group = concurrencyGroup(file)

    if (group === null) {
      continue
    }

    assert.doesNotMatch(
      group,
      /github\.workflow/,
      `${file} groups concurrency by github.workflow, which resolves to the caller and cancels its siblings`,
    )
  }
})

test('each suite workflow serializes only its own runs per ref', () => {
  const ref = '${{ github.ref }}'

  for (const file of suiteWorkflows) {
    assert.equal(
      concurrencyGroup(file),
      `${file.replace(/\.ya?ml$/, '')}-${ref}`,
      `${file} must key concurrency on its own workflow, not on the caller's`,
    )
  }
})
