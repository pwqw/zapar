import { reactive } from 'vue'
import { consentService } from '@/services/consentService'

export const anonymousSessionStore = {
  state: reactive({
    showAuthScreen: false,
    consentConfiguration: null as ConsentConfiguration | null,
    consentConfigurationError: false,
  }),

  openAuthScreen() {
    this.state.showAuthScreen = true
  },

  closeAuthScreen() {
    this.state.showAuthScreen = false
  },

  async loadConsentConfiguration() {
    try {
      const configuration = await consentService.getConfiguration()
      this.state.consentConfiguration = typeof configuration?.configured === 'boolean' ? configuration : null
      this.state.consentConfigurationError = false
    } catch {
      this.state.consentConfiguration = null
      this.state.consentConfigurationError = true
    }

    return this.state.consentConfiguration
  },
}
