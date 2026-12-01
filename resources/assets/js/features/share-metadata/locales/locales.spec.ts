import { describe, expect, it } from 'vite-plus/test'
import en from './en.json'
import es from './es.json'

const requiredKeys = [
  'shareMetadata.share',
  'shareMetadata.copy_link',
  'shareMetadata.link_copied',
  'shareMetadata.legacy_link_warning',
  'shareMetadata.not_available',
]

const collectLeafKeys = (value: unknown, path: string[] = []): string[] => {
  if (typeof value === 'string') {
    return value.trim() ? [path.join('.')] : []
  }

  if (!value || typeof value !== 'object' || Array.isArray(value)) {
    return []
  }

  return Object.entries(value).flatMap(([key, child]) => collectLeafKeys(child, [...path, key]))
}

describe('share-metadata locales', () => {
  it('keeps the english and spanish catalogs in sync', () => {
    const englishKeys = collectLeafKeys(en).sort()
    const spanishKeys = collectLeafKeys(es).sort()

    expect(englishKeys).not.toHaveLength(0)
    expect(spanishKeys).toEqual(englishKeys)
  })

  it('defines the keys the module uses in both catalogs', () => {
    const englishKeys = collectLeafKeys(en)
    const spanishKeys = collectLeafKeys(es)

    requiredKeys.forEach(key => {
      expect(englishKeys, `en.${key}`).toContain(key)
      expect(spanishKeys, `es.${key}`).toContain(key)
    })
  })
})
