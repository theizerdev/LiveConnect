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
const stats = ref({ total: 0, activos: 0, inactivos: 0, por_continente: {} })

const continentesCount = computed(() => Object.keys(stats.value.por_continente).length)

const continenteOptions = computed(() =>
  Object.keys(stats.value.por_continente).map(c => ({ title: `${c} (${stats.value.por_continente[c]})`, value: c })),
)

const fetchStats = async () => {
  try {
    stats.value = await $api('/paises/stats')
  }
  catch (e) {
    console.error('Error fetching stats:', e)
  }
}

// Filters
const search = ref('')
const filterContinente = ref(null)
const filterActivo = ref(null)

const estadoOptions = [
  { title: 'Todos', value: null },
  { title: 'Activo', value: 1 },
  { title: 'Inactivo', value: 0 },
]

const clearFilters = () => {
  search.value = ''
  filterContinente.value = null
  filterActivo.value = null
}

// Table
const loading = ref(false)
const paises = ref([])
const totalItems = ref(0)
const itemsPerPage = ref(10)
const page = ref(1)

const headers = [
  { title: 'Nombre', key: 'nombre', width: '80px' },
  { title: 'ISO2', key: 'codigo_iso2', width: '80px' },
  { title: 'ISO3', key: 'codigo_iso3', width: '80px' },
  { title: 'Teléfono', key: 'codigo_telefonico', width: '120px' },
  { title: 'Moneda', key: 'moneda_principal', width: '100px' },
  { title: 'Continente', key: 'continente', width: '140px' },
  { title: 'Estado', key: 'activo', width: '110px', align: 'center' },
  { title: 'Acciones', key: 'actions', sortable: false, width: '130px', align: 'center' },
]

const flagEmoji = code => {
  if (!code) return ''

  return String.fromCodePoint(...[...code.toUpperCase()].map(c => c.charCodeAt(0) + 127397))
}

const fetchPaises = async () => {
  loading.value = true
  try {
    const params = {
      page: page.value,
      per_page: itemsPerPage.value,
    }

    if (search.value)
      params.buscar = search.value
    if (filterContinente.value)
      params.continente = filterContinente.value
    if (filterActivo.value !== null && filterActivo.value !== undefined)
      params.activo = filterActivo.value

    const data = await $api('/paises', { params })

    paises.value = data.data
    totalItems.value = data.total
  }
  catch (e) {
    console.error('Error fetching países:', e)
  }
  finally {
    loading.value = false
  }
}

const onUpdateOptions = options => {
  page.value = options.page
  itemsPerPage.value = options.itemsPerPage
  fetchPaises()
}

// Debounced search
let searchTimeout = null

watch(search, () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    page.value = 1
    fetchPaises()
  }, 400)
})

watch([filterContinente, filterActivo], () => {
  page.value = 1
  fetchPaises()
})

// Toggle active
const toggleActivo = async pais => {
  try {
    const updated = await $api(`/paises/${pais.id}/toggle-activo`, { method: 'PATCH' })
    const idx = paises.value.findIndex(p => p.id === pais.id)
    if (idx !== -1)
      paises.value[idx] = updated

    indexRef.value?.showSnackbar(`${pais.nombre} ${updated.activo ? 'activado' : 'desactivado'} correctamente`)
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
    await $api(`/paises/${item.id}`, { method: 'DELETE' })
    indexRef.value?.showSnackbar(`${item.nombre} eliminado correctamente`)
    fetchPaises()
    fetchStats()
  }
  catch {
    indexRef.value?.showSnackbar('Error al eliminar el país', 'error')
  }
}

onMounted(() => {
  fetchPaises()
  fetchStats()
})
</script>

<template>
  <AdminIndexLayout
    ref="indexRef"
    v-model:search="search"
    title="Gestión de Países"
    title-icon="ri-earth-line"
    create-route="/admin/paises/create"
    create-label="Nuevo País"
    :headers="headers"
    :items="paises"
    :items-length="totalItems"
    :items-per-page="itemsPerPage"
    :page="page"
    :loading="loading"
    search-placeholder="Buscar por nombre, código..."
    no-data-icon="ri-earth-line"
    no-data-text="No se encontraron países"
    delete-question="¿Está seguro de que desea eliminar este país?"
    delete-confirm-title="País Eliminado"
    delete-confirm-msg="El país ha sido eliminado exitosamente."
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
          title="Total Países"
          :value="stats.total"
          icon="ri-earth-line"
          color="primary"
        />
      </VCol>
      <VCol
        cols="12"
        sm="6"
        md="3"
      >
        <AdminStatCard
          title="Activos"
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
          title="Inactivos"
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
          title="Continentes"
          :value="continentesCount"
          icon="ri-map-2-line"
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
          v-model="filterContinente"
          :items="continenteOptions"
          placeholder="Continente"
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
          v-model="filterActivo"
          :items="estadoOptions"
          placeholder="Estado"
          density="compact"
          hide-details
        />
      </VCol>
    </template>

    <!-- Table Slots -->
    <template #item.nombre="{ item }">
      <div class="d-flex align-center gap-2">
        <span class="text-lg">{{ flagEmoji(item.codigo_iso2) }}</span>
        <span class="font-weight-medium">{{ item.nombre }}</span>
      </div>
    </template>

    <template #item.codigo_telefonico="{ item }">
      <span v-if="item.codigo_telefonico">+{{ item.codigo_telefonico }}</span>
    </template>

    <template #item.continente="{ item }">
      <VChip
        v-if="item.continente"
        size="small"
        variant="tonal"
        color="info"
      >
        {{ item.continente }}
      </VChip>
    </template>

    <template #item.activo="{ item }">
      <VChip
        :color="item.activo ? 'success' : 'error'"
        size="small"
        variant="elevated"
        class="cursor-pointer"
        @click="toggleActivo(item)"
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
          @click="indexRef?.showDeleteDialog(item)"
        />
      </div>
    </template>
  </AdminIndexLayout>
</template>
