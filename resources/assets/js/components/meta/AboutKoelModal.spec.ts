import { afterEach, beforeEach, describe, expect, it } from 'vite-plus/test'
import { screen, waitFor } from '@testing-library/vue'
import { defineComponent } from 'vue'
import { createHarness } from '@/__tests__/TestHarness'
import { addToHookSlot, type HookHandle, removeFilter } from '@/hooks'
import { commonStore } from '@/stores/commonStore'
import { http } from '@/services/http'
import { UiSurface } from '@/config/uiSurfaces'
import Component from './AboutKoelModal.vue'

describe('aboutKoelModal.vue', () => {
  const h = createHarness()

  let handle: HookHandle | null = null

  beforeEach(() => {
    commonStore.state.ui = {}
  })

  afterEach(() => {
    commonStore.state.ui = {}

    if (handle) {
      removeFilter(handle)
      handle = null
    }
  })

  const renderComponent = () => {
    return h.render(Component, {
      global: {
        stubs: {
          SponsorList: h.stub('sponsor-list'),
        },
      },
    })
  }

  it('credits the author', () => {
    renderComponent()

    screen.getByTestId('about-author')
  })

  it('shows the custom logo and leaves out the author credit with custom branding', async () => {
    await h.withCustomBranding(
      {
        name: 'Little Bird',
        logo: 'http://localhost/storage/logo.svg',
        cover: 'http://localhost/storage/cover.jpg',
      },
      () => {
        renderComponent()

        expect(screen.getByRole('img').getAttribute('src')).toBe('http://localhost/storage/logo.svg')
        expect(screen.queryByTestId('about-author')).toBeNull()
      },
    )
  })

  it('states that Plus is enabled by configuration without exposing edition identity', () => {
    commonStore.state.current_version = 'v9.9.9'
    commonStore.state.koel_plus = {
      active: true,
      forced: true,
      short_key: null,
      customer_name: null,
      customer_email: null,
    }
    h.actingAsAdmin()

    try {
      const { container } = renderComponent()
      const versionText = container.querySelector('.current-version')?.textContent || ''

      screen.getByTestId('forced-plus-note')
      expect(versionText).toContain('Koel v9.9.9')
      expect(versionText).not.toMatch(/Plus\s+Edition/)
      expect(versionText).not.toMatch(/Community\s+Edition/)
      expect(container.querySelector('.current-version .badge')).toBeNull()
      expect(container.textContent).not.toContain('Licensed to')
      expect(screen.queryByText('Upgrade to Plus')).toBeNull()
    } finally {
      commonStore.state.koel_plus = {
        active: false,
        forced: false,
        short_key: null,
        customer_name: null,
        customer_email: null,
      }
    }
  })

  it('shows new version', () => {
    commonStore.state.current_version = 'v1.0.0'
    commonStore.state.latest_version = 'v1.0.1'
    h.actingAsAdmin()
    renderComponent().getByTestId('new-version-about')
  })

  it('shows demo notation', async () =>
    h.withDemoMode(async () => {
      const getMock = h.mock(http, 'get').mockResolvedValue([])

      renderComponent()

      await waitFor(() => {
        screen.getByTestId('demo-credits')
        expect(getMock).toHaveBeenCalledWith('demo/credits')
      })
    }))

  it('renders the version footer slot with the current version', () => {
    commonStore.state.current_version = 'v2.3.4'

    handle = addToHookSlot(
      'about.version.footer',
      defineComponent({
        props: { version: { type: String, required: true } },
        template: '<p data-testid="about-version-footer">{{ version }}</p>',
      }),
    )

    renderComponent()

    expect(screen.getByTestId('about-version-footer').textContent).toBe('v2.3.4')
  })

  it('adds no version footer node without a registration', () => {
    commonStore.state.current_version = ''
    commonStore.state.latest_version = ''

    const { container } = renderComponent()
    const versionBlock = container.querySelector<HTMLElement>('.current-version')

    expect(versionBlock?.nextElementSibling).toBe(screen.getByTestId('about-author'))
  })

  it('shows the edition, author, sponsors and upgrade surfaces by default', () => {
    commonStore.state.current_version = 'v9.9.9'
    h.actingAsAdmin()

    const { container } = renderComponent()
    const versionText = container.querySelector('.current-version')?.textContent || ''

    expect(versionText).toContain('Community')
    expect(versionText).toContain('Edition')
    screen.getByTestId('about-author')
    screen.getByText(/Loving Koel\?/)
    screen.getByText('Upgrade to Plus')
  })

  it('hides every commercial surface, including license and demo credits, when all four flags are off', async () => {
    commonStore.state.current_version = 'v9.9.9'
    commonStore.state.ui = {
      [UiSurface.PLUS_EDITION]: false,
      [UiSurface.PLUS_ATTRIBUTION]: false,
      [UiSurface.PLUS_SUPPORT]: false,
      [UiSurface.PLUS_UPGRADE]: false,
    }
    h.actingAsAdmin()

    await h.withDemoMode(async () => {
      await h.withPlusEdition(() => {
        const { container } = renderComponent()
        const versionText = container.querySelector('.current-version')?.textContent || ''

        expect(versionText).toContain('Koel v9.9.9')
        expect(versionText).not.toContain('Community')
        expect(versionText).not.toContain('Edition')
        expect(container.textContent).not.toContain('Plus')
        expect(container.textContent).not.toContain('Licensed to')
        expect(container.textContent).not.toContain('****-XXXX')
        expect(container.textContent).not.toContain('Made with')
        expect(container.textContent).not.toContain('Music by')
        expect(container.textContent).not.toContain('Loving Koel?')
        expect(screen.queryByTestId('about-author')).toBeNull()
        expect(screen.queryByTestId('demo-credits')).toBeNull()
        expect(screen.queryByText('Upgrade to Plus')).toBeNull()
        screen.getByTestId('close-modal-btn')
      })
    })
  })

  it('hides the license details when the edition surface is off', async () => {
    commonStore.state.current_version = 'v9.9.9'
    commonStore.state.ui = {
      [UiSurface.PLUS_EDITION]: false,
    }

    await h.withPlusEdition(() => {
      const { container } = renderComponent()

      expect(container.textContent).not.toContain('Licensed to')
      expect(container.textContent).not.toContain('****-XXXX')
      expect(container.textContent).toContain('Koel v9.9.9')
      screen.getByTestId('close-modal-btn')
    })
  })

  it('keeps the upgrade surface independent of the edition surface', () => {
    commonStore.state.current_version = 'v9.9.9'
    commonStore.state.ui = {
      [UiSurface.PLUS_EDITION]: false,
    }
    h.actingAsAdmin()

    const { container } = renderComponent()
    const versionText = container.querySelector('.current-version')?.textContent || ''

    expect(versionText).not.toContain('Community')
    expect(versionText).not.toContain('Edition')
    screen.getByText('Upgrade to Plus')
  })
})
