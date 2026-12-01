import type { MaybeRefOrGetter } from 'vue'
import { ref, toValue, watch } from 'vue'
import QRCode from 'qrcode'

export const useBannerQrCode = (link: MaybeRefOrGetter<string | null | undefined>) => {
  const dataUrl = ref<string | null>(null)
  const error = ref(false)

  watch(
    () => toValue(link),
    async value => {
      error.value = false

      if (!value) {
        dataUrl.value = null
        return
      }

      try {
        const generated = await QRCode.toDataURL(value, { margin: 2, width: 256, errorCorrectionLevel: 'M' })

        if (value === toValue(link)) {
          dataUrl.value = generated
        }
      } catch {
        if (value === toValue(link)) {
          dataUrl.value = null
          error.value = true
        }
      }
    },
    { immediate: true },
  )

  return { dataUrl, error }
}
