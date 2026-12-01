import { computed } from 'vue'
import { userStore } from '@/stores/userStore'

export const useAnonymousSession = () => {
  const isAnonymous = computed(() => userStore.state.current?.is_anonymous ?? false)

  const allowAnonymous = computed(() => window.KOEL.allow_anonymous === true)

  return {
    allowAnonymous,
    isAnonymous,
  }
}
