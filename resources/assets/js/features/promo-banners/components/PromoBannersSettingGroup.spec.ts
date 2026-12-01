import { screen, waitFor } from '@testing-library/vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { DialogBoxStub, MessageToasterStub } from '@/__tests__/stubs'
import { promoBannerService } from '@/features/promo-banners/services/promoBannerService'
import type { Banner } from '@/features/promo-banners/types'

import Component from './PromoBannersSettingGroup.vue'

vi.mock('qrcode', () => ({
  default: {
    toDataURL: vi.fn(async () => 'data:image/png;base64,qr'),
  },
}))

const makeBanner = (overrides: Partial<Banner> = {}): Banner => ({
  id: '01HZX',
  placement: 'about_modal',
  title: 'Get the app',
  body: 'Now on the Play Store.',
  link_url: 'https://play.google.com/store/apps/details?id=test',
  link_label: 'Play Store',
  image: null,
  image_url: null,
  qr_mode: 'none',
  qr_image: null,
  qr_image_url: null,
  audience: 'all',
  starts_at: null,
  ends_at: null,
  enabled: false,
  dismissible: true,
  content_version: 'abc',
  ...overrides,
})

const h = createHarness()

const renderLoaded = async (banners: Banner[] = []) => {
  h.mock(promoBannerService, 'getSettings').mockResolvedValue({ banners })
  h.mock(promoBannerService, 'getPublicBanners').mockResolvedValue({ banners: [] })
  h.render(Component)
  await screen.findByRole('button', { name: 'Save' })
}

describe('promoBannersSettingGroup.vue', () => {
  it('loads and renders the server list in order', async () => {
    await renderLoaded([makeBanner(), makeBanner({ id: '01HZY', title: 'Second banner', enabled: true })])

    const rows = screen.getAllByRole('listitem')

    expect(rows).toHaveLength(2)
    expect(rows[0].textContent).toContain('Get the app')
    expect(rows[1].textContent).toContain('Second banner')
  })

  it('shows the empty state with a new banner action', async () => {
    await renderLoaded([])

    screen.getByText('No banners yet.')
    screen.getByRole('button', { name: 'New banner' })
  })

  it('saves the whole array after editing and shows the saved toast', async () => {
    const toastMock = h.mock(MessageToasterStub.value, 'success')
    const saveMock = h
      .mock(promoBannerService, 'saveSettings')
      .mockResolvedValue({ banners: [makeBanner({ title: 'Updated banner' })], deactivatedIds: [] })

    await renderLoaded([makeBanner()])

    await h.user.click(screen.getByRole('button', { name: 'Edit: Get the app' }))
    await h.type(screen.getByRole('textbox', { name: 'Title' }), 'Updated banner')
    await h.user.click(screen.getAllByRole('button', { name: 'Save' })[0])

    await waitFor(() => expect(screen.queryByRole('button', { name: 'Cancel' })).toBeNull())
    screen.getByText('Updated banner')

    await h.user.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(saveMock).toHaveBeenCalledTimes(1))
    expect(saveMock).toHaveBeenCalledWith([expect.objectContaining({ title: 'Updated banner' })])
    await waitFor(() => expect(toastMock).toHaveBeenCalledWith('Banner saved.'))
  })

  it('warns when the server deactivated another banner in the same placement', async () => {
    const warningMock = h.mock(MessageToasterStub.value, 'warning')

    h.mock(promoBannerService, 'saveSettings').mockResolvedValue({
      banners: [makeBanner({ enabled: true })],
      deactivatedIds: ['01HZY'],
    })

    await renderLoaded([makeBanner({ enabled: true })])

    await h.user.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() =>
      expect(warningMock).toHaveBeenCalledWith('The previous banner in this placement was deactivated.'),
    )
  })

  it('refreshes the public banners after a successful save', async () => {
    const publicBanners = h.mock(promoBannerService, 'getPublicBanners')
    h.mock(promoBannerService, 'saveSettings').mockResolvedValue({ banners: [makeBanner()], deactivatedIds: [] })

    await renderLoaded([makeBanner()])

    await h.user.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(publicBanners).toHaveBeenCalled())
  })

  it('asks for confirmation before deleting and keeps the banner when cancelled', async () => {
    const confirmMock = h.mock(DialogBoxStub.value, 'confirm').mockResolvedValue(false)

    await renderLoaded([makeBanner()])

    await h.user.click(screen.getByRole('button', { name: 'Delete: Get the app' }))

    await waitFor(() => expect(confirmMock).toHaveBeenCalledWith('Delete this banner?'))
    screen.getByText('Get the app')

    confirmMock.mockResolvedValue(true)
    await h.user.click(screen.getByRole('button', { name: 'Delete: Get the app' }))

    await waitFor(() => expect(screen.queryByText('Get the app')).toBeNull())
    screen.getByText('No banners yet.')
  })
})
