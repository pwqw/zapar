<template>
  <article
    :class="{ me: isCurrentUser }"
    class="p-4 flex items-center gap-3 rounded-md border border-k-fg-5 bg-k-fg-5 hover:border-k-fg-20 transition-colors"
    data-testid="user-card"
    @contextmenu.prevent="requestContextMenu"
  >
    <UserAvatar :user width="48" />

    <main class="flex flex-col justify-between relative flex-1 gap-1">
      <h3 class="font-medium flex gap-2 items-center text-k-fg">
        <span v-if="user.name" class="name">{{ user.name }}</span>
        <span v-else class="name font-light">{{ t('users.anonymous') }}</span>
        <span v-if="isCurrentUser" v-koel-tooltip class="you text-k-highlight">
          <Icon :icon="faCircleCheck" />
          <span class="sr-only">{{ t('users.thisIsYou') }}</span>
        </span>
        <span v-if="hasAdminPrivileges" v-koel-tooltip class="is-admin text-k-primary">
          <Icon :icon="faShield" />
          <span class="sr-only">{{ t('users.adminPrivileges') }}</span>
        </span>
        <span v-if="user.verified" v-koel-tooltip class="is-verified text-k-success">
          <Icon :icon="faCircleCheck" />
          <span class="sr-only">{{ t('ui.tooltips.verified') }}</span>
        </span>
        <img
          v-if="user.sso_provider === 'Google'"
          v-koel-tooltip="t('ui.tooltips.googleSso')"
          :src="googleLogo"
          :alt="t('ui.tooltips.googleSso')"
          height="14"
          width="14"
        />
        <span
          v-if="!user.accepted_at"
          class="text-[.8rem] px-2 py-0.5 rounded-full bg-k-fg-10 text-k-fg-50"
          data-testid="user-state"
        >
          {{ user.is_prospect ? t('users.status.invited') : t('users.status.pending') }}
        </span>
      </h3>

      <p>{{ user.email }}</p>
    </main>

    <Btn size="small" variant="highlight" v-if="isCurrentUser" :href="url('settings')" tag="a">
      {{ t('users.yourProfile') }}
    </Btn>

    <Btn variant="ghost" v-else @click="requestContextMenu">
      <Icon :icon="faEllipsis" fixed-width />
      <span class="sr-only">{{ t('misc.moreActions') }}</span>
    </Btn>
  </article>
</template>

<script lang="ts" setup>
import googleLogo from '@/../img/logos/google.svg'
import { faCircleCheck, faEllipsis, faShield } from '@fortawesome/free-solid-svg-icons'
import { computed, toRefs } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from '@/composables/useRouter'
import { useAuthorization } from '@/composables/useAuthorization'
import { useContextMenu } from '@/composables/useContextMenu'

import Btn from '@/components/ui/form/Btn.vue'
import UserAvatar from '@/components/user/UserAvatar.vue'
import UserContextMenu from '@/components/user/UserContextMenu.vue'

const props = defineProps<{ user: User }>()
const { user } = toRefs(props)

const { url } = useRouter()
const { openContextMenu } = useContextMenu()
const { t } = useI18n()

const { currentUser } = useAuthorization()

const isCurrentUser = computed(() => user.value.id === currentUser.value.id)
const hasAdminPrivileges = computed(() => user.value.role === 'admin' || user.value.role === 'manager')

const requestContextMenu = (event: MouseEvent) => {
  if (isCurrentUser.value) {
    return
  }

  openContextMenu<'USER'>(UserContextMenu, event, {
    user: user.value,
  })
}
</script>
