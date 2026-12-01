<template>
  <SettingGroup>
    <template #title>
      <span class="inline-flex items-center gap-2">
        <img :src="listenBrainzLogo" alt="" height="20" width="20" />
        ListenBrainz
      </span>
    </template>

    <div v-if="connected" data-testid="listenbrainz-connected">
      <p>{{ t('preferences.listenBrainz.connected', { appName }) }}</p>
      <div class="mt-4">
        <Btn type="button" variant="ghost" bordered @click.prevent="disconnect">
          {{ t('preferences.listenBrainz.disconnect') }}
        </Btn>
      </div>
    </div>

    <form v-else data-testid="listenbrainz-form" @submit.prevent="handleSubmit">
      <i18n-t keypath="preferences.listenBrainz.connectDescription" scope="global" tag="p">
        <template #link>
          <a
            class="text-k-highlight hover:text-k-fg"
            href="https://listenbrainz.org/settings/"
            rel="noopener"
            target="_blank"
          >
            {{ t('preferences.listenBrainz.settingsLink') }}
          </a>
        </template>
      </i18n-t>
      <div class="mt-4 flex items-start gap-2 lg:w-1/2">
        <div class="flex-1">
          <PasswordField
            v-model="data.token"
            autocomplete="off"
            name="token"
            :placeholder="t('preferences.listenBrainz.tokenPlaceholder')"
            required
          />
        </div>
        <Btn :disabled="loading" type="submit">{{ t('preferences.listenBrainz.connect') }}</Btn>
      </div>
    </form>
  </SettingGroup>
</template>

<script lang="ts" setup>
import listenBrainzLogo from '@/../img/logos/listenbrainz.svg'

import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { http } from '@/services/http'
import { useAuthorization } from '@/composables/useAuthorization'
import { useBranding } from '@/composables/useBranding'
import { useForm } from '@/composables/useForm'
import { useMessageToaster } from '@/composables/useMessageToaster'

import Btn from '@/components/ui/form/Btn.vue'
import PasswordField from '@/components/ui/form/PasswordField.vue'
import SettingGroup from '@/components/screens/settings/SettingGroup.vue'

const { currentUser } = useAuthorization()
const { name: appName } = useBranding()
const { toastSuccess } = useMessageToaster()
const { t } = useI18n()

const connected = computed(() => Boolean(currentUser.value.preferences.listenbrainz_token))

const { data, loading, handleSubmit } = useForm<{ token: string }>({
  initialValues: { token: '' },
  toast: {
    loading: t('preferences.listenBrainz.connecting'),
    success: t('preferences.listenBrainz.connectedToast'),
  },
  onSubmit: async ({ token }) => {
    await http.post('listenbrainz/token', { token })
    return token
  },
  onSuccess: (token: string) => (currentUser.value.preferences.listenbrainz_token = token),
})

const disconnect = async () => {
  await http.delete('listenbrainz/token')
  currentUser.value.preferences.listenbrainz_token = undefined
  toastSuccess(t('preferences.listenBrainz.disconnectedToast'))
}
</script>
