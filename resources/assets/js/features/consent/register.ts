import { addToHookSlot } from '@/hooks'
import { eventBus } from '@/utils/eventBus'
import { consentStore } from '@/stores/consentStore'

import ConsentGateDialog from '@/components/consent/ConsentGateDialog.vue'

export const register = () => {
  addToHookSlot('app.top', ConsentGateDialog)

  eventBus.on('CONSENT_REQUIRED', () => {
    void consentStore.openGate()
  })
}
