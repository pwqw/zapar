import { describe, expect, it } from 'vite-plus/test'
import en from './en.json'
import es from './es.json'

const collectLeafPaths = (value: unknown, path: string[] = []): string[] => {
  if (typeof value === 'string') {
    return [path.join('.')]
  }

  if (!value || typeof value !== 'object' || Array.isArray(value)) {
    return []
  }

  return Object.entries(value).flatMap(([key, child]) => collectLeafPaths(child, [...path, key]))
}

describe('login-cover locales', () => {
  it('keeps the english and spanish catalogs in sync', () => {
    const englishKeys = collectLeafPaths(en).sort()
    const spanishKeys = collectLeafPaths(es).sort()

    expect(englishKeys).not.toHaveLength(0)
    expect(spanishKeys).toEqual(englishKeys)
  })
})
