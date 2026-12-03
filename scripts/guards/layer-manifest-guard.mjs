#!/usr/bin/env node

import { existsSync, readFileSync, writeFileSync } from 'node:fs'
import { execFileSync } from 'node:child_process'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..')
const GENERATED = 'docs/zapar/layers.json'
const DECLARED = 'docs/zapar/layers.upstream.json'
const EXCLUDED = [GENERATED, DECLARED]
const EXCLUDED_PATHS = new Set(EXCLUDED)
const STATES = new Set(['ready', 'needs-platform-first', 'needs-recut', 'not-upstreamable', 'upstreamed'])
const MODE = process.argv.includes('--write') ? 'write' : 'check'
const UNKNOWN_ARGUMENTS = process.argv
  .slice(2)
  .filter(argument => argument.startsWith('--') && !['--write', '--check'].includes(argument))

const fail = message => {
  console.error(`layer-manifest: ${message}`)
  process.exit(1)
}

if (UNKNOWN_ARGUMENTS.length) {
  fail(`unknown argument${UNKNOWN_ARGUMENTS.length === 1 ? '' : 's'}: ${UNKNOWN_ARGUMENTS.join(', ')}`)
}

const git = (args, { allowFail = false } = {}) => {
  try {
    return execFileSync('git', args, {
      cwd: ROOT,
      encoding: 'utf8',
      maxBuffer: 1024 * 1024 * 256,
      stdio: ['ignore', 'pipe', 'pipe'],
    })
  } catch (error) {
    if (allowFail) return null
    const stderr = error.stderr?.toString?.() ?? ''
    fail(`git ${args.join(' ')} failed${stderr ? `: ${stderr.trim()}` : ''}`)
  }
}

const tryGit = args => git(args, { allowFail: true })?.trim() || null

const readJson = (path, label) => {
  if (!existsSync(join(ROOT, path))) fail(`${label} is missing`)
  try {
    return JSON.parse(readFileSync(join(ROOT, path), 'utf8'))
  } catch (error) {
    fail(`${label} is not valid JSON: ${error.message}`)
  }
}

const upstreamCommit = tryGit(['rev-parse', '--verify', '-q', 'upstream/master'])
if (!upstreamCommit) {
  fail('upstream/master is not available; fetch it before running the layer manifest guard')
}

const declared = readJson(DECLARED, DECLARED)

if (declared.schema !== 1) fail(`${DECLARED}: schema must be 1`)
if (declared.base !== 'upstream/master') fail(`${DECLARED}: base must be "upstream/master"`)
if (!declared.seams || typeof declared.seams !== 'object' || Array.isArray(declared.seams)) {
  fail(`${DECLARED}: seams must be an object keyed by seam id`)
}
if (!Array.isArray(declared.layers) || declared.layers.length !== 19) {
  fail(`${DECLARED}: layers must contain exactly 19 entries`)
}

const declaredLayers = [...declared.layers].sort((left, right) => left.index - right.index)
const refs = new Set()
const seamPathToId = new Map()

for (const [index, layer] of declaredLayers.entries()) {
  if (layer.index !== index) {
    fail(`${DECLARED}: layer indices must be contiguous from 0 to 18; found ${layer.index} at position ${index}`)
  }
  if (typeof layer.ref !== 'string' || !layer.ref.trim()) {
    fail(`${DECLARED}: layer ${index} must declare a non-empty ref`)
  }
  if (refs.has(layer.ref)) fail(`${DECLARED}: ref "${layer.ref}" is declared more than once`)
  refs.add(layer.ref)
  if (!STATES.has(layer.state)) {
    fail(`${DECLARED}: layer ${index} has unknown state "${layer.state}"`)
  }
  if (!Array.isArray(layer.pages) || layer.pages.length === 0) {
    fail(`${DECLARED}: layer ${index} must declare at least one page`)
  }
  if (!Array.isArray(layer.requires)) {
    fail(`${DECLARED}: layer ${index} requires must be an array`)
  }
  if (typeof layer.note !== 'string' || !layer.note.trim()) {
    fail(`${DECLARED}: layer ${index} must declare a note`)
  }
}

for (const [id, paths] of Object.entries(declared.seams)) {
  if (!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(id)) fail(`${DECLARED}: invalid seam id "${id}"`)
  if (!Array.isArray(paths) || paths.length === 0) fail(`${DECLARED}: seam "${id}" must list at least one path`)
  for (const path of paths) {
    if (typeof path !== 'string' || !path.trim()) fail(`${DECLARED}: seam "${id}" has an empty path`)
    if (seamPathToId.has(path)) {
      fail(`${DECLARED}: path "${path}" is declared in both "${seamPathToId.get(path)}" and "${id}"`)
    }
    seamPathToId.set(path, id)
  }
}

const knownSeamIds = new Set(Object.keys(declared.seams))
for (const layer of declaredLayers) {
  const seen = new Set()
  for (const id of layer.requires) {
    if (typeof id !== 'string' || !knownSeamIds.has(id)) {
      fail(`${DECLARED}: layer ${layer.index} requires unknown seam "${id}"`)
    }
    if (seen.has(id)) fail(`${DECLARED}: layer ${layer.index} lists seam "${id}" more than once in requires`)
    seen.add(id)
  }
}

