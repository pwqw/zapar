import { ref } from 'vue'
import { welcomeMessageService } from '@/features/welcome-message/services/welcomeMessageService'
import type { WelcomeMessagePayload, WelcomeMessageVariable } from '@/features/welcome-message/types'
import { logger } from '@/utils/logger'

let cachedPayload: WelcomeMessagePayload | null = null
let pendingRequest: Promise<WelcomeMessagePayload> | null = null

const clearCache = () => {
  cachedPayload = null
  pendingRequest = null
}

const loadPayload = (): Promise<WelcomeMessagePayload> => {
  if (cachedPayload) {
    return Promise.resolve(cachedPayload)
  }

  if (!pendingRequest) {
    pendingRequest = welcomeMessageService
      .fetch()
      .then(payload => {
        cachedPayload = payload
        return payload
      })
      .finally(() => {
        pendingRequest = null
      })
  }

  return pendingRequest
}

export const useWelcomeMessage = () => {
  const body = ref<string | null>(null)
  const variables = ref<WelcomeMessageVariable[]>([])
  const loading = ref(false)

  const load = async () => {
    loading.value = true

    try {
      const payload = await loadPayload()

      body.value = payload.body
      variables.value = payload.variables ?? []
    } catch (error: unknown) {
      logger.error(error)
      body.value = null
      variables.value = []
    } finally {
      loading.value = false
    }
  }

  const refresh = async () => {
    clearCache()
    await load()
  }

  return { body, variables, loading, load, refresh }
}
