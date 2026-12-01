import { createI18n } from 'vue-i18n'
import en from '@/locales/en.json'
import es from '@/locales/es.json'
import { deepMerge } from '@/utils/deepMerge'

type Catalog = Record<string, unknown>

const LOCALE_IN_PATH = /\/locales\/([^/]+)\.json$/

const featureCatalogs = import.meta.glob<Catalog>('@/features/*/locales/*.json', {
  eager: true,
  import: 'default',
})

const collectFeatureCatalogsByLocale = (): Record<string, Catalog> => {
  const catalogsByLocale: Record<string, Catalog> = {}

  for (const [path, catalog] of Object.entries(featureCatalogs)) {
    const locale = path.match(LOCALE_IN_PATH)?.[1]

    if (locale) {
      catalogsByLocale[locale] = deepMerge(catalogsByLocale[locale] ?? {}, catalog)
    }
  }

  return catalogsByLocale
}

const featureCatalogsByLocale = collectFeatureCatalogsByLocale()

export const i18n = createI18n({
  legacy: false,
  locale: window.KOEL.locale,
  fallbackLocale: 'en',
  globalInjection: true,
  messages: {
    en: deepMerge(en, featureCatalogsByLocale.en ?? {}),
    es: deepMerge(es, featureCatalogsByLocale.es ?? {}),
  },
})