let commits = null
let location = 'local'

const mainCommit = tryGit(['rev-parse', '--verify', '-q', 'main'])
if (mainCommit) {
  const count = Number(git(['rev-list', '--first-parent', '--count', 'upstream/master..main']).trim())
  if (count === 19) {
    location = 'main'
    commits = git(['rev-list', '--reverse', '--first-parent', 'upstream/master..main'])
      .trim()
      .split('\n')
      .filter(Boolean)
  }
}

if (!commits) {
  commits = declaredLayers.map(layer => {
    const commit = tryGit(['rev-parse', '--verify', '-q', layer.ref])
    if (!commit) {
      fail(`${DECLARED}: layer ${layer.index} ref "${layer.ref}" does not resolve; fetch the anchors or run the guard on the full stack`)
    }
    return commit
  })
}

if (commits.length !== 19) {
  fail(`expected 19 layers, found ${commits.length}`)
}

for (const [index, commit] of commits.entries()) {
  const parents = git(['rev-list', '--parents', '-n', '1', commit]).trim().split(/\s+/)
  if (parents.length !== 2) {
    fail(`layer ${index} is not a linear commit (${parents.length - 1} parents)`)
  }
  const expected = index === 0 ? upstreamCommit : commits[index - 1]
  if (parents[1] !== expected) {
    fail(`layer ${index} parent does not match ${index === 0 ? 'upstream/master' : `layer ${index - 1}`}`)
  }
}

const tipCommit = commits[commits.length - 1]
const pathsAt = revision =>
  new Set(
    git(['ls-tree', '-r', '-z', '--name-only', revision])
      .split('\0')
      .filter(Boolean),
  )

const tipPaths = pathsAt(tipCommit)
const upstreamPaths = pathsAt('upstream/master')

for (const [id, paths] of Object.entries(declared.seams)) {
  for (const path of paths) {
    if (!tipPaths.has(path)) fail(`${DECLARED}: seam "${id}" path does not exist at the tip: ${path}`)
  }
}

for (const layer of declaredLayers) {
  for (const page of layer.pages) {
    if (typeof page !== 'string' || !page.startsWith('docs/zapar/features/')) {
      fail(`${DECLARED}: layer ${layer.index} page must start with docs/zapar/features/: ${page}`)
    }
    if (!tipPaths.has(page)) fail(`${DECLARED}: layer ${layer.index} page does not exist at the tip: ${page}`)
  }
}

const classify = path => {
  if (seamPathToId.has(path)) return 'seam'
  if (path.startsWith('app/Features/')) {
    const module = path.slice('app/Features/'.length).split('/')[0]
    if (module && module !== 'Support') return 'module'
  }
  if (path.startsWith('resources/assets/js/features/')) {
    const rest = path.slice('resources/assets/js/features/'.length)
    if (rest.includes('/')) return 'module'
  }
  return 'central'
}

const deltaOf = commit => {
  const names = git(['diff', '--name-only', '--no-renames', '-z', `${commit}~1`, commit])
    .split('\0')
    .filter(Boolean)
    .filter(path => !EXCLUDED_PATHS.has(path))
    .sort()

  const numstat = new Map()
  const records = git(['diff', '--numstat', '--no-renames', '-z', `${commit}~1`, commit])
    .split('\0')
    .filter(Boolean)

  for (const record of records) {
    const [added, deleted, ...rest] = record.split('\t')
    const path = rest.join('\t')
    numstat.set(path, added === '-' || deleted === '-' ? [0, 0] : [Number(added), Number(deleted)])
  }

  return { names, numstat }
}

const generatedLayers = commits.map((commit, index) => {
  const { names, numstat } = deltaOf(commit)
  const paths = { module: [], central: [], seam: [] }
  let conflictSurface = 0
  let deletedAtTip = 0

  for (const path of names) {
    paths[classify(path)].push(path)
    if (upstreamPaths.has(path)) {
      const [added, deleted] = numstat.get(path) ?? [0, 0]
      conflictSurface += added + deleted
    }
    if (!tipPaths.has(path)) deletedAtTip += 1
  }

  const seamsTouched = [...new Set(paths.seam.map(path => seamPathToId.get(path)))].sort()

  return {
    index,
    counts: {
      paths: names.length,
      module: paths.module.length,
      central: paths.central.length,
      seam: paths.seam.length,
    },
    conflictSurface,
    deletedAtTip,
    seamsTouched,
    paths,
  }
})

for (const layer of generatedLayers) {
  const declaredLayer = declaredLayers[layer.index]
  const requires = new Set(declaredLayer.requires)
  // Layer 0 is the provider of the seams, so it may list none of the seams it exposes.
  if (layer.index !== 0) {
    for (const id of layer.seamsTouched) {
      if (!requires.has(id)) {
        fail(`layer ${layer.index} (${declaredLayer.ref}): seamsTouched not declared in requires: ${id}`)
      }
    }
  }
  if (declaredLayer.state === 'ready' && declaredLayer.requires.length > 0) {
    fail(`layer ${layer.index} (${declaredLayer.ref}): state "ready" requires an empty requires list (found: ${declaredLayer.requires.join(', ')})`)
  }
}

