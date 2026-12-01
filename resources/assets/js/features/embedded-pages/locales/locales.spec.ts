import { describe, expect, it } from 'vite-plus/test'
import en from './en.json'
import es from './es.json'

const flattenLeaves = (value: unknown, path: string[] = []): Record<string, string> => {
  if (typeof value === 'string') {
    return { [path.join('.')]: value }
  }

  if (!value || typeof value !== 'object' || Array.isArray(value)) {
    return {}
  }

  return Object.entries(value).reduce<Record<string, string>>(
    (leaves, [key, child]) => ({ ...leaves, ...flattenLeaves(child, [...path, key]) }),
    {},
  )
}

describe('embedded-pages locales', () => {
  const english = flattenLeaves(en)
  const spanish = flattenLeaves(es)

  it('keeps the english and spanish module catalogs in sync', () => {
    expect(Object.keys(english).sort()).not.toHaveLength(0)
    expect(Object.keys(spanish).sort()).toEqual(Object.keys(english).sort())
  })

  it('does not define empty strings in either catalog', () => {
    Object.entries(english).forEach(([key, message]) => {
      expect(message.trim(), `en.${key}`).not.toBe('')
    })

    Object.entries(spanish).forEach(([key, message]) => {
      expect(message.trim(), `es.${key}`).not.toBe('')
    })
  })
})
