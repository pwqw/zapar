const isPlainObject = (value: unknown): value is Record<string, unknown> =>
  typeof value === 'object' && value !== null && !Array.isArray(value)

/**
 * Merge `source` into `target` recursively, so sibling groups under the same key survive.
 * Arrays and scalars from `source` replace their counterpart in `target`.
 */
export const deepMerge = <T extends Record<string, unknown>>(target: T, source: Record<string, unknown>): T => {
  const merged: Record<string, unknown> = { ...target }

  for (const [key, value] of Object.entries(source)) {
    const current = merged[key]

    merged[key] = isPlainObject(current) && isPlainObject(value) ? deepMerge(current, value) : value
  }

  return merged as T
}
