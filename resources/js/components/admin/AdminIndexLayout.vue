<script setup>
import ConfirmDialog from '@/components/dialogs/ConfirmDialog.vue'

defineProps({
  title: {
    type: String,
    required: true,
  },
  titleIcon: {
    type: String,
    default: '',
  },
  createRoute: {
    type: String,
    default: '',
  },
  createLabel: {
    type: String,
    default: 'Nuevo',
  },
  headers: {
    type: Array,
    required: true,
  },
  items: {
    type: Array,
    required: true,
  },
  itemsLength: {
    type: Number,
    required: true,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  page: {
    type: Number,
    default: 1,
  },
  itemsPerPage: {
    type: Number,
    default: 10,
  },
  searchPlaceholder: {
    type: String,
    default: 'Buscar...',
  },
  noDataIcon: {
    type: String,
    default: 'ri-file-list-line',
  },
  noDataText: {
    type: String,
    default: 'No se encontraron registros',
  },
  deleteQuestion: {
    type: String,
    default: '¿Está seguro de que desea eliminar este registro?',
  },
  deleteConfirmTitle: {
    type: String,
    default: 'Eliminado',
  },
  deleteConfirmMsg: {
    type: String,
    default: 'El registro ha sido eliminado exitosamente.',
  },
})

const emit = defineEmits([
  'update:search',
  'update:page',
  'update:itemsPerPage',
  'update:options',
  'clear-filters',
  'delete-confirm',
])

const search = defineModel('search', { type: String, default: '' })
const { success, error } = useNotification()

const deleteDialog = ref(false)
const itemToDelete = ref(null)

const showDeleteDialog = item => {
  itemToDelete.value = item
  deleteDialog.value = true
}

const onDeleteConfirm = confirmed => {
  emit('delete-confirm', { confirmed, item: itemToDelete.value })
  if (!confirmed) itemToDelete.value = null
}

const showSnackbar = (message, type = 'success') => {
  if (type === 'error') {
    error(message)
  } else {
    success(message)
  }
}

defineExpose({
  showDeleteDialog,
  showSnackbar,
})
</script>

<template>
  <div>
    <!-- Stats Slot -->
    <VRow
      v-if="$slots.stats"
      class="mb-6"
    >
      <slot name="stats" />
    </VRow>

    <!-- Main Card -->
    <VCard>
      <!-- Header -->
      <VCardText class="d-flex align-center justify-space-between flex-wrap gap-4">
        <div class="d-flex align-center gap-2">
          <VIcon
            v-if="titleIcon"
            :icon="titleIcon"
            size="24"
          />
          <h5 class="text-h5">
            {{ title }}
          </h5>
        </div>
        <VBtn
          v-if="createRoute"
          color="primary"
          prepend-icon="ri-add-line"
          :to="createRoute"
        >
          {{ createLabel }}
        </VBtn>
      </VCardText>

      <VDivider />

      <!-- Filters -->
      <VCardText>
        <VRow>
          <VCol
            cols="12"
            sm="6"
            :md="$slots.filters ? 4 : 10"
          >
            <VTextField
              v-model="search"
              :placeholder="searchPlaceholder"
              prepend-inner-icon="ri-search-line"
              density="compact"
              clearable
              hide-details
            />
          </VCol>

          <slot name="filters" />

          <VCol
            cols="12"
            sm="6"
            md="2"
            class="d-flex align-center"
          >
            <VBtn
              variant="outlined"
              color="secondary"
              prepend-icon="ri-filter-off-line"
              block
              density="compact"
              @click="$emit('clear-filters')"
            >
              Limpiar
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />

      <!-- Table -->
      <VDataTableServer
        :headers="headers"
        :items="items"
        :items-length="itemsLength"
        :items-per-page="itemsPerPage"
        :page="page"
        :loading="loading"
        class="text-no-wrap"
        @update:options="$emit('update:options', $event)"
      >
        <!-- Pass through all item slots from parent -->
        <template
          v-for="(_, name) in $slots"
          :key="name"
          #[name]="slotData"
        >
          <slot
            v-if="name.startsWith('item.')"
            :name="name"
            v-bind="slotData || {}"
          />
        </template>

        <template #loading>
          <VSkeletonLoader type="table-row@5" />
        </template>

        <template #no-data>
          <div class="text-center pa-6">
            <VIcon
              :icon="noDataIcon"
              size="48"
              color="disabled"
              class="mb-4"
            />
            <p class="text-body-1 text-medium-emphasis">
              {{ noDataText }}
            </p>
          </div>
        </template>
      </VDataTableServer>
    </VCard>

    <!-- Delete Dialog -->
    <ConfirmDialog
      :is-dialog-visible="deleteDialog"
      :confirmation-question="deleteQuestion"
      :confirm-title="deleteConfirmTitle"
      :confirm-msg="deleteConfirmMsg"
      cancel-title="Cancelado"
      cancel-msg="La operación ha sido cancelada."
      @update:is-dialog-visible="deleteDialog = $event"
      @confirm="onDeleteConfirm"
    />
  </div>
</template>
