<script setup>
import DataTable from '@/components/DataTable.vue'
import { $api } from '@/utils/api'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const { success, error } = useNotification()

// Stats
const stats = ref({ total: 0, activos: 0, inactivos: 0, por_pais: {} })
const paisesCount = computed(() => Object.keys(stats.value.por_pais).length)

const fetchStats = async () => {
  try {
    stats.value = await $api('/empresas/stats')
  } catch (e) {
    console.error('Error fetching stats:', e)
  }
}

// Filters
const search = ref('')
const filterPais = ref(null)
const filterStatus = ref(null)
const paisesOptions = ref([])

const estadoOptions = [
  { title: 'Todos', value: null },
  { title: 'Activo', value: 1 },
  { title: 'Inactivo', value: 0 },
]

const fetchPaisesActivos = async () => {
  try {
    const data = await $api('/paises/activos')
    paisesOptions.value = [{ title: 'Todos', value: null }, ...data.map(p => ({ title: p.nombre, value: p.id }))]
  } catch (e) {
    console.error('Error fetching países:', e)
  }
}

// Table
const loading = ref(false)
const empresas = ref([])
const totalItems = ref(0)
const selected = ref([])

const headers = [
  { title: 'Razón Social', key: 'razon_social', sortable: true },
  { title: 'Documento', key: 'documento', sortable: true },
  { title: 'Teléfono', key: 'telefono', sortable: false },
  { title: 'Correo', key: 'correo', sortable: true },
  { title: 'País', key: 'pais.nombre', sortable: true },
  { title: 'Estado', key: 'status', align: 'center', sortable: true },
  { title: 'Acciones', key: 'actions', sortable: false, align: 'center' },
]

const fetchEmpresas = async (options = {}) => {
  loading.value = true
  try {
    const params = {
      page: options.page || 1,
      per_page: options.itemsPerPage || 10,
    }

    if (search.value) params.buscar = search.value
    if (filterPais.value) params.pais_id = filterPais.value
    if (filterStatus.value !== null) params.status = filterStatus.value
    if (options.sortBy?.length) {
      params.sort_by = options.sortBy[0].key
      params.sort_order = options.sortBy[0].order
    }

    const data = await $api('/empresas', { params })
    empresas.value = data.data
    totalItems.value = data.total
  } catch (e) {
    error('Error al cargar empresas')
  } finally {
    loading.value = false
  }
}

let searchTimeout = null
watch(search, () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => fetchEmpresas(), 400)
})

watch([filterPais, filterStatus], () => fetchEmpresas())

const toggleStatus = async empresa => {
  try {
    const updated = await $api(`/empresas/${empresa.id}/toggle-status`, { method: 'PATCH' })
    const idx = empresas.value.findIndex(e => e.id === empresa.id)
    if (idx !== -1) empresas.value[idx] = updated
    success(`${empresa.razon_social} ${updated.status ? 'activada' : 'desactivada'}`)
    fetchStats()
  } catch {
    error('Error al cambiar el estado')
  }
}

const deleteEmpresa = async empresa => {
  if (!confirm(`¿Eliminar ${empresa.razon_social}?`)) return
  try {
    await $api(`/empresas/${empresa.id}`, { method: 'DELETE' })
    success('Empresa eliminada')
    fetchEmpresas()
    fetchStats()
  } catch {
    error('Error al eliminar')
  }
}

const bulkDelete = async () => {
  if (!selected.value.length || !confirm(`¿Eliminar ${selected.value.length} empresas?`)) return
  try {
    await Promise.all(selected.value.map(e => $api(`/empresas/${e.id}`, { method: 'DELETE' })))
    success(`${selected.value.length} empresas eliminadas`)
    selected.value = []
    fetchEmpresas()
    fetchStats()
  } catch {
    error('Error al eliminar')
  }
}

onMounted(() => {
  fetchEmpresas()
  fetchStats()
  fetchPaisesActivos()
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex justify-space-between align-center mb-6">
      <div>
        <h4 class="text-h4 mb-1">
          <VIcon icon="ri-building-2-line" class="me-2" />
          Gestión de Empresas
        </h4>
        <p class="text-body-2 text-disabled mb-0">
          Administra las empresas del sistema
        </p>
      </div>
      <div class="d-flex gap-2">
        <VBtn
          v-if="selected.length"
          color="error"
          variant="tonal"
          prepend-icon="ri-delete-bin-line"
          @click="bulkDelete"
        >
          Eliminar ({{ selected.length }})
        </VBtn>
        <VBtn
          color="primary"
          prepend-icon="ri-add-line"
          to="/admin/empresas/create"
        >
          Nueva Empresa
        </VBtn>
      </div>
    </div>

    <!-- Stats -->
    <VRow class="mb-6">
      <VCol cols="12" sm="6" md="3">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="primary" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-building-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ stats.total }}
              </div>
              <div class="text-body-2 text-disabled">
                Total Empresas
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
              <VIcon icon="ri-earth-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ paisesCount }}
              </div>
              <div class="text-body-2 text-disabled">
                Países
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- Filters -->
    <VCard class="mb-6">
      <VCardText>
        <VRow>
          <VCol cols="12" md="4">
            <VTextField
              v-model="search"
              placeholder="Buscar por razón social, documento..."
              prepend-inner-icon="ri-search-line"
              density="compact"
              clearable
              hide-details
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="filterPais"
              :items="paisesOptions"
              placeholder="Filtrar por país"
              prepend-inner-icon="ri-earth-line"
              density="compact"
              clearable
              hide-details
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="filterStatus"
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

    <!-- DataTable -->
    <VCard>
      <DataTable
        v-model:selected="selected"
        :headers="headers"
        :items="empresas"
        :items-length="totalItems"
        :loading="loading"
        :search="search"
        show-select
        @update:options="fetchEmpresas"
      >
        <template #item.pais.nombre="{ item }">
          <VChip v-if="item.pais" size="small" variant="tonal" color="info">
            {{ item.pais.nombre }}
          </VChip>
          <span v-else class="text-disabled">N/A</span>
        </template>

        <template #item.status="{ item }">
          <VChip
            :color="item.status ? 'success' : 'error'"
            size="small"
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
              @click="deleteEmpresa(item)"
            />
          </div>
        </template>
      </DataTable>
    </VCard>
  </div>
</template>
