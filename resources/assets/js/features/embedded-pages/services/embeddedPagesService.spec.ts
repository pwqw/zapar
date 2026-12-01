import { describe, expect, it, vi } from 'vite-plus/test'
import type { EmbeddedPage } from '@/features/embedded-pages/services/embeddedPagesService'

vi.mock('@/services/http', () => ({
  http: {
    get: vi.fn(),
    put: vi.fn(),
  },
}))

import { http } from '@/services/http'
import { embeddedPageService } from '@/features/embedded-pages/services/embeddedPagesService'

const page: EmbeddedPage = {
  title: 'Guide',
  slug: 'guide',
  embed_url: 'https://docs.google.com/document/d/guide/pub?embedded=true',
  back_url: null,
}

describe('embeddedPagesService', () => {
  it('returns the flat list served by the settings endpoint', async () => {
    vi.mocked(http.get).mockResolvedValue([page])

    await expect(embeddedPageService.getPages()).resolves.toEqual([page])
    expect(http.get).toHaveBeenCalledWith('settings/embedded-pages')
  })

  it('saves the whole list to the settings endpoint', async () => {
    vi.mocked(http.put).mockResolvedValue(undefined)

    await embeddedPageService.updatePages([page])

    expect(http.put).toHaveBeenCalledWith('settings/embedded-pages', { pages: [page] })
  })
})
