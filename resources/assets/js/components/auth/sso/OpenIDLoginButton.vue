<template>
  <Btn variant="neutral" class="inline-flex w-full items-center justify-center gap-2" @click.prevent="loginWithOpenID">
    <img v-if="brandIconUrl" :src="brandIconUrl" :alt="label" class="w-4 h-4" />
    <Icon v-else :icon="faKey" />
    <span class="text-sm">{{ label }}</span>
  </Btn>
</template>

<script lang="ts" setup>
import { faKey } from '@fortawesome/free-solid-svg-icons'
import { useSsoLogin } from '@/composables/useSsoLogin'

import Btn from '@/components/ui/form/Btn.vue'
import appleLogo from '@/../img/logos/sso/apple.svg'
import auth0Logo from '@/../img/logos/sso/auth0.svg'
import autheliaLogo from '@/../img/logos/sso/authelia.svg'
import authentikLogo from '@/../img/logos/sso/authentik.svg'
import awsLogo from '@/../img/logos/sso/aws.svg'
import githubLogo from '@/../img/logos/sso/github.svg'
import gitlabLogo from '@/../img/logos/sso/gitlab.svg'
import keycloakLogo from '@/../img/logos/sso/keycloak.svg'
import microsoftLogo from '@/../img/logos/sso/microsoft.svg'
import oktaLogo from '@/../img/logos/sso/okta.svg'
import zitadelLogo from '@/../img/logos/sso/zitadel.svg'

const label = window.KOEL.sso_oidc_label || 'OpenID Connect'

const brandIcons: Array<[RegExp, string]> = [
  [/authentik/i, authentikLogo],
  [/authelia/i, autheliaLogo],
  [/keycloak/i, keycloakLogo],
  [/zitadel/i, zitadelLogo],
  [/okta/i, oktaLogo],
  [/auth0/i, auth0Logo],
  [/github/i, githubLogo],
  [/gitlab/i, gitlabLogo],
  [/microsoft|azure|entra/i, microsoftLogo],
  [/apple/i, appleLogo],
  [/cognito|amazon|aws/i, awsLogo],
]

const brandIconUrl = brandIcons.find(([pattern]) => pattern.test(label))?.[1] ?? ''

const emit = defineEmits<{
  (e: 'success', data: any): void
  (e: 'error', error: any): void
}>()

const { startSsoLogin } = useSsoLogin()

const loginWithOpenID = async () => {
  try {
    startSsoLogin('/auth/oidc/redirect', 'OpenID Login', token => emit('success', token))
  } catch (error: unknown) {
    emit('error', error)
  }
}
</script>
