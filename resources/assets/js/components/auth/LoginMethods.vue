<template>
  <div class="flex w-full flex-col gap-3" data-testid="login-methods">
    <SsoLoginOptions @logged-in="$emit('loggedIn')" @two-factor-required="$emit('twoFactorRequired', $event)" />
    <HookSlot name="login-form.footer" />

    <div
      v-if="hasMethods"
      class="flex items-center gap-3"
      role="separator"
      aria-orientation="horizontal"
      data-testid="login-methods-divider"
    >
      <span class="h-px flex-1 bg-k-fg-10" />
      <span class="text-xs uppercase tracking-widest text-k-fg-50">{{ t('auth.or') }}</span>
      <span class="h-px flex-1 bg-k-fg-10" />
    </div>
  </div>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'

import SsoLoginOptions from '@/components/auth/sso/SsoLoginOptions.vue'
import HookSlot from '@/components/utils/HookSlot.vue'

defineEmits<{ (e: 'loggedIn'): void; (e: 'twoFactorRequired', loginToken: string): void }>()

const { t } = useI18n()

const ssoProviders = window.KOEL.sso_providers ?? []
const allowAnonymous = window.KOEL.allow_anonymous === true
const hasMethods = ssoProviders.length > 0 || allowAnonymous
</script>
