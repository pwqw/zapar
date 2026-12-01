import { http } from '@/services/http'

export interface EmbeddedPage {
  title: string
  slug: string
  embed_url: string | null
  back_url: string | null
}

export const embeddedPageService = {
  getPage: async (slug: string) => await http.get<EmbeddedPage>(`embedded-pages/${encodeURIComponent(slug)}`),

  getPages: async () => await http.get<EmbeddedPage[]>('settings/embedded-pages'),

  updatePages: async (pages: EmbeddedPage[]) => await http.put('settings/embedded-pages', { pages }),
}
