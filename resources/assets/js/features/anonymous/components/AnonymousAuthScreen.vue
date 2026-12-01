<template>
  <Teleport to="body">
    <div v-if="anonymousSessionStore.state.showAuthScreen" class="fixed inset-0 z-50 overflow-auto bg-k-bg text-k-fg">
      <Auth @logged-in="onLoggedIn" />
    </div>
  </Teleport>
</template>

<script lang="ts" setup>
import { anonymousSessionStore } from '@/features/anonymous/stores/anonymousSessionStore'
import { defineAsyncComponent, forceReloadWindow } from '@/utils/helpers'

const Auth = defineAsyncComponent(() => import('@/components/auth/Auth.vue'))

const onLoggedIn = () => {
  anonymousSessionStore.closeAuthScreen()
  forceReloadWindow()
}
</script>
