#!/usr/bin/env node

import { existsSync, readFileSync } from 'node:fs'
import { execSync } from 'node:child_process'
import { join, dirname } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'

const scriptDir = dirname(fileURLToPath(import.meta.url))
const root = join(scriptDir, '..', '..')
const acknowledgedFile = join(scriptDir, 'baselines/acknowledged-risky-migrations.json')
const preferredBaseRef = process.env.GUARD_MIGRATION_BASE || 'origin/main_v8'
const baseCandidates = [preferredBaseRef, 'main_v8', 'origin/main', 'main']

const riskyPatterns = [
  { label: 'drop column', regex: /->dropColumn\s*\(/g },
  { label: 'rename table', regex: /Schema::rename\s*\(/g },
  { label: 'rename column', regex: /->renameColumn\s*\(/g },
  { label: 'change column', regex: /->change\s*\(/g },
]

const dropTableRegex = /Schema::drop(?!Column)(?:IfExists)?\s*\(\s*['"]([^'"]+)['"]/g
const createTableRegex = /Schema::create\s*\(\s*['"]([^'"]+)['"]/g

const migrationFilePattern = /^(?:database|app\/Features\/[^/]+\/database)\/migrations\/.+\.php$/

export const isMigrationFile = file => migrationFilePattern.test(file)

export const extractMethodBody = (content, methodName) => {
  const signature = new RegExp(`function\\s+${methodName}\\s*\\([^)]*\\)[^{]*\\{`, 'm')
  const match = signature.exec(content)

  if (!match) {
    return null
  }

  let index = match.index + match[0].length - 1
  let depth = 0
  const bodyStart = index + 1

  for (; index < content.length; index++) {
    const char = content[index]

    if (char === '{') {
      depth++
    } else if (char === '}') {
      depth--

      if (depth === 0) {
        return content.slice(bodyStart, index)
      }
    }
  }

  return null
}

const tableNamesFrom = (body, regex) => {
  const names = new Set()
  const pattern = new RegExp(regex.source, regex.flags)

  for (const match of body.matchAll(pattern)) {
    names.add(match[1])
  }

  return names
}

export const findRiskyOperationsInUp = upBody => {
  if (!upBody) {
    return [{ risk: 'missing up() method' }]
  }

  const findings = []
  const recreatedTables = tableNamesFrom(upBody, createTableRegex)

  for (const match of upBody.matchAll(dropTableRegex)) {
    if (!recreatedTables.has(match[1])) {
      findings.push({ risk: 'drop table', detail: match[1] })
    }
  }

  for (const pattern of riskyPatterns) {
    pattern.regex.lastIndex = 0

    if (pattern.regex.test(upBody)) {
      findings.push({ risk: pattern.label })
    }
  }

  return findings
}

const resolveBaseRef = () => {
  for (const candidate of baseCandidates) {
    try {
      execSync(`git -C "${root}" rev-parse --verify ${candidate}`, { stdio: 'ignore' })
      return candidate
    } catch {
      // try next
    }
  }

  throw new Error(`No valid base ref found. Tried: ${baseCandidates.join(', ')}`)
}

export const loadAcknowledgedRiskyMigrations = (file = acknowledgedFile) => {
  if (!existsSync(file)) {
    return new Set()
  }

  const { acknowledged = {} } = JSON.parse(readFileSync(file, 'utf8'))
  return new Set(Object.keys(acknowledged))
}

const run = () => {
  const baseRef = resolveBaseRef()

  const changedFiles = execSync(`git -C "${root}" diff --name-only ${baseRef}...HEAD`, { encoding: 'utf8' })
    .split('\n')
    .map(line => line.trim())
    .filter(Boolean)
    .filter(isMigrationFile)

  const acknowledged = loadAcknowledgedRiskyMigrations()
  const acknowledgedFiles = changedFiles.filter(file => acknowledged.has(file))
  const guardableFiles = changedFiles.filter(file => !acknowledged.has(file))
  const allowLabel = process.env.GUARD_MIGRATION_ACK === '1'
  const findings = []

  for (const relativePath of guardableFiles) {
    const absolutePath = join(root, relativePath)
    const content = readFileSync(absolutePath, 'utf8')
    const upBody = extractMethodBody(content, 'up')

    for (const finding of findRiskyOperationsInUp(upBody)) {
      findings.push({
        file: relativePath,
        risk: finding.detail ? `${finding.risk} (${finding.detail})` : finding.risk,
      })
    }
  }

  if (acknowledgedFiles.length > 0) {
    console.log(`Skipped ${acknowledgedFiles.length} acknowledged migration(s) from the guard baseline.`)
  }

  if (findings.length === 0) {
    console.log(`No risky migration up() operations found against ${baseRef}.`)
    process.exit(0)
  }

  console.error(`Risky migration up() operations detected against ${baseRef}:`)
  for (const finding of findings) {
    console.error(`- ${finding.file}: ${finding.risk}`)
  }

  if (!allowLabel) {
    console.error('\nRollback-only drops in down() are ignored. Set GUARD_MIGRATION_ACK=1 only for intentional risky up() changes.')
    process.exit(1)
  }

  console.log('\nAcknowledged with GUARD_MIGRATION_ACK=1.')
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  run()
}
