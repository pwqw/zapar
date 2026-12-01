<template>
  <SettingGroup>
    <template #title>
      <span class="inline-flex items-center gap-2">
        <span class="text-(--lastfm-color)">
          <Icon :icon="faLastfm" />
        </span>
        Last.fm
      </span>
    </template>

    <div v-if="useLastfm" data-testid="lastfm-integrated">
      <p>
        {{ t('integrations.lastfm.enabled') }}
        {{ t('integrations.lastfm.enabledDescription', { appName }) }}
      </p>
      <p v-if="connected">{{ t('integrations.lastfm.accountConnected') }}</p>
      <p v-else>{{ t('integrations.lastfm.canConnect') }}</p>
      <p>
        {{ t('integrations.lastfm.connectDescription') }}
        <a
          class="text-k-highlight hover:text-k-fg"
          href="https://www.last.fm/about/trackmymusic"
          rel="noopener"
          target="_blank"
          >{{ t('integrations.lastfm.scrobbling') }}</a
        >.
      </p>
      <div class="buttons mt-4 space-x-2">
        <Btn variant="ghost" bordered @click.prevent="connect">{{
          connected ? t('integrations.lastfm.reconnect') : t('integrations.lastfm.connect')
        }}</Btn>
        <Btn variant="ghost" bordered v-if="connected" class="disconnect" @click.prevent="disconnect">{{
          t('integrations.lastfm.disconnect')
        }}</Btn>
      </div>
    </div>

    <div v-else data-testid="lastfm-not-integrated">
      <p>
        {{ t('integrations.lastfm.notEnabled') }}
        <span v-if="currentUserCan.manageSettings()" data-testid="lastfm-admin-instruction">
          {{ t('integrations.lastfm.checkDocumentation') }}
          <a
            class="text-k-highlight hover:text-k-fg"
            href="https://docs.koel.dev/service-integrations#last-fm"
            target="_blank"
            >{{ t('integrations.lastfm.documentation') }}</a
          >
          {{ t('integrations.lastfm.forInstructions') }}
        </span>
        <span v-else data-testid="lastfm-user-instruction"> {{ t('integrations.lastfm.askAdministrator') }} </span>
      </p>
    </div>
  </SettingGroup>
</template>

<script lang="ts" setup>
import { faLastfm } from '@fortawesome/free-brands-svg-icons'
import { computed, defineAsyncComponent } from 'vue'
import { http } from '@/services/http'
import { useAuthorization } from '@/composables/useAuthorization'
import { useThirdPartyServices } from '@/composables/useThirdPartyServices'
import { forceReloadWindow } from '@/utils/helpers'
import { usePolicies } from '@/composables/usePolicies'
import { useBranding } from '@/composables/useBranding'
import { useI18n } from 'vue-i18n'

import SettingGroup from '@/components/screens/settings/SettingGroup.vue'

const Btn = defineAsyncComponent(() => import('@/components/ui/form/Btn.vue'))

const { currentUser } = useAuthorization()
const { currentUserCan } = usePolicies()
const { useLastfm } = useThirdPartyServices()
const { name: appName } = useBranding()
const { t } = useI18n()

const connected = computed(() => Boolean(currentUser.value.preferences.lastfm_session_key))

/**
 * Connect the current user to Last.fm.
 * This method opens a new window.
 * Koel will reload once the connection is successful.
 * The window is opened before the request so that popup blockers don't stop it.
 */
const connect = async () => {
  const popup = window.open('', '_blank', 'toolbar=no,titlebar=no,location=no,width=1024,height=640')
  const { url } = await http.get<{ url: string }>('lastfm/authorization-url')
  popup?.location.assign(url)
}

const disconnect = async () => {
  await http.delete('lastfm/disconnect')
  forceReloadWindow()
}
</script>

<style lang="postcss" scoped>
section {
  --lastfm-color: #d31f27;
}
</style>
