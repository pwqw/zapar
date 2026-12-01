import { describe, expect, it } from 'vite-plus/test'
import { screen } from '@testing-library/vue'
import { createHarness } from '@/__tests__/TestHarness'
import Component from './NewReleaseToastContent.vue'

describe('newReleaseToastContent', () => {
  const h = createHarness()

  it('links to the release notes when a release URL is available', () => {
    h.render(Component, {
      props: {
        appName: 'Koel',
        version: 'v1.2.0',
        releaseUrl: 'https://github.com/koel/koel/releases/tag/v1.2.0',
      },
    })

    expect(screen.getByText("See what's new").getAttribute('href')).toBe(
      'https://github.com/koel/koel/releases/tag/v1.2.0',
    )
  })

  it('keeps the version text but drops the link when the release URL is absent', () => {
    h.render(Component, { props: { appName: 'Koel', version: 'v1.2.0', releaseUrl: undefined } })

    screen.getByText('Koel v1.2.0 is available.')
    expect(screen.queryByRole('link')).toBeNull()
    expect(screen.queryByText("See what's new")).toBeNull()
  })
})
