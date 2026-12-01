#!/usr/bin/env node
import { execFileSync } from 'node:child_process'
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

export const RELEASE_TAG_PATTERN = /^zapar_v([0-9]+)\.([0-9]+)\.([0-9]+)(?:-([1-9][0-9]*))?$/

/**
 * Parse a release tag into its version and optional subversion.
 *
 * @param {string} tag
 * @returns {{ version: string, revision: number | null } | null}
 */
export function parseReleaseTag(tag) {
  const match = RELEASE_TAG_PATTERN.exec(tag)
  if (!match) {
    return null
  }

  const [, major, minor, patch, revision] = match
  return {
    version: `${major}.${minor}.${patch}`,
    revision: revision === undefined ? null : Number(revision),
  }
}

/**
 * Normalize the repository `.version` file to `X.X.X`.
 *
 * @param {string} rawVersion
 * @returns {string}
 */
export function normalizeVersion(rawVersion) {
  return rawVersion.trim().replace(/^v/, '')
}

/**
 * Validate a release tag against the repository version, the tag object and the
 * tags that already exist. Git-independent so it can be tested with fixtures.
 *
 * @param {{
 *   tag: string,
 *   version: string,
 *   existingTags?: string[],
 *   tagType?: string,
 *   ancestorOfMain?: boolean,
 * }} input
 * @returns {{ ok: boolean, parsed: { version: string, revision: number | null } | null, errors: string[] }}
 */
export function validateReleaseTag({
  tag,
  version,
  existingTags = [],
  tagType = 'tag',
  ancestorOfMain = true,
}) {
  const errors = []
  const parsed = parseReleaseTag(tag)
  const expectedVersion = normalizeVersion(version)

  if (parsed === null) {
    return {
      ok: false,
      parsed: null,
      errors: [`tag ${tag} does not match zapar_vX.X.X or zapar_vX.X.X-Y`],
    }
  }

  if (parsed.version !== expectedVersion) {
    errors.push(`tag version ${parsed.version} does not match .version ${expectedVersion}`)
  }

  if (tagType !== 'tag') {
    errors.push('the release tag must be annotated')
  }

  if (!ancestorOfMain) {
    errors.push('the tagged commit is not an ancestor of main')
  }

  const baseTag = `zapar_v${parsed.version}`
  const otherTags = existingTags.filter(existingTag => existingTag !== tag)

  if (parsed.revision !== null) {
    if (!otherTags.includes(baseTag)) {
      errors.push(`subversion ${tag} requires the base tag ${baseTag} to exist first`)
    }

    const revisions = otherTags
      .map(existingTag => parseReleaseTag(existingTag))
      .filter(existingTag => existingTag !== null && existingTag.version === parsed.version)
      .map(existingTag => existingTag.revision)
      .filter(revision => revision !== null)

    const nextRevision = revisions.length === 0 ? 1 : Math.max(...revisions) + 1
    if (parsed.revision !== nextRevision) {
      errors.push(`subversion must be ${nextRevision} for ${baseTag}, got ${parsed.revision}`)
    }
  }

  return {
    ok: errors.length === 0,
    parsed,
    errors,
  }
}

/**
 * Read the git facts the validator needs: tag type, ancestry and existing tags.
 *
 * @param {{ tag: string, mainRef: string, repo: string }} input
 * @returns {{ tagType: string, tagSha: string, ancestorOfMain: boolean, existingTags: string[] }}
 */
export function collectGitFacts({ tag, mainRef, repo }) {
  const git = args =>
    execFileSync('git', args, {
      cwd: repo,
      encoding: 'utf8',
      stdio: ['ignore', 'pipe', 'pipe'],
    }).trim()

  const tagType = git(['cat-file', '-t', `refs/tags/${tag}`])
  const tagSha = git(['rev-list', '-n', '1', tag])
  const existingTags = git(['tag', '--list', 'zapar_v*'])
    .split('\n')
    .filter(Boolean)

  let ancestorOfMain = false
  try {
    execFileSync('git', ['merge-base', '--is-ancestor', `${tagSha}^{commit}`, mainRef], {
      cwd: repo,
      stdio: ['ignore', 'ignore', 'pipe'],
    })
    ancestorOfMain = true
  } catch (error) {
    if (error.status !== 1) {
      throw error
    }
  }

  return { tagType, tagSha, ancestorOfMain, existingTags }
}

