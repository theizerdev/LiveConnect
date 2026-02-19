<script setup>
import DataTable from '@/components/DataTable.vue'
import { useDataTable } from '@/composables/useDataTable'
import { $api } from '@/utils/api'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const stats = ref({ total: 0, activos: 0, inactivos: 0, por_continente: {} })
const continentesCount = computed(() => Object.keys(stats.value.por_continente).length)
const continenteOptions = computed(() => [
  { title: 'Todos', value: null },
  ...Object.keys(stats.value.por_continente).map(c => ({ title: `${c} (${stats.value.por_continente[c]})`, value: c }))
])

const fetchStats = async () => {
  try {
    stats.value = await $api('/paises/stats')
  } catch (e) {
    console.error(e)
  }
}

const { loading, items: paises, totalItems, selected, search, filters, fetchItems, deleteItem, bulkDelete, toggleStatus } = useDataTable('/paises', {
  filters: { continente: null, activo: null }
})

const estadoOptions = [
  { title: 'Todos', value: null },
  { title: 'Activo', value: 1 },
  { title: 'Inactivo', value: 0 },
]

const headers = [
  { title: 'Nombre', key: 'nombre', sortable: true },
  { title: 'ISO2', key: 'codigo_iso2', sortable: true },
  { title: 'ISO3', key: 'codigo_iso3', sortable: true },
  { title: 'Teléfono', key: 'codigo_telefonico', sortable: false },
  { title: 'Moneda', key: 'moneda_principal', sortable: false },
  { title: 'Continente', key: 'continente', sortable: true },
  { title: 'Estado', key: 'activo', align: 'center', sortable: true },
  { title: 'Acciones', key: 'actions', sortable: false, align: 'center' },
]

const flagEmoji = code => {
  if (!code) return ''
  return String.fromCodePoint(...[...code.toUpperCase()].map(c => c.charCodeAt(0) + 127397))
}

const handleToggle = async (item) => {
  const updated = await toggleStatus(item, 'activo')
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
    <div class="d-flex justify-space-between align-center mb-6">
      <div>
        <h4 class="text-h4 mb-1">
          <VIcon icon="ri-earth-line" class="me-2" />
          Gestión de Países
        </h4>
        <p class="text-body-2 text-disabled mb-0">
          Administra los países del sistema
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
          to="/admin/paises/create"
        >
          Nuevo País
        </VBtn>
      </div>
    </div>

    <VRow class="mb-6">
      <VCol cols="12" sm="6" md="3">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="primary" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-earth-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ stats.total }}
              </div>
              <div class="text-body-2 text-disabled">
                Total Países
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
                Activos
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
                Inactivos
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="12" sm="6" md="3">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="info" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-map-2-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ continentesCount }}
              </div>
              <div class="text-body-2 text-disabled">
                Continentes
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
              placeholder="Buscar por nombre, código..."
              prepend-inner-icon="ri-search-line"
              density="compact"
              clearable
              hide-details
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="filters.continente"
              :items="continenteOptions"
              placeholder="Filtrar por continente"
              prepend-inner-icon="ri-map-2-line"
              density="compact"
              hide-details
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="filters.activo"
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
        :items="paises"
        :items-length="totalItems"
        :loading="loading"
        :search="search"
        show-select
        @update:options="fetchItems"
      >
        <template #item.nombre="{ item }">
          <div class="d-flex align-center gap-2">
            <span class="text-lg">{{ flagEmoji(item.codigo_iso2) }}</span>
            <span class="font-weight-medium">{{ item.nombre }}</span>
          </div>
        </template>

        <template #item.continente="{ item }">
          <VChip v-if="item.continente" size="small" variant="tonal" color="info">
            {{ item.continente }}
          </VChip>
        </template>

        <template #item.activo="{ item }">
          <VChip
            :color="item.activo ? 'success' : 'error'"
            size="small"
            class="cursor-pointer"
            @click="handleToggle(item)"
          >
            {{ item.activo ? 'Activo' : 'Inactivo' }}
          </VChip>
        </template>

        <template #item.actions="{ item }">
          <div class="d-flex gap-1 justify-center">
            <VBtn
              icon="ri-eye-line"
              size="small"
              variant="text"
              color="info"
              :to="`/admin/paises/${item.id}`"
            />
            <VBtn
              icon="ri-edit-line"
              size="small"
              variant="text"
              color="primary"
              :to="`/admin/paises/${item.id}/edit`"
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
