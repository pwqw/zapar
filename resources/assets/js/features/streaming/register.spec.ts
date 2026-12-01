import { describe, expect, it } from 'vite-plus/test'
import { Filter } from '@/config/hooks'
import { routes as builtInRoutes } from '@/config/routes'
import { i18n } from '@/i18n'
import { applyFilters } from '@/hooks'
import type { Route } from '@/router'
import StreamingBar from './components/StreamingBar.vue'
import { register } from './register'

describe('streaming register', () => {
  it('maps the radio station route to the streaming screen and adds the bar to app.top', () => {
    register()

    const routes = applyFilters<Route[]>(Filter.ROUTES, [...builtInRoutes])
    const radioRoute = routes.find(route => route.name === 'radio-stations.index')!

    expect(radioRoute.name).toBe('radio-stations.index')
    expect(radioRoute.screen).toBe('Streaming.Index')
    expect(radioRoute.title).toBe(i18n.global.t('screens.streamingIndex'))

    const screens = applyFilters<Partial<Record<string, unknown>>>(Filter.SCREENS, {})
    expect(screens['Streaming.Index']).toBeDefined()

    const slotComponents = applyFilters<unknown[]>(Filter.SLOT, [], 'app.top')
    expect(slotComponents).toContain(StreamingBar)
  })
})
