import { http } from '@/services/http'
import type { BrandingIdentity, BrandingIdentityPayload } from '@/features/branding/types'

export const getBrandingIdentity = async (): Promise<BrandingIdentity> =>
  await http.get<BrandingIdentity>('settings/branding-identity')

export const saveBrandingIdentity = async (payload: BrandingIdentityPayload): Promise<BrandingIdentity> =>
  await http.put<BrandingIdentity>('settings/branding-identity', payload)
