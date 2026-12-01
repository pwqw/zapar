<template></template>

<script lang="ts" setup> 'vue'
import { useI18n } from 'vue-i18n'
import googleLogo from '@/../img/logos/google.svg'
import { navigateTo } from '@/utils/helpers'

import Btn from '@/components/ui/form/Btn.vue'

const { t } = useI18n()

const loginWithGoogle = () => {
  if (connecting.value) {
    return
  }

  connecting.value = true

  const destination = `${window.location.pathname}${window.location.search}${window.location.hash}`
  navigateTo(`/auth/google/redirect?redirect_uri=${encodeURIComponent(destination)}`)
}
</script>
