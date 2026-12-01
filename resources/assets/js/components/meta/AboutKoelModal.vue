<template>
  <div
    v-koel-focus
    class="about text-center max-w-[480px] overflow-hidden relative"
    data-testid="about-koel"
    tabindex="0"
    @keydown.esc="close"
  >
    <main class="p-6">
      <div class="mb-4">
        <img :alt="t('ui.altText.logo')" class="inline-block" :src="logo" width="128" />
      </div>

      <div class="current-version">
        {{ appName }} {{ currentVersion }}
        <template v-if="isVisible(UiSurface.PLUS_EDITION) && !isForced">
          <span v-if="isPlus" class="badge">{{ t('meta.plus') }}</span>
          <span v-else>{{ t('meta.community') }}</span>
          {{ t('meta.edition') }}
        </template>
        <p v-if="isVisible(UiSurface.PLUS_EDITION) && isForced" class="py-3" data-testid="forced-plus-note">
          {{ t('meta.plusForced') }}
        </p>

        <p v-if="isVisible(UiSurface.PLUS_EDITION) && !isForced && isPlus" class="plus-badge">
          {{ t('meta.licensedTo', { name: license.customerName, email: license.customerEmail }) }}
          <br />
          {{ t('meta.licenseKey') }} <span class="key font-mono">{{ license.shortKey }}</span>
        </p>

        <p
          v-if="!isForced && !isPlus && currentUserCan.manageSettings() && isVisible(UiSurface.PLUS_UPGRADE)"
          class="py-3"
        >
          <BtnUpgradeToPlus class="w-auto! inline-block px-6!" @click.prevent="showPlusModal" />
        </p>
      </div>

      <HookSlot name="about.version.footer" :context="{ version: currentVersion }" />

      <p v-if="shouldNotifyNewVersion" data-testid="new-version-about">
        <a :href="latestVersionReleaseUrl" target="_blank">
          {{ t('meta.newVersion', { app: appName, version: latestVersion }) }}
        </a>
      </p>

      <p v-if="!hasCustomBranding && isVisible(UiSurface.PLUS_ATTRIBUTION)" class="author" data-testid="about-author">
        {{ t('meta.madeWith') }}
        <a href="https://github.com/phanan" rel="noopener" target="_blank">{{ t('meta.authorName') }}</a>
        {{ t('meta.andQuiteAFewAwesome') }}
        <a href="https://github.com/koel/koel/graphs/contributors" rel="noopener" target="_blank">{{
          t('meta.contributors')
        }}</a
        >.
      </p>

      <CreditsBlock v-if="isDemo && isVisible(UiSurface.PLUS_ATTRIBUTION)" />

      <p v-if="!isPlus && isVisible(UiSurface.PLUS_SUPPORT)">
        {{ t('meta.supportDevelopment') }}
        <a href="https://github.com/users/phanan/sponsorship" rel="noopener" target="_blank">{{
          t('meta.gitHubSponsors')
        }}</a>
        {{ t('meta.and') }}
        <a href="https://opencollective.com/koel" rel="noopener" target="_blank">{{ t('meta.openCollective') }}</a
        >.
      </p>
    </main>

    <footer>
      <Btn variant="neutral" data-testid="close-modal-btn" rounded @click.prevent="close">{{
        t('ui.buttons.close')
      }}</Btn>
    </footer>
  </div>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'
import { defineAsyncComponent } from '@/utils/helpers'
import { useKoelPlus } from '@/composables/useKoelPlus'
import { useNewVersionNotification } from '@/composables/useNewVersionNotification'
import { usePolicies } from '@/composables/usePolicies'
import { useBranding } from '@/composables/useBranding'
import { useModal } from '@/composables/useModal'
import { useUiSurfaces } from '@/composables/useUiSurfaces'
import { UiSurface } from '@/config/uiSurfaces'

import Btn from '@/components/ui/form/Btn.vue'
import BtnUpgradeToPlus from '@/components/koel-plus/BtnUpgradeToPlus.vue'
import CreditsBlock from '@/components/meta/CreditsBlock.vue'
import HookSlot from '@/components/utils/HookSlot.vue'

const KoelPlusModal = defineAsyncComponent(() => import('@/components/koel-plus/KoelPlusModal.vue'))

const emit = defineEmits<{ (e: 'close'): void }>()
const { t } = useI18n()
const { name: appName, logo, hasCustomBranding } = useBranding()
const { shouldNotifyNewVersion, currentVersion, latestVersion, latestVersionReleaseUrl } = useNewVersionNotification()

const { isPlus, isForced, license } = useKoelPlus()
const { currentUserCan } = usePolicies()
const { openModal } = useModal()
const { isVisible } = useUiSurfaces()

const close = () => emit('close')

const showPlusModal = () => openModal<'KOEL_PLUS'>(KoelPlusModal)

const isDemo = window.KOEL.is_demo
</script>

<style lang="postcss" scoped>
@reference '@css/app.pcss';
p {
  @apply mx-0 my-3;
}

a {
  @apply text-k-fg hover:text-k-highlight;
}

.plus-badge {
  .key {
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-image: linear-gradient(97.78deg, #c62be8 17.5%, #671ce4 113.39%);
  }
}
</style>