export function parseArguments(argv) {
  const options = {
    tag: '',
    versionFile: '.version',
    mainRef: 'origin/main',
    repo: process.cwd(),
    help: false,
  }
  const positional = []

  for (let index = 0; index < argv.length; index += 1) {
    const argument = argv[index]

    if (argument === '--help' || argument === '-h') {
      options.help = true
    } else if (argument === '--version-file') {
      options.versionFile = argv[index + 1] ?? ''
      index += 1
    } else if (argument === '--main-ref') {
      options.mainRef = argv[index + 1] ?? ''
      index += 1
    } else if (argument === '--repo') {
      options.repo = argv[index + 1] ?? ''
      index += 1
    } else if (argument.startsWith('--')) {
      throw new Error(`unknown option: ${argument}`)
    } else {
      positional.push(argument)
    }
  }

  options.tag = positional[0] ?? ''
  if (positional.length > 1) {
    throw new Error(`unexpected argument: ${positional[1]}`)
  }

  return options
}

function usage() {
  return `Usage: node scripts/ci/release-tag.mjs <tag> [options]

Validates a zapar release tag:
  - the format is zapar_vX.X.X or zapar_vX.X.X-Y;
  - X.X.X equals the repository .version without a leading v;
  - the tag object is annotated;
  - the tagged commit is an ancestor of the main ref;
  - -Y is the next subversion of an existing base tag.

Options:
  --version-file <path>  Version file to compare against (default: .version).
  --main-ref <ref>       Main ref for the ancestry check (default: origin/main).
  --repo <path>          Repository to inspect (default: the current directory).
  --help                 Show this help.
`
}

function main() {
  let options
  try {
    options = parseArguments(process.argv.slice(2))
  } catch (error) {
    process.stderr.write(`${error.message}\n\n${usage()}`)
    return 1
  }

  if (options.help) {
    process.stdout.write(usage())
    return 0
  }

  if (options.tag === '') {
    process.stderr.write(`a tag is required\n\n${usage()}`)
    return 1
  }

  const versionPath = resolve(options.repo, options.versionFile)
  let version
  try {
    version = readFileSync(versionPath, 'utf8')
  } catch (error) {
    process.stderr.write(`cannot read ${versionPath}: ${error.message}\n`)
    return 1
  }

  let facts
  try {
    facts = collectGitFacts({
      tag: options.tag,
      mainRef: options.mainRef,
      repo: options.repo,
    })
  } catch (error) {
    process.stderr.write(`cannot inspect git state: ${error.message}\n`)
    return 1
  }

  const result = validateReleaseTag({ tag: options.tag, version, ...facts })

  process.stdout.write(`tag:        ${options.tag}\n`)
  process.stdout.write(`version:    ${normalizeVersion(version)}\n`)
  process.stdout.write(`base:       ${result.parsed ? `zapar_v${result.parsed.version}` : '(invalid)'}\n`)
  process.stdout.write(`subversion: ${result.parsed?.revision ?? 'none'}\n`)
  process.stdout.write(`annotated:  ${facts.tagType === 'tag' ? 'yes' : 'no'}\n`)
  process.stdout.write(`on main:    ${facts.ancestorOfMain ? 'yes' : 'no'}\n`)

  if (!result.ok) {
    for (const error of result.errors) {
      process.stderr.write(`ERROR: ${error}\n`)
    }
    return 1
  }

  process.stdout.write('OK: release tag is valid.\n')
  return 0
}

if (process.argv[1] && fileURLToPath(import.meta.url) === resolve(process.argv[1])) {
  process.exitCode = main()
}
