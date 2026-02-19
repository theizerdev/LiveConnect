// TEMPLATE BASE PARA ÍNDICES CON DATATABLE
// Copiar y adaptar para cada módulo

<script setup>
import DataTable from '@/components/DataTable.vue'
import { useDataTable } from '@/composables/useDataTable'
import { $api } from '@/utils/api'

definePage({
  meta: {
    requiresAuth: true,
  },
})

// Stats
const stats = ref({ total: 0, /* otros stats */ })

const fetchStats = async () => {
  try {
    stats.value = await $api('/ENDPOINT/stats')
  } catch (e) {
    console.error(e)
  }
}

// DataTable
const { 
  loading, 
  items, 
  totalItems, 
  selected, 
  search, 
  filters, 
  fetchItems, 
  deleteItem, 
  bulkDelete, 
  toggleStatus 
} = useDataTable('/ENDPOINT', {
  filters: { /* tus filtros */ }
})

// Headers
const headers = [
  { title: 'Columna', key: 'campo', sortable: true },
  { title: 'Acciones', key: 'actions', sortable: false, align: 'center' },
]

// Handlers
const handleToggle = async (item) => {
  const updated = await toggleStatus(item, 'status') // o 'activo'
  if (updated) fetchStats()
}

const handleDelete = async (item) => {
  const deleted = await deleteItem(item.id, item.nombre)
  if (deleted) fetchStats()
}

const handleBulkDelete = async () => {
  await bulkDelete()
  fetchStats()
}

onMounted(() => {
  fetchItems()
  fetchStats()
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex justify-space-between align-center mb-6">
      <div>
        <h4 class="text-h4 mb-1">
          <VIcon icon="ri-ICON" class="me-2" />
          Título del Módulo
        </h4>
        <p class="text-body-2 text-disabled mb-0">
          Descripción
        </p>
      </div>
      <div class="d-flex gap-2">
        <VBtn
          v-if="selected.length"
          color="error"
          variant="tonal"
          prepend-icon="ri-delete-bin-line"
          @click="handleBulkDelete"
        >
          Eliminar ({{ selected.length }})
        </VBtn>
        <VBtn
          color="primary"
          prepend-icon="ri-add-line"
          to="/admin/RUTA/create"
        >
          Nuevo
        </VBtn>
      </div>
    </div>

    <!-- Stats Cards -->
    <VRow class="mb-6">
      <VCol cols="12" sm="6" md="3">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="primary" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-ICON" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ stats.total }}
              </div>
              <div class="text-body-2 text-disabled">
                Total
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <!-- Más stats cards -->
    </VRow>

    <!-- Filters -->
    <VCard class="mb-6">
      <VCardText>
        <VRow>
          <VCol cols="12" md="4">
            <VTextField
              v-model="search"
              placeholder="Buscar..."
              prepend-inner-icon="ri-search-line"
              density="compact"
              clearable
              hide-details
            />
          </VCol>
          <!-- Más filtros -->
        </VRow>
      </VCardText>
    </VCard>

    <!-- DataTable -->
    <VCard>
      <DataTable
        v-model:selected="selected"
        :headers="headers"
        :items="items"
        :items-length="totalItems"
        :loading="loading"
        :search="search"
        show-select
        @update:options="fetchItems"
      >
        <!-- Slots personalizados -->
        <template #item.status="{ item }">
          <VChip
            :color="item.status ? 'success' : 'error'"
            size="small"
            class="cursor-pointer"
            @click="handleToggle(item)"
          >
            {{ item.status ? 'Activo' : 'Inactivo' }}
          </VChip>
        </template>

        <template #item.actions="{ item }">
          <div class="d-flex gap-1 justify-center">
            <VBtn
              icon="ri-eye-line"
              size="small"
              variant="text"
              color="info"
              :to="`/admin/RUTA/${item.id}`"
            />
            <VBtn
              icon="ri-edit-line"
              size="small"
              variant="text"
              color="primary"
              :to="`/admin/RUTA/${item.id}/edit`"
            />
            <VBtn
              icon="ri-delete-bin-line"
              size="small"
              variant="text"
              color="error"
              @click="handleDelete(item)"
            />
          </div>
        </template>
      </DataTable>
    </VCard>
  </div>
</template>
