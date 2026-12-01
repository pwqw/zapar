import { reactive } from 'vue'
import { consentService } from '@/services/consentService'

export const consentStore = {
  state: reactive({
    pending: false,
    loaded: false,
    gateOpen: false,
    configuration: null as ConsentConfiguration | null,
  }),

  async init() {
    const status = await consentService.getStatus()

    this.state.pending = status.pending
    this.state.loaded = true

    if (status.pending) {
      await this.openGate()
    }
  },

  async openGate() {
    this.state.gateOpen = true

    if (this.state.configuration) {
      return
    }

    try {
      const configuration = await consentService.getConfiguration()

      if (typeof configuration?.configured === 'boolean') {
        this.state.configuration = configuration
      }
    } catch {
      this.state.configuration = null
    }
  },

  closeGate() {
    this.state.gateOpen = false
  },

  markAccepted() {
    this.state.pending = false
    this.state.gateOpen = false
  },
}
