<script setup>
import DataTable from '@/components/DataTable.vue'
import { useDataTable } from '@/composables/useDataTable'
import { $api } from '@/utils/api'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const stats = ref({ total: 0, activos: 0, inactivos: 0, por_empresa: {} })
const empresasCount = computed(() => Object.keys(stats.value.por_empresa).length)
const empresasOptions = ref([])

const fetchStats = async () => {
  try {
    stats.value = await $api('/sucursales/stats')
  } catch (e) {
    console.error(e)
  }
}

const fetchEmpresasActivas = async () => {
  try {
    const data = await $api('/empresas/activas')
    empresasOptions.value = [{ title: 'Todas', value: null }, ...data.map(e => ({ title: e.razon_social, value: e.id }))]
  } catch (e) {
    console.error(e)
  }
}

const { loading, items: sucursales, totalItems, selected, search, filters, fetchItems, deleteItem, bulkDelete, toggleStatus } = useDataTable('/sucursales', {
  filters: { empresa_id: null, status: null }
})

const estadoOptions = [
  { title: 'Todos', value: null },
  { title: 'Activo', value: 1 },
  { title: 'Inactivo', value: 0 },
]

const headers = [
  { title: 'Nombre', key: 'nombre', sortable: true },
  { title: 'Empresa', key: 'empresa.razon_social', sortable: true },
  { title: 'Encargado', key: 'encargado', sortable: true },
  { title: 'Teléfono', key: 'telefono', sortable: false },
  { title: 'Estado', key: 'status', align: 'center', sortable: true },
  { title: 'Acciones', key: 'actions', sortable: false, align: 'center' },
]

const handleToggle = async (item) => {
  const updated = await toggleStatus(item, 'status')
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
  fetchEmpresasActivas()
})
</script>

<template>
  <div>
    <div class="d-flex justify-space-between align-center mb-6">
      <div>
        <h4 class="text-h4 mb-1">
          <VIcon icon="ri-store-2-line" class="me-2" />
          Gestión de Sucursales
        </h4>
        <p class="text-body-2 text-disabled mb-0">
          Administra las sucursales del sistema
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
          to="/admin/sucursales/create"
        >
          Nueva Sucursal
        </VBtn>
      </div>
    </div>

    <VRow class="mb-6">
      <VCol cols="12" sm="6" md="3">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="primary" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-store-2-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ stats.total }}
              </div>
              <div class="text-body-2 text-disabled">
                Total Sucursales
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="12" sm="6" md="3">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="success" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-check-double-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ stats.activos }}
              </div>
              <div class="text-body-2 text-disabled">
                Activas
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="12" sm="6" md="3">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="error" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-close-circle-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ stats.inactivos }}
              </div>
              <div class="text-body-2 text-disabled">
                Inactivas
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="12" sm="6" md="3">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="info" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-building-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ empresasCount }}
              </div>
              <div class="text-body-2 text-disabled">
                Empresas
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <VCard class="mb-6">
      <VCardText>
        <VRow>
          <VCol cols="12" md="4">
            <VTextField
              v-model="search"
              placeholder="Buscar por nombre, encargado..."
              prepend-inner-icon="ri-search-line"
              density="compact"
              clearable
              hide-details
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="filters.empresa_id"
              :items="empresasOptions"
              placeholder="Filtrar por empresa"
              prepend-inner-icon="ri-building-line"
              density="compact"
              hide-details
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="filters.status"
              :items="estadoOptions"
              placeholder="Filtrar por estado"
              prepend-inner-icon="ri-filter-line"
              density="compact"
              hide-details
            />
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <VCard>
      <DataTable
        v-model:selected="selected"
        :headers="headers"
        :items="sucursales"
        :items-length="totalItems"
        :loading="loading"
        :search="search"
        show-select
        @update:options="fetchItems"
      >
        <template #item.empresa.razon_social="{ item }">
          <VChip v-if="item.empresa" size="small" variant="tonal" color="info">
            {{ item.empresa.razon_social }}
          </VChip>
          <span v-else class="text-disabled">N/A</span>
        </template>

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
              :to="`/admin/sucursales/${item.id}`"
            />
            <VBtn
              icon="ri-edit-line"
              size="small"
              variant="text"
              color="primary"
              :to="`/admin/sucursales/${item.id}/edit`"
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
