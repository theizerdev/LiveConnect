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
const stats = ref({ total: 0, activos: 0, inactivos: 0, por_pais: {} })

const paisesCount = computed(() => Object.keys(stats.value.por_pais).length)

const fetchStats = async () => {
  try {
    stats.value = await $api('/empresas/stats')
  }
  catch (e) {
    console.error('Error fetching stats:', e)
  }
}

// Paises options
const paisesOptions = ref([])

const fetchPaisesActivos = async () => {
  try {
    const data = await $api('/paises/activos')

    paisesOptions.value = data.map(pais => ({ title: pais.nombre, value: pais.id }))
  }
  catch (e) {
    console.error('Error fetching países activos:', e)
  }
}

// Filters
const search = ref('')
const filterPais = ref(null)
const filterStatus = ref(null)

const estadoOptions = [
  { title: 'Todos', value: null },
  { title: 'Activo', value: 1 },
  { title: 'Inactivo', value: 0 },
]

const clearFilters = () => {
  search.value = ''
  filterPais.value = null
  filterStatus.value = null
}

// Table
const loading = ref(false)
const empresas = ref([])
const totalItems = ref(0)
const itemsPerPage = ref(10)
const page = ref(1)

const headers = [
  { title: 'Razón Social', key: 'razon_social' },
  { title: 'Documento', key: 'documento' },
  { title: 'Teléfono', key: 'telefono' },
  { title: 'Correo', key: 'correo' },
  { title: 'País', key: 'pais' },
  { title: 'Estado', key: 'status', align: 'center' },
  { title: 'Acciones', key: 'actions', sortable: false, align: 'center' },
]

const fetchEmpresas = async () => {
  loading.value = true
  try {
    const params = {
      page: page.value,
      per_page: itemsPerPage.value,
    }

    if (search.value)
      params.buscar = search.value
    if (filterPais.value)
      params.pais_id = filterPais.value
    if (filterStatus.value !== null && filterStatus.value !== undefined)
      params.status = filterStatus.value

    const data = await $api('/empresas', { params })

    empresas.value = data.data
    totalItems.value = data.total
  }
  catch (e) {
    console.error('Error fetching empresas:', e)
  }
  finally {
    loading.value = false
  }
}

const onUpdateOptions = options => {
  page.value = options.page
  itemsPerPage.value = options.itemsPerPage
  fetchEmpresas()
}

// Debounced search
let searchTimeout = null

watch(search, () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    page.value = 1
    fetchEmpresas()
  }, 400)
})

watch([filterPais, filterStatus], () => {
  page.value = 1
  fetchEmpresas()
})

// Toggle status
const toggleStatus = async empresa => {
  try {
    const updated = await $api(`/empresas/${empresa.id}/toggle-status`, { method: 'PATCH' })
    const idx = empresas.value.findIndex(e => e.id === empresa.id)
    if (idx !== -1)
      empresas.value[idx] = updated

    indexRef.value?.showSnackbar(`${empresa.razon_social} ${updated.status ? 'activada' : 'desactivada'} correctamente`)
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
    await $api(`/empresas/${item.id}`, { method: 'DELETE' })
    indexRef.value?.showSnackbar(`${item.razon_social} eliminada correctamente`)
    fetchEmpresas()
    fetchStats()
  }
  catch {
    indexRef.value?.showSnackbar('Error al eliminar la empresa', 'error')
  }
}

onMounted(() => {
  fetchEmpresas()
  fetchStats()
  fetchPaisesActivos()
})
</script>

<template>
  <AdminIndexLayout
    ref="indexRef"
    v-model:search="search"
    title="Gestión de Empresas"
    title-icon="ri-building-line"
    create-route="/admin/empresas/create"
    create-label="Nueva Empresa"
    :headers="headers"
    :items="empresas"
    :items-length="totalItems"
    :items-per-page="itemsPerPage"
    :page="page"
    :loading="loading"
    search-placeholder="Buscar por razón social, documento..."
    no-data-icon="ri-building-line"
    no-data-text="No se encontraron empresas"
    delete-question="¿Está seguro de que desea eliminar esta empresa?"
    delete-confirm-title="Empresa Eliminada"
    delete-confirm-msg="La empresa ha sido eliminada exitosamente."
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
          title="Total Empresas"
          :value="stats.total"
          icon="ri-building-line"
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
          title="Países"
          :value="paisesCount"
          icon="ri-earth-line"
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
          v-model="filterPais"
          :items="paisesOptions"
          placeholder="País"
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
    <template #item.pais="{ item }">
      <VChip
        v-if="item.pais"
        size="small"
        variant="tonal"
        color="info"
      >
        {{ item.pais.nombre }}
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
          :to="`/admin/empresas/${item.id}`"
        />
        <VBtn
          icon="ri-edit-line"
          size="small"
          variant="text"
          color="primary"
          :to="`/admin/empresas/${item.id}/edit`"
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
