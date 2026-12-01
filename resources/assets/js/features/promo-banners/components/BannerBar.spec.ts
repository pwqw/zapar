import { screen } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'

import Component from './BannerBar.vue'

const h = createHarness()

describe('bannerBar.vue', () => {
  it('keeps the banner in flow at 375px so the player stays visible', () => {
    h.render(Component, { props: { banner: { title: 'Now on the Play Store', body: 'Get the app.' } } })

    const region = screen.getByRole('region', { name: 'Now on the Play Store' })
    const rootClasses = region.className.split(/\s+/)
    const bodyClasses = screen.getByText('Get the app.').className.split(/\s+/)

    expect(rootClasses).not.toContain('absolute')
    expect(rootClasses).not.toContain('fixed')
    expect(rootClasses).toContain('flex-wrap')
    expect(rootClasses).toContain('space-x-3')
    expect(rootClasses.some(className => className.startsWith('-'))).toBe(false)
    expect(rootClasses.some(className => /^(?:min-|max-)?h-/.test(className))).toBe(false)
    expect(bodyClasses).toContain('break-words')
    expect(bodyClasses).toContain('line-clamp-3')
  })

  it('shows the message and keeps the title as the region name only', () => {
    h.render(Component, { props: { banner: { title: 'Now on the Play Store', body: 'Get the app.' } } })

    screen.getByRole('region', { name: 'Now on the Play Store' })
    screen.getByText('Get the app.')
    expect(screen.queryByText('Now on the Play Store')).toBeNull()
  })

  it('labels the link with the default open-link label and the external rel when none is set', () => {
    h.render(Component, {
      props: {
        banner: { title: 'Now on the Play Store', body: 'Get the app.', link_url: 'https://play.google.com/store' },
      },
    })

    const link = screen.getByRole('link', { name: 'Open link' })

    expect(link.getAttribute('href')).toBe('https://play.google.com/store')
    expect(link.getAttribute('rel')).toBe('noopener noreferrer')
    expect(link.getAttribute('target')).toBe('_blank')
  })

  it('does not render a dismiss control when the banner is not dismissible', () => {
    h.render(Component, {
      props: { banner: { title: 'Now on the Play Store', body: 'Get the app.', dismissible: false } },
    })

    expect(screen.queryByRole('button', { name: 'Dismiss notice' })).toBeNull()
  })

  it('emits dismiss when the close control is used', async () => {
    const { emitted } = h.render(Component, {
      props: { banner: { title: 'Now on the Play Store', body: 'Get the app.', dismissible: true } },
    })

    await h.user.click(screen.getByRole('button', { name: 'Dismiss notice' }))

    expect(emitted('dismiss')).toHaveLength(1)
  })
})
