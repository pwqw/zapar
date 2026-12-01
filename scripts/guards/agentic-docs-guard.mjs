#!/usr/bin/env node

import { existsSync, readFileSync, readdirSync, statSync } from 'node:fs'
import { join, dirname, relative } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'

const scriptDir = dirname(fileURLToPath(import.meta.url))
const root = join(scriptDir, '..', '..')

const SKILLS_DIR = join(root, '.opencode', 'skills')
const AGENTS_DIR = join(root, '.opencode', 'agents')
const COMMANDS_DIR = join(root, '.opencode', 'commands')
const OPENCODE_JSON = join(root, '.opencode', 'opencode.json')
const AGENTS_MD = join(root, 'AGENTS.md')
const DOCS_ZAPAR = join(root, 'docs', 'zapar')

export const parseFrontmatter = (content) => {
  const match = content.match(/^---\n([\s\S]*?)\n---/)
  if (!match) return null
  const fm = {}
  for (const line of match[1].split('\n')) {
    const kv = line.match(/^(\w[\w-]*):\s*(.*)$/)
    if (kv) {
      fm[kv[1]] = kv[2].trim()
    }
  }
  return fm
}

export const validateSkill = (content, filePath) => {
  const errors = []
  const fm = parseFrontmatter(content)
  if (!fm) {
    errors.push(`${filePath}: missing or invalid frontmatter`)
    return errors
  }
  if (!fm.name) errors.push(`${filePath}: frontmatter missing 'name'`)
  if (!fm.description) errors.push(`${filePath}: frontmatter missing 'description'`)
  return errors
}

export const validateSubagent = (content, filePath) => {
  const errors = []
  const fm = parseFrontmatter(content)
  if (!fm) {
    errors.push(`${filePath}: missing or invalid frontmatter`)
    return errors
  }
  if (!fm.description) errors.push(`${filePath}: frontmatter missing 'description'`)
  if (!fm.mode) errors.push(`${filePath}: frontmatter missing 'mode'`)
  return errors
}

export const validateCommand = (content, filePath) => {
  const errors = []
  if (content.trim() === '') {
    errors.push(`${filePath}: command is empty`)
    return errors
  }

  const declaresFrontmatter = content.trimStart().startsWith('---')
  const fm = parseFrontmatter(content)

  if (declaresFrontmatter && !fm) {
    errors.push(`${filePath}: invalid frontmatter`)
    return errors
  }

  if (fm && fm.description === '') {
    errors.push(`${filePath}: frontmatter has an empty 'description'`)
  }

  return errors
}

export const validateOpencodeJson = (content) => {
  try {
    JSON.parse(content)
    return []
  } catch (e) {
    return [`opencode.json: invalid JSON — ${e.message}`]
  }
}

export const findDocReferences = (content) => {
  const refs = new Set()
  const regex = /docs\/zapar\/([\w./-]+)/g
  let m
  while ((m = regex.exec(content)) !== null) {
    refs.add(m[1])
  }
  return refs
}

export const checkDocReferences = (agentsMdContent, rootDir) => {
  const errors = []
  const refs = findDocReferences(agentsMdContent)
  for (const ref of refs) {
    const fullPath = join(rootDir || root, 'docs', 'zapar', ref)
    if (!existsSync(fullPath)) {
      errors.push(`AGENTS.md references missing file: docs/zapar/${ref}`)
    }
  }
  return errors
}

export const findScriptReferences = (content) => {
  const refs = new Set()
  const regex = /scripts\/[\w./-]+\.sh/g
  let m
  while ((m = regex.exec(content)) !== null) {
    refs.add(m[0])
  }
  return refs
}

export const checkScriptReferences = (content, rootDir, label) => {
  const errors = []
  for (const ref of findScriptReferences(content)) {
    if (!existsSync(join(rootDir || root, ref))) {
      errors.push(`${label} references missing script: ${ref}`)
    }
  }
  return errors
}

export const collectMarkdownFiles = (directory) => {
  const files = []
  if (!existsSync(directory)) return files

  for (const entry of readdirSync(directory, { withFileTypes: true })) {
    const fullPath = join(directory, entry.name)
    if (entry.isDirectory()) {
      files.push(...collectMarkdownFiles(fullPath))
    } else if (entry.isFile() && entry.name.endsWith('.md')) {
      files.push(fullPath)
    }
  }

  return files
}

const run = () => {
  const errors = []

  // Validate skills
  if (existsSync(SKILLS_DIR)) {
    for (const dir of readdirSync(SKILLS_DIR)) {
      const skillPath = join(SKILLS_DIR, dir, 'SKILL.md')
      if (!statSync(join(SKILLS_DIR, dir)).isDirectory()) continue
      if (!existsSync(skillPath)) {
        errors.push(`Missing SKILL.md in .opencode/skills/${dir}/`)
        continue
      }
      const content = readFileSync(skillPath, 'utf8')
      const label = `.opencode/skills/${dir}/SKILL.md`
      errors.push(...validateSkill(content, label))
      errors.push(...checkScriptReferences(content, root, label))
    }
  }

  // Validate subagents
  if (existsSync(AGENTS_DIR)) {
    for (const file of readdirSync(AGENTS_DIR)) {
      if (!file.endsWith('.md')) continue
      const filePath = join(AGENTS_DIR, file)
      if (!statSync(filePath).isFile()) continue
      const content = readFileSync(filePath, 'utf8')
      const label = `.opencode/agents/${file}`
      errors.push(...validateSubagent(content, label))
      errors.push(...checkScriptReferences(content, root, label))
    }
  }

  // Validate commands
  for (const filePath of collectMarkdownFiles(COMMANDS_DIR)) {
    const content = readFileSync(filePath, 'utf8')
    const label = relative(root, filePath)
    errors.push(...validateCommand(content, label))
    errors.push(...checkScriptReferences(content, root, label))
  }

  // Validate opencode.json
  if (existsSync(OPENCODE_JSON)) {
    const content = readFileSync(OPENCODE_JSON, 'utf8')
    errors.push(...validateOpencodeJson(content))
  }

  // Check AGENTS.md doc and script references
  if (existsSync(AGENTS_MD)) {
    const content = readFileSync(AGENTS_MD, 'utf8')
    errors.push(...checkDocReferences(content, root))
    errors.push(...checkScriptReferences(content, root, 'AGENTS.md'))
  }

  if (errors.length === 0) {
    console.log('Agentic docs guard passed.')
    process.exit(0)
  }

  console.error('Agentic docs guard failed:')
  for (const err of errors) {
    console.error(`- ${err}`)
  }
  process.exit(1)
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  run()
}
