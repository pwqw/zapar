#!/usr/bin/env node
/**
 * Feature purity guard.
 *
 * A feature branch must only change its own module. Everything else is platform or
 * scaffolding and belongs on `main` first, so a feature reaches it by rebasing on
 * `main` instead of editing a central file.
 *
 * Only `feat/NN-*` branches are audited: `fix/` and `chore/` branches are allowed to
 * touch central files. The platform capabilities (`feat/01a-*` through `feat/01e-*`)
 * are not audited either: they exist precisely because their files are central. The
 * comparison starts at the branch's merge-base with the trunk, so a trunk advance on
 * its own never counts as a violation.
 *
 * A feature integrates the trunk by rebasing, never by merging it. Merge commits
 * inside the branch's own range (merge-base..branch) are therefore a violation: they
 * hide the trunk advance from the diff and let a branch drift behind `main`.
 *
 * Usage:
 *   node scripts/guards/feature-purity-guard.mjs [--base <ref>] [--warn] [--json]
 *
 * Exit code 1 when at least one feature touches a central file or carries a merge
 * commit (unless --warn).
 */
import { execFileSync } from 'node:child_process'
import { pathToFileURL } from 'node:url'

export const CENTRAL_FILES = [
  '.env.example',
  'app/Helpers.php',
  'app/Http/Controllers/API/FetchInitialDataController.php',
  'app/Models/User.php',
  'app/Services/SettingService.php',
  'bootstrap/app.php',
  'bootstrap/providers.php',
  'composer.json',
  'composer.lock',
  'config/koel.php',
  'config/services.php',
  'docs/environment-variables.md',
  'package.json',
  'pnpm-lock.yaml',
  'resources/assets/js/App.vue',
  'resources/assets/js/app.ts',
  'resources/assets/js/components/layout/main-wrapper/MainContent.vue',
  'resources/assets/js/components/screens/SettingsScreen.vue',
  'resources/assets/js/composables/usePolicies.ts',
  'resources/assets/js/config/hooks.ts',
  'resources/assets/js/config/routes.ts',
  'resources/assets/js/hooks.ts',
  'resources/assets/js/registerHooks.ts',
  'resources/assets/js/router.ts',
  'resources/assets/js/stores/settingStore.ts',
  'resources/assets/js/types.d.ts',
  'resources/views/base.blade.php',
  'resources/views/index.blade.php',
  'routes/api.base.php',
  'routes/web.base.php',
  'tests/Helpers.php',
  'tests/TestCase.php',
]

export const CENTRAL_PREFIXES = ['app/Http/Middleware/', 'app/Policies/', 'app/Providers/', 'resources/lang/']

export const FEATURE_PATTERN = /^feat\/\d{2}-/

export const PLATFORM_CAPABILITY_PATTERN = /^feat\/01[a-e]-/

export const isPlatformCapability = branch => PLATFORM_CAPABILITY_PATTERN.test(branch)

export const isCentralFile = path =>
  CENTRAL_FILES.includes(path) || CENTRAL_PREFIXES.some(prefix => path.startsWith(prefix))

export const findViolations = changedFiles => changedFiles.filter(isCentralFile)

const git = (...args) =>
  execFileSync('git', args, { encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] })

const branchRefs = () =>
  git('for-each-ref', '--format=%(refname:short)', 'refs/heads')
    .split('\n')
    .map(branch => branch.trim())
    .filter(Boolean)

const mergeBase = (base, branch) => git('merge-base', base, branch).trim()

const changedFiles = (base, branch) =>
  git('diff', '--name-only', `${mergeBase(base, branch)}..${branch}`)
    .split('\n')
    .map(file => file.trim())
    .filter(Boolean)

const mergeCommits = (base, branch) =>
  git('log', '--merges', '--format=%h %s', `${mergeBase(base, branch)}..${branch}`)
    .split('\n')
    .map(commit => commit.trim())
    .filter(Boolean)

export const audit = base =>
  branchRefs()
    .filter(branch => branch !== base && FEATURE_PATTERN.test(branch) && !isPlatformCapability(branch))
    .map(branch => ({
      branch,
      violations: findViolations(changedFiles(base, branch)),
      merges: mergeCommits(base, branch),
    }))

const parseArgs = argv => {
  const options = { base: 'main', warn: false, json: false }

  for (let index = 0; index < argv.length; index++) {
    const argument = argv[index]

    if (argument === '--base') {
      options.base = argv[++index]
    } else if (argument === '--warn') {
      options.warn = true
    } else if (argument === '--json') {
      options.json = true
    }
  }

  return options
}

const run = () => {
  const options = parseArgs(process.argv.slice(2))
  const results = audit(options.base).filter(
    result => result.violations.length > 0 || result.merges.length > 0,
  )

  if (options.json) {
    console.log(JSON.stringify({ base: options.base, results }, null, 2))
  } else {
    console.log(`Feature purity guard (base: ${options.base})`)

    if (results.length === 0) {
      console.log('OK: no feature branch touches a central file or merges the trunk.')
    } else {
      for (const { branch, violations, merges } of results) {
        if (merges.length > 0) {
          console.log(`${branch}: ${merges.length} merge commit(s) on the branch`)
          for (const merge of merges) {
            console.log(`  - ${merge}`)
          }
          console.log(`  rebase instead of merging: git switch ${branch} && git rebase ${options.base}`)
        }

        if (violations.length > 0) {
          console.log(`${branch}: ${violations.length} central file(s)`)
          for (const violation of violations) {
            console.log(`  - ${violation}`)
          }
        }
      }
    }
  }

  return results.length > 0 && !options.warn ? 1 : 0
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  process.exit(run())
}
