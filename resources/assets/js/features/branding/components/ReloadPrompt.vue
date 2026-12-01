<template>
  <dialog
    ref="dialog"
    aria-modal="true"
    class="m-auto rounded-xl bg-k-bg text-k-fg-70 shadow-2xl border border-k-fg-10 p-0 min-w-[320px] max-w-[calc(100vw - 40px)] backdrop:bg-black/70"
    data-testid="branding-reload-prompt"
    @cancel.prevent="close"
    @close="onClose"
  >
    <div class="flex flex-col gap-6 p-7">
      <p class="text-k-fg">{{ t('branding.reloadQuestion') }}</p>

      <footer class="flex justify-end gap-2">
        <Btn data-testid="branding-reload-later" variant="neutral" @click.prevent="close">
          {{ t('branding.later') }}
        </Btn>
        <Btn data-testid="branding-reload-now" variant="highlight" @click.prevent="reload">
          {{ t('branding.reload') }}
        </Btn>
      </footer>
    </div>
  </dialog>
</template>

<script lang="ts" setup>
import { onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useModalDialogs } from '@/composables/useModalDialogs'
import { forceReloadWindow } from '@/utils/helpers'

import Btn from '@/components/ui/form/Btn.vue'

const open = defineModel<boolean>({ default: false })

const { t } = useI18n()
const { showModalDialog } = useModalDialogs()

const dialog = ref<HTMLDialogElement>()

const show = () => {
  if (dialog.value && !dialog.value.open) {
    showModalDialog(dialog.value)
  }
}

const hide = () => {
  if (dialog.value?.open) {
    dialog.value.close()
  }
}

const close = () => {
  open.value = false
}

const reload = () => {
  open.value = false
  forceReloadWindow()
}

const onClose = () => {
  open.value = false
}

watch(open, isOpen => {
  if (isOpen) {
    show()
    return
  }

  hide()
})

onMounted(() => {
  if (open.value) {
    show()
  }
})
</script>
