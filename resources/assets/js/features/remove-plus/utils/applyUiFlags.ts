import { commonStore } from '@/stores/commonStore'

export const applyUiFlags = (flags: Record<string, boolean>): void => {
  for (const [surface, visible] of Object.entries(flags)) {
    commonStore.state.ui[surface] = visible
  }
}
