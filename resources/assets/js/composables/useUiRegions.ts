import { reactive } from 'vue'

export const UiRegion = {
  FOOTER_BAR: 'footer_bar',
} as const

export type UiRegionName = (typeof UiRegion)[keyof typeof UiRegion]

const claimCounts = reactive<Partial<Record<UiRegionName, number>>>({})

const claimCount = (region: UiRegionName) => claimCounts[region] ?? 0

const releaseRegion = (region: UiRegionName) => {
  if (!claimCount(region)) {
    return
  }

  claimCounts[region] = claimCount(region) - 1
}

export const useUiRegions = (): {
  isClaimed: (region: UiRegionName) => boolean
  claim: (region: UiRegionName) => () => void
  release: (region: UiRegionName) => void
} => {
  return {
    isClaimed: (region: UiRegionName) => claimCount(region) > 0,
    claim: (region: UiRegionName) => {
      claimCounts[region] = claimCount(region) + 1

      let released = false

      return () => {
        if (released) {
          return
        }

        released = true
        releaseRegion(region)
      }
    },
    release: releaseRegion,
  }
}
