import { $api } from '@/utils/api'

export function useDataTable(endpoint, options = {}) {
  const { success, error } = useNotification()
  
  const loading = ref(false)
  const items = ref([])
  const totalItems = ref(0)
  const selected = ref([])
  const search = ref('')
  const filters = ref(options.filters || {})

  const fetchItems = async (tableOptions = {}) => {
    loading.value = true
    try {
      const params = {
        page: tableOptions.page || 1,
        per_page: tableOptions.itemsPerPage || 10,
      }

      if (search.value) params.buscar = search.value
      
      Object.keys(filters.value).forEach(key => {
        if (filters.value[key] !== null && filters.value[key] !== undefined) {
          params[key] = filters.value[key]
        }
      })

      if (tableOptions.sortBy?.length) {
        params.sort_by = tableOptions.sortBy[0].key
        params.sort_order = tableOptions.sortBy[0].order
      }

      const data = await $api(endpoint, { params })
      items.value = data.data
      totalItems.value = data.total
    } catch (e) {
      error('Error al cargar datos')
    } finally {
      loading.value = false
    }
  }

  const deleteItem = async (id, name) => {
    if (!confirm(`¿Eliminar ${name}?`)) return
    try {
      await $api(`${endpoint}/${id}`, { method: 'DELETE' })
      success('Eliminado correctamente')
      fetchItems()
      return true
    } catch {
      error('Error al eliminar')
      return false
    }
  }

  const bulkDelete = async () => {
    if (!selected.value.length || !confirm(`¿Eliminar ${selected.value.length} registros?`)) return
    try {
      await Promise.all(selected.value.map(item => $api(`${endpoint}/${item.id}`, { method: 'DELETE' })))
      success(`${selected.value.length} registros eliminados`)
      selected.value = []
      fetchItems()
    } catch {
      error('Error al eliminar')
    }
  }

  const toggleStatus = async (item, statusKey = 'status') => {
    try {
      const updated = await $api(`${endpoint}/${item.id}/toggle-${statusKey}`, { method: 'PATCH' })
      const idx = items.value.findIndex(i => i.id === item.id)
      if (idx !== -1) items.value[idx] = updated
      success(`Estado actualizado`)
      return updated
    } catch {
      error('Error al cambiar estado')
      return null
    }
  }

  let searchTimeout = null
  watch(search, () => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => fetchItems(), 400)
  })

  watch(filters, () => fetchItems(), { deep: true })

  return {
    loading,
    items,
    totalItems,
    selected,
    search,
    filters,
    fetchItems,
    deleteItem,
    bulkDelete,
    toggleStatus,
  }
}
