import { describe, expect, it } from 'vite-plus/test'
import en from './en.json'
import es from './es.json'

const requiredKeys = [
  'removePlus.title',
  'removePlus.intro',
  'removePlus.master',
  'removePlus.masterHelp',
  'removePlus.hidePlusPrompts',
  'removePlus.hidePlusPromptsHelp',
  'removePlus.hideAttribution',
  'removePlus.hideAttributionHelp',
  'removePlus.hideSponsorshipBar',
  'removePlus.hideSponsorshipBarHelp',
  'removePlus.saved',
  'removePlus.unavailable',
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

describe('remove-plus locales', () => {
  it('keeps the english and spanish catalogs in sync', () => {
    const englishKeys = collectLeafKeys(en).sort()
    const spanishKeys = collectLeafKeys(es).sort()

    expect(englishKeys).not.toHaveLength(0)
    expect(spanishKeys).toEqual(englishKeys)
  })

  it('defines every key the settings form uses in both catalogs', () => {
    const englishKeys = collectLeafKeys(en)
    const spanishKeys = collectLeafKeys(es)

    requiredKeys.forEach(key => {
      expect(englishKeys, `en.${key}`).toContain(key)
      expect(spanishKeys, `es.${key}`).toContain(key)
    })
  })
})
