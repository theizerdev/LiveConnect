<script setup>
const props = defineProps({
  headers: { type: Array, required: true },
  items: { type: Array, required: true },
  loading: { type: Boolean, default: false },
  itemsLength: { type: Number, default: 0 },
  search: { type: String, default: '' },
  itemsPerPageOptions: { type: Array, default: () => [10, 25, 50, 100] },
  showSelect: { type: Boolean, default: false },
  stickyHeader: { type: Boolean, default: true },
  hover: { type: Boolean, default: true },
  density: { type: String, default: 'comfortable' },
})

const emit = defineEmits(['update:options', 'update:selected'])

const selected = defineModel('selected', { default: [] })
const page = ref(1)
const itemsPerPage = ref(10)
const sortBy = ref([])

const updateOptions = () => {
  emit('update:options', {
    page: page.value,
    itemsPerPage: itemsPerPage.value,
    sortBy: sortBy.value,
  })
}

watch([page, itemsPerPage, sortBy], updateOptions, { deep: true })
</script>

<template>
  <VDataTableServer
    v-model="selected"
    v-model:page="page"
    v-model:items-per-page="itemsPerPage"
    v-model:sort-by="sortBy"
    :headers="headers"
    :items="items"
    :items-length="itemsLength"
    :loading="loading"
    :search="search"
    :items-per-page-options="itemsPerPageOptions"
    :show-select="showSelect"
    :sticky="stickyHeader"
    :hover="hover"
    :density="density"
    class="elevation-1"
  >
    <template v-for="(_, name) in $slots" #[name]="slotData">
      <slot :name="name" v-bind="slotData" />
    </template>

    <template #bottom>
      <VDivider />
      <div class="d-flex align-center justify-space-between pa-3 flex-wrap gap-3">
        <div class="d-flex align-center gap-2">
          <span class="text-sm text-disabled">Filas por página:</span>
          <VSelect
            v-model="itemsPerPage"
            :items="itemsPerPageOptions"
            density="compact"
            variant="outlined"
            hide-details
            style="width: 80px"
          />
        </div>

        <VPagination
          v-model="page"
          :length="Math.ceil(itemsLength / itemsPerPage)"
          :total-visible="5"
          size="small"
          show-first-last-page
        />

        <div class="text-sm text-disabled">
          {{ ((page - 1) * itemsPerPage) + 1 }} - {{ Math.min(page * itemsPerPage, itemsLength) }} de {{ itemsLength }}
        </div>
      </div>
    </template>

    <template #loading>
      <VSkeletonLoader type="table-row@10" />
    </template>
  </VDataTableServer>
</template>
