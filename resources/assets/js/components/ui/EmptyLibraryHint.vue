<template>
  <span v-if="libraryNeedsSetup || canUploadIntoLibrary" class="secondary block">
    <template v-if="libraryNeedsSetup">{{ $t('screens.home.setupLibrary') }}</template>
    <template v-else>
      <a :href="url('upload')" class="inline">{{ $t('screens.home.uploadSomeMusic') }}</a>
      {{ $t('screens.home.toGetStarted') }}
    </template>
  </span>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { usePolicies } from '@/composables/usePolicies'
import { useRouter } from '@/composables/useRouter'
import { useUpload } from '@/composables/useUpload'

const { currentUserCan } = usePolicies()
const { url } = useRouter()
const { allowsUpload, mediaPathSetUp } = useUpload()

const libraryNeedsSetup = computed(() => !mediaPathSetUp.value && currentUserCan.manageSettings())
const canUploadIntoLibrary = computed(() => mediaPathSetUp.value && allowsUpload.value)
</script>
