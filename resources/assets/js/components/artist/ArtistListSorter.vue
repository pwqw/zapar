<template>
  <BasicListSorter :items :field :order @sort="sort" />
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import BasicListSorter from '@/components/ui/BasicListSorter.vue'

withDefaults(
  defineProps<{
    field?: ArtistListSortField
    order?: SortOrder
  }>(),
  {
    field: 'name',
    order: 'asc',
  },
)

const emit = defineEmits<{ (e: 'sort', field: ArtistListSortField, order: SortOrder): void }>()

const { t } = useI18n()

const items: { label: string; field: ArtistListSortField }[] = [
  { label: t('artists.sortFields.name'), field: 'name' },
  { label: t('artists.sortFields.dateAdded'), field: 'created_at' },
  { label: t('ui.table.rating'), field: 'rating' },
  { label: t('ui.table.favorite'), field: 'favorite' },
]

const sort = (field: ArtistListSortField, order: SortOrder) => emit('sort', field, order)
</script>
