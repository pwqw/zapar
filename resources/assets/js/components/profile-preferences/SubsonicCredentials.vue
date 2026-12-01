<template>
  <section>
    <p>
      {{ t('preferences.subsonic.description', { appName }) }} <br />
      {{ t('preferences.subsonic.instructions') }}
    </p>

    <div
      class="mt-4 w-full lg:w-1/2 relative text-k-fg-70 flex items-stretch border border-k-fg-10 overflow-hidden rounded-md bg-k-bg-50 focus-within:border-k-highlight transition-[border,background-color] duration-200 ease-in-out"
      data-testid="subsonic-credentials"
    >
      <TextInput
        id="subsonicApiKey"
        :model-value="key"
        :type="revealed ? 'text' : 'password'"
        readonly
        :aria-label="t('preferences.subsonic.apiKey')"
        class="flex-1 rounded-none border-0 focus-visible:outline-hidden px-4 font-mono read-only:!bg-transparent read-only:!text-current"
        @focus="onFocus"
      />
      <button type="button" class="px-3 hover:bg-k-fg-5" @click.prevent="revealed = !revealed">
        <EyeOffIcon v-if="revealed" :size="16" />
        <EyeIcon v-else :size="16" />
        <span class="sr-only">{{
          revealed ? t('preferences.subsonic.hideKey') : t('preferences.subsonic.revealKey')
        }}</span>
      </button>
      <button type="button" class="px-3 hover:bg-k-fg-5 border-l border-k-fg-10" @click.prevent="copyKey">
        <CopyIcon :size="16" />
        <span class="sr-only">{{ copied ? t('preferences.subsonic.copied') : t('preferences.subsonic.copy') }}</span>
      </button>
    </div>

    <div class="mt-4">
      <Btn variant="destructive" type="button" :disabled="regenerating" @click.prevent="regenerate">
        {{ t('preferences.subsonic.regenerate') }}
      </Btn>
    </div>
  </section>
</template>

<script lang="ts" setup>
import { CopyIcon, EyeIcon, EyeOffIcon } from 'lucide-vue-next'
import { computed, defineAsyncComponent, onBeforeUnmount, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { userStore } from '@/stores/userStore'
import { useAuthorization } from '@/composables/useAuthorization'
import { useBranding } from '@/composables/useBranding'
import { useDialogBox } from '@/composables/useDialogBox'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { copyText } from '@/utils/helpers'
import { logger } from '@/utils/logger'

const Btn = defineAsyncComponent(() => import('@/components/ui/form/Btn.vue'))
const TextInput = defineAsyncComponent(() => import('@/components/ui/form/TextInput.vue'))

const { currentUser } = useAuthorization()
const { name: appName } = useBranding()
const { showConfirmDialog } = useDialogBox()
const { toastSuccess, toastWarning } = useMessageToaster()
const { t } = useI18n()

const copied = ref(false)
const regenerating = ref(false)
const revealed = ref(false)

const key = computed(() => currentUser.value.subsonic_api_key)

let copiedResetTimer: ReturnType<typeof setTimeout> | null = null

const clearCopiedResetTimer = () => {
  if (copiedResetTimer !== null) {
    clearTimeout(copiedResetTimer)
    copiedResetTimer = null
  }
}

const onFocus = (event: FocusEvent) => (event.target as HTMLInputElement).select()

const copyKey = async () => {
  await copyText(key.value)
  copied.value = true
  toastSuccess(t('preferences.subsonic.copiedToast'))

  clearCopiedResetTimer()
  copiedResetTimer = setTimeout(() => {
    copied.value = false
    copiedResetTimer = null
  }, 2000)
}

const regenerate = async () => {
  const confirmed = await showConfirmDialog(t('preferences.subsonic.regenerateConfirm'))

  if (!confirmed) {
    return
  }

  regenerating.value = true

  try {
    await userStore.regenerateSubsonicApiKey()
    toastSuccess(t('preferences.subsonic.regeneratedToast'))
  } catch (error: unknown) {
    logger.error(error)
    toastWarning(t('preferences.subsonic.regenerateFailed'))
  } finally {
    regenerating.value = false
  }
}

onBeforeUnmount(clearCopiedResetTimer)
</script>
