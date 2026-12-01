import { describe, expect, it } from 'vite-plus/test'
import centralEn from '@/locales/en.json'
import centralEs from '@/locales/es.json'
import en from './en.json'
import es from './es.json'

const collectLeafKeys = (value: unknown, path: string[] = []): string[] => {
  if (typeof value === 'string') {
    return value.trim() ? [path.join('.')] : []
  }

  if (!value || typeof value !== 'object' || Array.isArray(value)) {
    return []
  }

  return Object.entries(value).flatMap(([key, child]) => collectLeafKeys(child, [...path, key]))
}

const hasLeaf = (catalog: unknown, key: string): boolean => {
  const value = key.split('.').reduce<unknown>((current, segment) => {
    if (!current || typeof current !== 'object') {
      return undefined
    }

    return (current as Record<string, unknown>)[segment]
  }, catalog)

  return typeof value === 'string' && value.trim().length > 0
}

const reusedCentralKeys = [
  'settings.welcomeMessage',
  'settings.welcomeMessageText',
  'settings.welcomeMessagePlaceholder',
  'settings.welcomeMessageHelpPrefix',
  'settings.welcomeMessageHelpSuffix',
  'settings.welcomeMessageVariables',
  'settings.welcomeMessageUpdated',
  'settings.addVariable',
  'settings.variableName',
  'settings.variableUrl',
  'settings.removeVariable',
  'settings.noVariablesAdded',
  'settings.templateVariablesReference',
  'settings.saving',
  'ui.buttons.retry',
  'ui.buttons.save',
]

describe('welcome-message locales', () => {
  it('keeps the english and spanish module catalogs in sync', () => {
    const englishKeys = collectLeafKeys(en).sort()
    const spanishKeys = collectLeafKeys(es).sort()

    expect(englishKeys).not.toHaveLength(0)
    expect(spanishKeys).toEqual(englishKeys)
  })

  it('defines every reused central key in both central catalogs', () => {
    reusedCentralKeys.forEach(key => {
      expect(hasLeaf(centralEn, key), `en.${key}`).toBe(true)
      expect(hasLeaf(centralEs, key), `es.${key}`).toBe(true)
    })
  })
})
