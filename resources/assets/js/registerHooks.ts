import type { FeatureModule } from '@/features/contract'

const featureModules = import.meta.glob<FeatureModule>('@/features/*/register.ts', { eager: true })

export const registerHooks = () => {
  Object.keys(featureModules)
    .sort()
    .forEach(path => featureModules[path].register())
}
