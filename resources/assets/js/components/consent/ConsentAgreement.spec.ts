import { describe, expect, it } from 'vite-plus/test'
import { screen } from '@testing-library/vue'
import { createHarness } from '@/__tests__/TestHarness'
import Component from './ConsentAgreement.vue'

const makeConfiguration = (overrides: Partial<ConsentConfiguration> = {}): ConsentConfiguration => ({
  configured: true,
  version: '1',
  fingerprint: 'fingerprint',
  links: {
    terms: { url: 'https://example.com/terms', state: 'ok' },
    privacy: { url: 'https://example.com/privacy', state: 'ok' },
  },
  texts: { terms: 'Custom terms', privacy: null },
  ...overrides,
})

describe('consentAgreement.vue', () => {
  const h = createHarness()

  it('renders the single consent label and the accessible external links', () => {
    h.render(Component, {
      props: { configuration: makeConfiguration(), legend: 'Before you create your account' },
    })

    screen.getByRole('checkbox', { name: 'I accept the terms of service and the privacy policy' })
    expect(screen.getAllByRole('checkbox')).toHaveLength(1)

    const termsLink = screen.getByRole('link', { name: /Read terms/ })
    expect(termsLink.getAttribute('href')).toBe('https://example.com/terms')
    expect(termsLink.getAttribute('target')).toBe('_blank')
    expect(termsLink.getAttribute('rel')).toBe('noopener noreferrer')
    expect(termsLink.textContent).toContain('(opens in a new tab)')

    const privacyLink = screen.getByRole('link', { name: /Read privacy policy/ })
    expect(privacyLink.getAttribute('href')).toBe('https://example.com/privacy')
  })

  it('does not render the configured consent texts', () => {
    h.render(Component, {
      props: {
        configuration: makeConfiguration({ texts: { terms: 'Custom terms', privacy: 'Custom privacy' } }),
      },
    })

    expect(screen.queryByText('Custom terms')).toBeNull()
    expect(screen.queryByText('Custom privacy')).toBeNull()
    screen.getByRole('checkbox', { name: 'I accept the terms of service and the privacy policy' })
  })

  it('explains when the legal links are not configured', () => {
    h.render(Component, {
      props: {
        configuration: makeConfiguration({
          configured: false,
          links: {
            terms: { url: null, state: 'missing' },
            privacy: { url: null, state: 'missing' },
          },
        }),
      },
    })

    screen.getByRole('alert')
    screen.getByText('Registration is unavailable until the legal links are configured.')
    expect(screen.queryByRole('link')).toBeNull()
  })

  it('names the document whose stored link is no longer valid', () => {
    h.render(Component, {
      props: {
        configuration: makeConfiguration({
          configured: false,
          links: {
            terms: { url: 'javascript:alert(1)', state: 'invalid' },
            privacy: { url: 'https://example.com/privacy', state: 'ok' },
          },
        }),
      },
    })

    screen.getByText('The Terms of service link is not valid.')
  })

  it('shows the submission error over the link state', () => {
    h.render(Component, {
      props: {
        configuration: makeConfiguration(),
        error: 'Accept the terms and the privacy policy to create your account.',
      },
    })

    screen.getByText('Accept the terms and the privacy policy to create your account.')
  })
})
