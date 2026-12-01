import { screen, within } from '@testing-library/vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { HTTPError } from 'ky'
import type { NormalizedOptions } from 'ky'
import { createHarness } from '@/__tests__/TestHarness'
import { embeddedPageService } from '@/features/embedded-pages/services/embeddedPagesService'
import type { EmbeddedPage } from '@/features/embedded-pages/services/embeddedPagesService'

import Component from './DocumentScreen.vue'

const routerMock = vi.hoisted(() => ({
  go: vi.fn(),
  getRouteParam: vi.fn(),
  getCurrentRoute: vi.fn(),
  onScreenActivated: vi.fn(),
}))

vi.mock('@/composables/useRouter', () => ({
  useRouter: () => routerMock,
}))

const makePage = (overrides: Partial<EmbeddedPage> = {}): EmbeddedPage => ({
  title: 'Guide',
  slug: 'guide',
  embed_url: 'https://docs.google.com/document/d/guide/pub?embedded=true',
  back_url: null,
  ...overrides,
})

const normalizedOptions: NormalizedOptions = {
  method: 'GET',
  headers: new Headers(),
  retry: {
    limit: 0,
    methods: [],
    statusCodes: [],
    afterStatusCodes: [],
    maxRetryAfter: 0,
    backoffLimit: 0,
    delay: () => 0,
    jitter: false,
    retryOnTimeout: false,
  },
  prefix: '',
  context: {},
}

const createHttpError = (status: number) => {
  const response = new Response('{}', { status })

  return new HTTPError(response, new Request('http://test/api/embedded-pages/guide'), normalizedOptions)
}

