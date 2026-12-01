import { describe, expect, it, vi } from 'vite-plus/test'
import { ref } from 'vue'
import { waitFor } from '@testing-library/vue'
import { createHarness } from '@/__tests__/TestHarness'
import { consentService } from '@/services/consentService'
import { commonStore } from '@/stores/commonStore'
import Component from './AppInitializer.vue'

const consentStatus: ConsentStatus = {
  pending: false,
  required: ['terms', 'privacy'],
  version: '1',
  fingerprint: 'fingerprint',
}

vi.mock('@/services/socketService', () => ({
  socketService: {
    init: vi.fn().mockResolvedValue(false),
  },
}))

vi.mock('@/services/socketListener', () => ({
  socketListener: {
    listen: vi.fn(),
  },
}))

vi.mock('@/services/broadcastSubscriber', () => ({
  broadcastSubscriber: {
    init: vi.fn(),
  },
}))

vi.mock('@/composables/useErrorHandler', () => ({
  useErrorHandler: () => ({
    handleHttpError: vi.fn(),
  }),
}))

vi.mock('@/composables/useOverlay', () => ({
  useOverlay: () => ({
    showOverlay: vi.fn(),
    hideOverlay: vi.fn(),
  }),
}))

vi.mock('@/composables/useAuthorization', () => ({
  useAuthorization: () => ({
    currentUser: ref({ id: '1', email: 'test@test.com' }),
  }),
}))

describe('appInitializer.vue', () => {
  const h = createHarness()

  it('emits success after init', async () => {
    h.mock(commonStore, 'init').mockResolvedValue(undefined)
    h.mock(consentService, 'getStatus').mockResolvedValue(consentStatus)

    const { emitted } = h.render(Component)

    await waitFor(() => {
      expect(commonStore.init).toHaveBeenCalled()
      expect(emitted().success).toBeTruthy()
    })
  })

  it('emits error when init fails', async () => {
    const error = new Error('Init failed')
    h.mock(commonStore, 'init').mockRejectedValue(error)

    const { emitted } = h.render(Component)

    await waitFor(() => {
      expect(emitted().error).toBeTruthy()
    })
  })

  it('keeps the session when the consent status request fails', async () => {
    h.mock(commonStore, 'init').mockResolvedValue(undefined)
    h.mock(consentService, 'getStatus').mockRejectedValue(new Error('Consent status unavailable'))

    const { emitted } = h.render(Component)

    await waitFor(() => expect(emitted().success).toBeTruthy())
    expect(emitted().error).toBeUndefined()
  })
})
