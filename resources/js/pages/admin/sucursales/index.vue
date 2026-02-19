<script setup>
import AdminIndexLayout from '@/components/admin/AdminIndexLayout.vue'
import AdminStatCard from '@/components/admin/AdminStatCard.vue'
import { $api } from '@/utils/api'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const indexRef = ref(null)

// Stats
const stats = ref({ total: 0, activos: 0, inactivos: 0, por_empresa: {} })

const empresasCount = computed(() => Object.keys(stats.value.por_empresa).length)

const fetchStats = async () => {
  try {
    stats.value = await $api('/sucursales/stats')
  }
  catch (e) {
    console.error('Error fetching stats:', e)
  }
}

// Empresas options
const empresasOptions = ref([])

const fetchEmpresasActivas = async () => {
  try {
    const data = await $api('/empresas/activas')
    empresasOptions.value = data.map(emp => ({ title: emp.razon_social, value: emp.id }))
  }
  catch (e) {
    console.error('Error fetching empresas activas:', e)
  }
}

// Filters
const search = ref('')
const filterEmpresa = ref(null)
const filterStatus = ref(null)

const estadoOptions = [
  { title: 'Todos', value: null },
  { title: 'Activo', value: 1 },
  { title: 'Inactivo', value: 0 },
]

const clearFilters = () => {
  search.value = ''
  filterEmpresa.value = null
  filterStatus.value = null
}

// Table
const loading = ref(false)
const sucursales = ref([])
const totalItems = ref(0)
const itemsPerPage = ref(10)
const page = ref(1)

const headers = [
  { title: 'Nombre', key: 'nombre' },
  { title: 'Empresa', key: 'empresa' },
  { title: 'Encargado', key: 'encargado' },
  { title: 'Teléfono', key: 'telefono' },
  { title: 'Estado', key: 'status', align: 'center' },
  { title: 'Acciones', key: 'actions', sortable: false, align: 'center' },
]

const fetchSucursales = async () => {
  loading.value = true
  try {
    const params = {
      page: page.value,
      per_page: itemsPerPage.value,
    }

    if (search.value)
      params.buscar = search.value
    if (filterEmpresa.value)
      params.empresa_id = filterEmpresa.value
    if (filterStatus.value !== null && filterStatus.value !== undefined)
      params.status = filterStatus.value

    const data = await $api('/sucursales', { params })

    sucursales.value = data.data
    totalItems.value = data.total
  }
  catch (e) {
    console.error('Error fetching sucursales:', e)
  }
  finally {
    loading.value = false
  }
}

const onUpdateOptions = options => {
  page.value = options.page
  itemsPerPage.value = options.itemsPerPage
  fetchSucursales()
}

// Debounced search
let searchTimeout = null

watch(search, () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    page.value = 1
    fetchSucursales()
  }, 400)
})

watch([filterEmpresa, filterStatus], () => {
  page.value = 1
  fetchSucursales()
})

// Toggle status
const toggleStatus = async sucursal => {
  try {
    const updated = await $api(`/sucursales/${sucursal.id}/toggle-status`, { method: 'PATCH' })
    const idx = sucursales.value.findIndex(s => s.id === sucursal.id)
    if (idx !== -1)
      sucursales.value[idx] = updated

    indexRef.value?.showSnackbar(`${sucursal.nombre} ${updated.status ? 'activada' : 'desactivada'} correctamente`)
    fetchStats()
  }
  catch {
    indexRef.value?.showSnackbar('Error al cambiar el estado', 'error')
  }
}

// Delete
const onDeleteConfirm = async ({ confirmed, item }) => {
  if (!confirmed || !item)
    return

  try {
    await $api(`/sucursales/${item.id}`, { method: 'DELETE' })
    indexRef.value?.showSnackbar(`${item.nombre} eliminada correctamente`)
    fetchSucursales()
    fetchStats()
  }
  catch {
    indexRef.value?.showSnackbar('Error al eliminar la sucursal', 'error')
  }
}

onMounted(() => {
  fetchSucursales()
  fetchStats()
  fetchEmpresasActivas()
})
</script>

<template>
  <AdminIndexLayout
    ref="indexRef"
    v-model:search="search"
    title="Gestión de Sucursales"
    title-icon="ri-store-2-line"
    create-route="/admin/sucursales/create"
    create-label="Nueva Sucursal"
    :headers="headers"
    :items="sucursales"
    :items-length="totalItems"
    :items-per-page="itemsPerPage"
    :page="page"
    :loading="loading"
    search-placeholder="Buscar por nombre, encargado..."
    no-data-icon="ri-store-2-line"
    no-data-text="No se encontraron sucursales"
    delete-question="¿Está seguro de que desea eliminar esta sucursal?"
    delete-confirm-title="Sucursal Eliminada"
    delete-confirm-msg="La sucursal ha sido eliminada exitosamente."
    @update:options="onUpdateOptions"
    @clear-filters="clearFilters"
    @delete-confirm="onDeleteConfirm"
  >
    <!-- Stats -->
    <template #stats>
      <VCol
        cols="12"
        sm="6"
        md="3"
      >
        <AdminStatCard
          title="Total Sucursales"
          :value="stats.total"
          icon="ri-store-2-line"
          color="primary"
        />
      </VCol>
      <VCol
        cols="12"
        sm="6"
        md="3"
      >
        <AdminStatCard
          title="Activas"
          :value="stats.activos"
          icon="ri-check-double-line"
          color="success"
        />
      </VCol>
      <VCol
        cols="12"
        sm="6"
        md="3"
      >
        <AdminStatCard
          title="Inactivas"
          :value="stats.inactivos"
          icon="ri-close-circle-line"
          color="error"
        />
      </VCol>
      <VCol
        cols="12"
        sm="6"
        md="3"
      >
        <AdminStatCard
          title="Empresas"
          :value="empresasCount"
          icon="ri-building-line"
          color="info"
        />
      </VCol>
    </template>

    <!-- Custom Filters -->
    <template #filters>
      <VCol
        cols="12"
        sm="6"
        md="3"
      >
        <VSelect
          v-model="filterEmpresa"
          :items="empresasOptions"
          placeholder="Empresa"
          density="compact"
          clearable
          hide-details
        />
      </VCol>
      <VCol
        cols="12"
        sm="6"
        md="3"
      >
        <VSelect
          v-model="filterStatus"
          :items="estadoOptions"
          placeholder="Estado"
          density="compact"
          hide-details
        />
      </VCol>
    </template>

    <!-- Table Slots -->
    <template #item.empresa="{ item }">
      <VChip
        v-if="item.empresa"
        size="small"
        variant="tonal"
        color="info"
      >
        {{ item.empresa.razon_social }}
      </VChip>
      <span v-else>N/A</span>
    </template>

    <template #item.status="{ item }">
      <VChip
        :color="item.status ? 'success' : 'error'"
        size="small"
        variant="elevated"
        class="cursor-pointer"
        @click="toggleStatus(item)"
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
          @click="indexRef?.showDeleteDialog(item)"
        />
      </div>
    </template>
  </AdminIndexLayout>
</template>
