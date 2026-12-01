import assert from 'node:assert/strict'
import test from 'node:test'
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import {
  parseFrontmatter,
  validateSkill,
  validateSubagent,
  validateCommand,
  validateOpencodeJson,
  findDocReferences,
  checkDocReferences,
  findScriptReferences,
  checkScriptReferences,
} from './agentic-docs-guard.mjs'

test('parseFrontmatter extracts key-value pairs', () => {
  const content = '---\nname: Foo\ndescription: Bar\n---\n# Body'
  const fm = parseFrontmatter(content)
  assert.equal(fm.name, 'Foo')
  assert.equal(fm.description, 'Bar')
})

test('parseFrontmatter returns null without frontmatter', () => {
  assert.equal(parseFrontmatter('# No frontmatter'), null)
})

test('validateSkill passes with name and description', () => {
  const content = '---\nname: Test\ndescription: A test skill\n---\n# Body'
  assert.deepEqual(validateSkill(content, 'test.md'), [])
})

test('validateSkill fails without name', () => {
  const content = '---\ndescription: A test skill\n---\n# Body'
  const errors = validateSkill(content, 'test.md')
  assert.ok(errors.some(e => e.includes('name')))
})

test('validateSkill fails without description', () => {
  const content = '---\nname: Test\n---\n# Body'
  const errors = validateSkill(content, 'test.md')
  assert.ok(errors.some(e => e.includes('description')))
})

test('validateSubagent passes with description and mode', () => {
  const content = '---\ndescription: A subagent\nmode: subagent\n---\n# Body'
  assert.deepEqual(validateSubagent(content, 'test.md'), [])
})

test('validateSubagent fails without mode', () => {
  const content = '---\ndescription: A subagent\n---\n# Body'
  const errors = validateSubagent(content, 'test.md')
  assert.ok(errors.some(e => e.includes('mode')))
})

test('validateOpencodeJson passes valid JSON', () => {
  assert.deepEqual(validateOpencodeJson('{"a":1}'), [])
})

test('validateOpencodeJson fails invalid JSON', () => {
  const errors = validateOpencodeJson('{bad json}')
  assert.ok(errors.length > 0)
})

test('findDocReferences extracts docs/zapar paths', () => {
  const content = 'See docs/zapar/workflow.md and docs/zapar/deploy.md'
  const refs = findDocReferences(content)
  assert.ok(refs.has('workflow.md'))
  assert.ok(refs.has('deploy.md'))
})

test('checkDocReferences reports missing files', () => {
  const content = 'See docs/zapar/nonexistent.md'
  const errors = checkDocReferences(content, '/tmp')
  assert.ok(errors.some(e => e.includes('nonexistent.md')))
})

test('validateCommand passes with and without frontmatter', () => {
  assert.deepEqual(validateCommand('Review $ARGUMENTS.\n', 'cmd.md'), [])
  assert.deepEqual(
    validateCommand('---\ndescription: Do a thing\nagent: build\n---\n\nDo it.\n', 'cmd.md'),
    [],
  )
})

test('validateCommand fails on an empty command', () => {
  const errors = validateCommand('   \n', 'cmd.md')
  assert.ok(errors.some(e => e.includes('command is empty')))
})

test('validateCommand fails on broken frontmatter', () => {
  const errors = validateCommand('---\ndescription: missing the closing fence\n', 'cmd.md')
  assert.ok(errors.some(e => e.includes('invalid frontmatter')))
})

test('validateCommand fails on an empty description', () => {
  const errors = validateCommand('---\ndescription:\n---\n\nDo it.\n', 'cmd.md')
  assert.ok(errors.some(e => e.includes("empty 'description'")))
})

test('findScriptReferences extracts every scripts/*.sh reference', () => {
  const content = 'Run `scripts/worktree.sh path x` and then `scripts/rebase-zapar-branches.sh`.'
  const refs = findScriptReferences(content)
  assert.ok(refs.has('scripts/worktree.sh'))
  assert.ok(refs.has('scripts/rebase-zapar-branches.sh'))
  assert.equal(refs.size, 2)
})

test('checkScriptReferences reports a missing script', () => {
  const errors = checkScriptReferences('Use scripts/nope.sh', '/tmp', 'AGENTS.md')
  assert.ok(errors.some(e => e.includes('scripts/nope.sh')))
})

test('checkScriptReferences accepts a script that exists', () => {
  const directory = mkdtempSync(join(tmpdir(), 'zapar-docs-guard-'))
  try {
    mkdirSync(join(directory, 'scripts'))
    writeFileSync(join(directory, 'scripts', 'real.sh'), '#!/usr/bin/env bash\n')

    assert.deepEqual(checkScriptReferences('Use scripts/real.sh', directory, 'cmd.md'), [])
  } finally {
    rmSync(directory, { recursive: true, force: true })
  }
})