const totals = generatedLayers.reduce(
  (result, layer) => ({
    paths: result.paths + layer.counts.paths,
    module: result.module + layer.counts.module,
    central: result.central + layer.counts.central,
    seam: result.seam + layer.counts.seam,
    conflictSurface: result.conflictSurface + layer.conflictSurface,
    deletedAtTip: result.deletedAtTip + layer.deletedAtTip,
  }),
  { paths: 0, module: 0, central: 0, seam: 0, conflictSurface: 0, deletedAtTip: 0 },
)

const generated = {
  schema: 1,
  base: 'upstream/master',
  excluded: EXCLUDED,
  layers: generatedLayers,
  totals,
}

const serialized = `${JSON.stringify(generated, null, 2)}\n`
const manifestPath = join(ROOT, GENERATED)

if (MODE === 'write') {
  writeFileSync(manifestPath, serialized)
  console.log(`wrote ${GENERATED} (${Buffer.byteLength(serialized)} bytes, ${generatedLayers.length} layers)`)
  process.exit(0)
}

if (!existsSync(manifestPath)) fail(`${GENERATED} is missing; run with --write`)

const actualText = readFileSync(manifestPath, 'utf8')
if (actualText === serialized) {
  console.log(`layer manifest: OK (${location} mode, ${generatedLayers.length} layers, ${Buffer.byteLength(serialized)} bytes)`)
  process.exit(0)
}

let actual
try {
  actual = JSON.parse(actualText)
} catch (error) {
  fail(`${GENERATED} is not valid JSON: ${error.message}`)
}

const differences = []
const compare = (label, expected, found) => {
  if (JSON.stringify(expected) !== JSON.stringify(found)) {
    differences.push(`${label}: expected ${JSON.stringify(expected)}, found ${JSON.stringify(found)}`)
  }
}

compare('schema', generated.schema, actual.schema)
compare('base', generated.base, actual.base)
compare('excluded', generated.excluded, actual.excluded)

const actualLayers = Array.isArray(actual.layers) ? actual.layers : []
if (actualLayers.length !== generatedLayers.length) {
  differences.push(`layer count: expected ${generatedLayers.length}, found ${actualLayers.length}`)
}

const comparePaths = (layerIndex, category, expected, found) => {
  const expectedSet = new Set(expected)
  const foundSet = new Set(found)
  for (const path of expected) {
    if (!foundSet.has(path)) differences.push(`layer ${layerIndex}: ${category} path missing from manifest: ${path}`)
  }
  for (const path of found) {
    if (!expectedSet.has(path)) differences.push(`layer ${layerIndex}: ${category} path unexpected in manifest: ${path}`)
  }
}

for (const expectedLayer of generatedLayers) {
  const foundLayer = actualLayers.find(layer => layer?.index === expectedLayer.index)
  if (!foundLayer) {
    differences.push(`layer ${expectedLayer.index}: missing from manifest`)
    continue
  }

  for (const key of ['paths', 'module', 'central', 'seam']) {
    compare(`layer ${expectedLayer.index}: counts.${key}`, expectedLayer.counts[key], foundLayer.counts?.[key])
  }
  compare(`layer ${expectedLayer.index}: conflictSurface`, expectedLayer.conflictSurface, foundLayer.conflictSurface)
  compare(`layer ${expectedLayer.index}: deletedAtTip`, expectedLayer.deletedAtTip, foundLayer.deletedAtTip)
  comparePaths(expectedLayer.index, 'seam', expectedLayer.seamsTouched, foundLayer.seamsTouched ?? [])
  for (const category of ['module', 'central', 'seam']) {
    comparePaths(expectedLayer.index, category, expectedLayer.paths[category], foundLayer.paths?.[category] ?? [])
  }

  const allowed = new Set(['index', 'counts', 'conflictSurface', 'deletedAtTip', 'seamsTouched', 'paths'])
  for (const key of Object.keys(foundLayer)) {
    if (!allowed.has(key)) differences.push(`layer ${expectedLayer.index}: unexpected field "${key}"`)
  }
  for (const key of Object.keys(foundLayer.paths ?? {})) {
    if (!['module', 'central', 'seam'].includes(key)) {
      differences.push(`layer ${expectedLayer.index}: unexpected paths field "${key}"`)
    }
  }
}

compare('totals', generated.totals, actual.totals)

if (!differences.length) {
  differences.push(`byte content differs (expected ${Buffer.byteLength(serialized)} bytes, found ${Buffer.byteLength(actualText)} bytes)`)
}

for (const difference of differences.slice(0, 20)) {
  console.error(`layer-manifest: ${difference}`)
}
if (differences.length > 20) {
  console.error(`layer-manifest: ... ${differences.length - 20} more differences`)
}
process.exit(1)
