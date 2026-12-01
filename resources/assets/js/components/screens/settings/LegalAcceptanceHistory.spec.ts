import { describe, expect, it } from 'vite-plus/test'
import { screen, waitFor, within } from '@testing-library/vue'
import { createHarness } from '@/__tests__/TestHarness'
import { consentService } from '@/services/consentService'
import Component from './LegalAcceptanceHistory.vue'

const makePage = (overrides: Partial<LegalAcceptancePage> = {}): LegalAcceptancePage => ({
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 2,
  next_page_url: null,
  prev_page_url: null,
  links: [],
  data: [
    {
      id: 1,
      account: { id: 'user-1', name: 'Jane Doe', email: 'jane@koel.test' },
      document: 'terms',
      version: '1',
      source: 'invitation',
      accepted_at: '2026-01-01T10:00:00+00:00',
    },
    {
      id: 2,
      account: { id: 'user-2', name: 'John Doe', email: 'john@koel.test' },
      document: 'privacy',
      version: '1',
      source: 'update',
      accepted_at: '2026-01-02T10:00:00+00:00',
    },
  ],
  ...overrides,
})

describe('legalAcceptanceHistory.vue', () => {
  const h = createHarness()

  it('lists the acceptances with translated documents and sources', async () => {
    h.mock(consentService, 'getAcceptances').mockResolvedValue(makePage())

    h.render(Component)

    const table = await screen.findByRole('table')
    within(table).getByText('jane@koel.test')
    within(table).getByText('Terms of service')
    within(table).getByText('Invitation')
    within(table).getByText('Privacy policy')
    within(table).getByText('Re-acceptance')
  })

  it('renders the acceptance date in the interface locale', async () => {
    h.mock(consentService, 'getAcceptances').mockResolvedValue(makePage())

    h.render(Component)

    const table = await screen.findByRole('table')
    const [, termsRow] = within(table).getAllByRole('row')
    const localizedDate = new Date('2026-01-01T10:00:00+00:00').toLocaleString(window.KOEL.locale)

    within(termsRow).getByText(localizedDate)
    expect(within(termsRow).queryByText('2026-01-01T10:00:00+00:00')).toBeNull()
    expect(within(termsRow).getByText(localizedDate).textContent).toContain('2026')
  })

  it('shows the empty state when there are no acceptances', async () => {
    h.mock(consentService, 'getAcceptances').mockResolvedValue(makePage({ data: [], total: 0 }))

    h.render(Component)

    await screen.findByText('No acceptances yet.')
  })

  it('filters by account', async () => {
    const getMock = h.mock(consentService, 'getAcceptances').mockResolvedValue(makePage())

    h.render(Component)
    await screen.findByRole('table')

    await h.type(screen.getByRole('searchbox', { name: 'Search by account' }), 'jane@koel.test')
    await h.user.click(screen.getByRole('button', { name: 'Search' }))

    await waitFor(() =>
      expect(getMock).toHaveBeenLastCalledWith(expect.objectContaining({ email: 'jane@koel.test', page: 1 })),
    )
  })

  it('paginates through the flat Laravel paginator', async () => {
    const getMock = h
      .mock(consentService, 'getAcceptances')
      .mockImplementation(async (query: LegalAcceptanceQuery) =>
        makePage({ current_page: query.page ?? 1, last_page: 3 }),
      )

    h.render(Component)
    await screen.findByRole('table')

    await h.user.click(screen.getByRole('button', { name: 'Next' }))

    await waitFor(() => expect(getMock).toHaveBeenLastCalledWith(expect.objectContaining({ page: 2 })))
    await screen.findByText('Page 2 of 3')
  })

  it('shows an error with a retry action', async () => {
    h.mock(consentService, 'getAcceptances').mockRejectedValue(new Error('offline'))

    h.render(Component)

    await screen.findByText('Could not load the acceptance history.')
    screen.getByRole('button', { name: 'Retry' })
  })
})
