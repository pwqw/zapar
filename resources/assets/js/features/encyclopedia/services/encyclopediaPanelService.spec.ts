import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { http } from '@/services/http'
import { encyclopediaPanelService } from './encyclopediaPanelService'
import type { EncyclopediaPanelPayload } from '../types'

describe('encyclopediaPanelService', () => {
  const h = createHarness()

  const payload: EncyclopediaPanelPayload = {
    own_description: null,
    eligible: true,
    provider_configured: true,
    can_manage: true,
    entry: null,
    status: 'ok',
  }

  it.each(['artist', 'album'] as const)('fetches, loads and clears the %s information', async kind => {
    const entity = kind === 'artist' ? h.factory('artist').make() : h.factory('album').make()
    const endpoint = `encyclopedia/${entity.type}/${entity.id}`

    const getMock = h.mock(http, 'get').mockResolvedValue(payload)
    const postMock = h.mock(http, 'post').mockResolvedValue(payload)
    const deleteMock = h.mock(http, 'delete').mockResolvedValue(undefined)

    await expect(encyclopediaPanelService.fetchFor(entity)).resolves.toEqual(payload)
    expect(getMock).toHaveBeenCalledWith(endpoint)

    await expect(encyclopediaPanelService.load(entity)).resolves.toEqual(payload)
    expect(postMock).toHaveBeenCalledWith(`${endpoint}/load`)

    await encyclopediaPanelService.clear(entity)
    expect(deleteMock).toHaveBeenCalledWith(endpoint)
  })
})
