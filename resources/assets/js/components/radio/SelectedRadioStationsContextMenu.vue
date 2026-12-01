<template>
  <ul>
    <MenuItem v-if="allFavorite" @click="undoFavorite">{{ t('radio.undoFavorite') }}</MenuItem>
    <MenuItem v-else @click="favorite">{{ t('radio.favorite') }}</MenuItem>
  </ul>
</template>

<script lang="ts" setup>
import { computed, toRefs } from 'vue'
import { useI18n } from 'vue-i18n'
import { radioStationStore } from '@/stores/radioStationStore'
import { useContextMenu } from '@/composables/useContextMenu'

const props = defineProps<{ stations: RadioStation[] }>()
const { stations } = toRefs(props)

const { t } = useI18n()
const { MenuItem, trigger } = useContextMenu()

const allFavorite = computed(() => stations.value.every(station => station.favorite))

const favorite = () => trigger(() => radioStationStore.favorite(stations.value))
const undoFavorite = () => trigger(() => radioStationStore.undoFavorite(stations.value))
</script>