describe('documentScreen.vue', () => {
  const h = createHarness({
    beforeEach: () => {
      routerMock.go.mockReset()
      routerMock.onScreenActivated.mockReset()
      routerMock.getRouteParam.mockImplementation((name: string) => (name === 'slug' ? 'guide' : undefined))
    },
    afterEach: () => {
      vi.useRealTimers()
      h.setReadOnlyProperty(window.history, 'length', 1)
    },
  })

  it('renders the published page in a sandboxed iframe', async () => {
    const storedPage = makePage()
    h.mock(embeddedPageService, 'getPage').mockResolvedValue(storedPage)

    h.render(Component)

    const heading = await screen.findByRole('heading', { level: 1, name: 'Guide' })

    expect(heading.textContent).toBe('Guide')
    expect(embeddedPageService.getPage).toHaveBeenCalledWith('guide')

    const frame = screen.getByTitle<HTMLIFrameElement>('Guide')

    expect(frame.getAttribute('src')).toBe(storedPage.embed_url)
    expect(frame.getAttribute('sandbox')).toBe(
      'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-forms',
    )
    expect(frame.getAttribute('referrerpolicy')).toBe('no-referrer-when-downgrade')
    expect(frame.getAttribute('loading')).toBe('lazy')

    const newTabLink = screen.getByRole('link', { name: 'Open in new tab' })

    expect(newTabLink.getAttribute('href')).toBe(storedPage.embed_url)
    expect(newTabLink.getAttribute('rel')).toBe('noopener noreferrer')
  })

  it('shows the not found state for an unknown slug', async () => {
    h.mock(embeddedPageService, 'getPage').mockRejectedValue(createHttpError(404))

    h.render(Component)

    const alert = await screen.findByRole('alert')

    expect(within(alert).getByText('Page not found')).toBeTruthy()
    expect(within(alert).getByText('This page is not available.')).toBeTruthy()
    expect(within(alert).queryByRole('link', { name: 'Open in new tab' })).toBeNull()
    expect(screen.queryByTitle('Guide')).toBeNull()
  })

  it('opens the default back url in a new tab when the page has no embed url', async () => {
    h.mock(embeddedPageService, 'getPage').mockResolvedValue(
      makePage({ embed_url: null, back_url: 'https://example.com/back' }),
    )

    h.render(Component)

    const alert = await screen.findByRole('alert')

    expect(within(alert).getByText('The embed URL is not available.')).toBeTruthy()

    const newTabLink = within(alert).getByRole('link', { name: 'Open in new tab: https://example.com/back' })

    expect(newTabLink).toHaveProperty('href', 'https://example.com/back')
    expect(newTabLink.getAttribute('target')).toBe('_blank')
    expect(newTabLink.getAttribute('rel')).toBe('noopener noreferrer')
  })

  it('shows no external link when the page has neither an embed url nor a back url', async () => {
    h.mock(embeddedPageService, 'getPage').mockResolvedValue(makePage({ embed_url: null }))

    h.render(Component)

    const alert = await screen.findByRole('alert')

    expect(within(alert).getByText('The embed URL is not available.')).toBeTruthy()
    expect(within(alert).queryByRole('link')).toBeNull()
  })

  it('offers a retry when the page cannot be fetched', async () => {
    const getPageMock = h
      .mock(embeddedPageService, 'getPage')
      .mockRejectedValueOnce(createHttpError(500))
      .mockResolvedValueOnce(makePage())

    h.render(Component)

    const alert = await screen.findByRole('alert')

    expect(within(alert).getByText('Could not load the document.')).toBeTruthy()

    await h.user.click(within(alert).getByRole('button', { name: 'Try again' }))

    await screen.findByRole('heading', { level: 1, name: 'Guide' })
    expect(getPageMock).toHaveBeenCalledTimes(2)
  })

  it('shows the error state with a new tab fallback when the iframe never loads and reloads it on retry', async () => {
    vi.useFakeTimers()

    const getPageMock = h.mock(embeddedPageService, 'getPage').mockResolvedValue(makePage())

    h.render(Component)
    await h.tick(3)

    expect(screen.getByTitle('Guide')).toBeTruthy()

    vi.advanceTimersByTime(8_000)
    await h.tick()

    const alert = screen.getByRole('alert')

    expect(within(alert).getByText('Could not load the document.')).toBeTruthy()
    expect(within(alert).getByRole('button', { name: 'Try again' })).toBeTruthy()

    const newTabLink = within(alert).getByRole('link', { name: 'Open in new tab' })

    expect(newTabLink.getAttribute('href')).toBe(makePage().embed_url)
    expect(newTabLink.getAttribute('rel')).toBe('noopener noreferrer')
    expect(screen.queryByTitle('Guide')).toBeNull()

    await h.user.click(within(alert).getByRole('button', { name: 'Try again' }))
    await h.tick(3)

    expect(getPageMock).toHaveBeenCalledTimes(2)
    expect(screen.getByTitle('Guide').getAttribute('src')).toBe(makePage().embed_url)
  })

  it('goes back through the history when it has a previous entry', async () => {
    h.setReadOnlyProperty(window.history, 'length', 2)
    h.mock(embeddedPageService, 'getPage').mockResolvedValue(makePage())

    h.render(Component)

    await screen.findByRole('heading', { level: 1, name: 'Guide' })
    await h.user.click(screen.getByRole('button', { name: 'Back' }))

    expect(routerMock.go).toHaveBeenCalledWith(-1)
  })

  it('navigates to the default back url when there is no history', async () => {
    h.setReadOnlyProperty(window.history, 'length', 1)
    h.mock(embeddedPageService, 'getPage').mockResolvedValue(
      makePage({ embed_url: null, back_url: `${location.origin}/#/embedded-back` }),
    )

    h.render(Component)

    const alert = await screen.findByRole('alert')

    await h.user.click(within(alert).getByRole('button', { name: 'Back' }))

    expect(location.hash).toBe('#/embedded-back')
    expect(routerMock.go).not.toHaveBeenCalled()
  })

  it('falls back to home when there is neither history nor a default back url', async () => {
    h.setReadOnlyProperty(window.history, 'length', 1)
    h.mock(embeddedPageService, 'getPage').mockResolvedValue(makePage({ embed_url: null }))

    h.render(Component)

    const alert = await screen.findByRole('alert')

    await h.user.click(within(alert).getByRole('button', { name: 'Back' }))

    expect(routerMock.go).toHaveBeenCalledWith('/home')
  })
})
