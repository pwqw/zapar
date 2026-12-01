import { commonStore } from '@/stores/commonStore'
import type { UiSurfaceName } from '@/config/uiSurfaces'

export const useUiSurfaces = (): { isVisible: (surface: UiSurfaceName) => boolean } => {
  return {
    isVisible: (surface: UiSurfaceName) => commonStore.state.ui[surface] ?? true,
  }
}
