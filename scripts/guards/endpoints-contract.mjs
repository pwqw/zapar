#!/usr/bin/env node
/**
 * Endpoint contract guard.
 *
 * Every endpoint the frontend calls must exist in some backend route file, and every
 * endpoint a feature declares critical must exist while that feature is present.
 *
 * Routes are read from `routes/api.base.php`, `routes/api.*.php` and every feature
 * module's `app/Features/<Module>/routes/*.php`, so a module never has to edit a
 * central route file to be covered.
 *
 * Critical endpoints come from `scripts/guards/baselines/critical-endpoints.json`
 * plus each module's `app/Features/<Module>/guard/endpoints.json`:
 *
 *   [{"method": "GET", "path": "my-songs", "owner": "my-songs"}]
 */
import { existsSync, readFileSync, readdirSync } from 'node:fs'
import { dirname, extname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const scriptDir = dirname(fileURLToPath(import.meta.url))
const root = join(scriptDir, '..', '..')
const backendDir = join(root, 'routes')
const featureModulesDir = join(root, 'app', 'Features')
const frontendDirs = [join(root, 'resources/assets/js/stores'), join(root, 'resources/assets/js/features')]
const criticalBaseline = join(scriptDir, 'baselines', 'critical-endpoints.json')

const ROUTE_METHODS = ['get', 'post', 'put', 'patch', 'delete']

const walkFiles = (dir, allowedExts) => {
  if (!existsSync(dir)) {
    return []
  }

  return readdirSync(dir, { withFileTypes: true }).flatMap(entry => {
    const fullPath = join(dir, entry.name)

    if (entry.isDirectory()) {
      return walkFiles(fullPath, allowedExts)
    }

    return allowedExts.has(extname(entry.name)) ? [fullPath] : []
  })
}

const featureRouteFiles = () =>
  existsSync(featureModulesDir)
    ? readdirSync(featureModulesDir, { withFileTypes: true })
        .filter(entry => entry.isDirectory())
        .flatMap(entry => walkFiles(join(featureModulesDir, entry.name, 'routes'), new Set(['.php'])))
    : []

const backendRouteFiles = () => [
  ...walkFiles(backendDir, new Set(['.php'])).filter(file => /\/api(\.[\w-]+)?\.php$/.test(file)),
  ...featureRouteFiles(),
]

const extractFrontendEndpoints = () => {
  const endpoints = new Map()

  for (const dir of frontendDirs) {
    for (const file of walkFiles(dir, new Set(['.ts', '.js']))) {
      const content = readFileSync(file, 'utf8')
      const endpointRegex = /http\.(get|post|put|patch|delete)\s*\(\s*(['"`])([^'"`]+)\2/g
      let match

      while ((match = endpointRegex.exec(content)) !== null) {
        const method = match[1].toUpperCase()
        const path = match[3]
        const key = `${method} ${path}`

        if (!endpoints.has(key)) {
          endpoints.set(key, { method, path, files: new Set() })
        }

        endpoints.get(key).files.add(file.replace(`${root}/`, ''))
      }
    }
  }

  return endpoints
}

const normalizeRoutePath = path => (path.startsWith('api/') ? path.slice(4) : path)

const extractBackendRoutes = () => {
  const routes = new Set()

  for (const file of backendRouteFiles()) {
    const content = readFileSync(file, 'utf8')

    for (const method of ROUTE_METHODS) {
      const regex = new RegExp(`Route::${method}\\s*\\(\\s*'([^']+)'`, 'g')
      let match

      while ((match = regex.exec(content)) !== null) {
        routes.add(`${method.toUpperCase()} ${normalizeRoutePath(match[1])}`)
      }
    }
  }

  return routes
}

const loadCriticalEndpoints = () => {
  const declared = []

  if (existsSync(criticalBaseline)) {
    declared.push(...(JSON.parse(readFileSync(criticalBaseline, 'utf8')).endpoints ?? []))
  }

  if (existsSync(featureModulesDir)) {
    for (const entry of readdirSync(featureModulesDir, { withFileTypes: true })) {
      const manifest = join(featureModulesDir, entry.name, 'guard', 'endpoints.json')

      if (entry.isDirectory() && existsSync(manifest)) {
        declared.push(...(JSON.parse(readFileSync(manifest, 'utf8')) ?? []))
      }
    }
  }

  return declared
}

const toRoutePattern = path => path.replace(/\$\{[^}]+\}/g, '{dynamic}')

const routeExists = (method, path, routes) => {
  const candidate = `${method} ${path}`

  if (routes.has(candidate)) {
    return true
  }

  const dynamicPattern = toRoutePattern(path)

  return dynamicPattern !== path && routes.has(`${method} ${dynamicPattern}`)
}

const frontendEndpoints = extractFrontendEndpoints()
const backendRoutes = extractBackendRoutes()
const criticalEndpoints = loadCriticalEndpoints()

const criticalFailures = criticalEndpoints.filter(endpoint => !routeExists(endpoint.method, endpoint.path, backendRoutes))

const coverageRows = criticalEndpoints.map(endpoint => ({
  ...endpoint,
  exists: routeExists(endpoint.method, endpoint.path, backendRoutes),
}))

const missingFrontend = []

for (const [key, endpoint] of frontendEndpoints.entries()) {
  if (endpoint.path.includes('${')) {
    continue
  }

  if (!routeExists(endpoint.method, endpoint.path, backendRoutes)) {
    missingFrontend.push({ key, files: [...endpoint.files].sort() })
  }
}

console.log('Endpoint contract report')
console.log('=======================')
for (const row of coverageRows) {
  console.log(`${row.exists ? 'OK  ' : 'MISS'} ${row.method} ${row.path}`)
}

if (missingFrontend.length > 0) {
  console.log('\nFrontend calls without backend route:')
  for (const item of missingFrontend) {
    console.log(`- ${item.key}`)
    for (const file of item.files) {
      console.log(`  - ${file}`)
    }
  }
}

if (criticalFailures.length > 0) {
  console.error('\nCritical endpoint contract failed.')
  process.exit(1)
}

console.log('\nCritical endpoint contract passed.')
