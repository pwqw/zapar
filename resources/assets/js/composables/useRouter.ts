import { getCurrentScope, onScopeDispose } from 'vue'
import type { RouteName } from '@/config/routes'
import { RouterKey } from '@/config/symbols'
import type { RouteChangedHandler } from '@/router'
import Router from '@/router'
import { requireInjection } from '@/utils/helpers'

let router: Router

export const useRouter = () => {
  router = router || requireInjection(RouterKey)

  const getRouteParam = <T = string>(name: string) => router.$currentRoute.value?.params?.[name] as T
  const getCurrentRoute = () => router.$currentRoute.value
  const getCurrentScreen = () => router.$currentRoute.value?.screen
  const isCurrentScreen = (...screens: ScreenName[]) => screens.includes(router.$currentRoute.value?.screen)
  const isCurrentRoute = (...names: RouteName[]) => names.some(name => name === router.$currentRoute.value?.name)

  const onRouteChanged = (handler: RouteChangedHandler) => {
    const stopListening = router.onRouteChanged(handler)

    getCurrentScope() && onScopeDispose(stopListening)

    return stopListening
  }

  const onScreenActivated = (screen: ScreenName, cb: Closure) => {
    isCurrentScreen(screen) && cb()
    onRouteChanged(route => route.screen === screen && cb())
  }

  return {
    getRouteParam,
    getCurrentRoute,
    getCurrentScreen,
    isCurrentScreen,
    isCurrentRoute,
    onScreenActivated,
    go: Router.go,
    onRouteChanged,
    resolveRoute: router.resolve.bind(router),
    triggerNotFound: router.triggerNotFound.bind(router),
    url: Router.url,
  }
}
