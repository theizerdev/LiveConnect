import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { useAuthStore } from './auth'

export const usePaisStore = defineStore('pais', () => {
  // Estado
  const paises = ref([])
  const paisesActivos = ref([])
  const currentPais = ref(null)
  const loading = ref(false)
  const error = ref(null)

  // Stores
  const authStore = useAuthStore()

  // Getters
  const getPaisById = computed(() => (id) => {
    return paises.value.find(pais => pais.id === id)
  })

  const getPaisByCodigoISO2 = computed(() => (codigo) => {
    return paises.value.find(pais => pais.codigo_iso2 === codigo)
  })

  const getPaisByCodigoISO3 = computed(() => (codigo) => {
    return paises.value.find(pais => pais.codigo_iso3 === codigo)
  })

  const paisesPorContinente = computed(() => {
    return paises.value.reduce((acc, pais) => {
      if (!acc[pais.continente]) {
        acc[pais.continente] = []
      }
      acc[pais.continente].push(pais)
      return acc
    }, {})
  })

  // Acciones
  const fetchPaises = async (params = {}) => {
    loading.value = true
    error.value = null
    
    try {
      const queryParams = new URLSearchParams(params).toString()
      const response = await fetch(`/api/paises?${queryParams}`, {
        headers: {
          'Authorization': `Bearer ${authStore.token}`,
          'Content-Type': 'application/json'
        }
      })

      if (!response.ok) {
        throw new Error('Error al obtener países')
      }

      const data = await response.json()
      paises.value = data.data.data
      
      return data.data
    } catch (err) {
      error.value = err.message
      console.error('Error fetching paises:', err)
      throw err
    } finally {
      loading.value = false
    }
  }

  const fetchPaisesActivos = async () => {
    loading.value = true
    error.value = null
    
    try {
      const response = await fetch('/api/paises/activos', {
        headers: {
          'Authorization': `Bearer ${authStore.token}`,
          'Content-Type': 'application/json'
        }
      })

      if (!response.ok) {
        throw new Error('Error al obtener países activos')
      }

      const data = await response.json()
      paisesActivos.value = data.data
      
      return data.data
    } catch (err) {
      error.value = err.message
      console.error('Error fetching paises activos:', err)
      throw err
    } finally {
      loading.value = false
    }
  }

  const fetchPais = async (id) => {
    loading.value = true
    error.value = null
    
    try {
      const response = await fetch(`/api/paises/${id}`, {
        headers: {
          'Authorization': `Bearer ${authStore.token}`,
          'Content-Type': 'application/json'
        }
      })

      if (!response.ok) {
        throw new Error('Error al obtener país')
      }

      const data = await response.json()
      currentPais.value = data.data
      
      return data.data
    } catch (err) {
      error.value = err.message
      console.error('Error fetching pais:', err)
      throw err
    } finally {
      loading.value = false
    }
  }

  const createPais = async (paisData) => {
    loading.value = true
    error.value = null
    
    try {
      const response = await fetch('/api/paises', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${authStore.token}`,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(paisData)
      })

      if (!response.ok) {
        const errorData = await response.json()
        throw new Error(errorData.message || 'Error al crear país')
      }

      const data = await response.json()
      
      // Actualizar lista local
      await fetchPaises()
      
      return data.data
    } catch (err) {
      error.value = err.message
      console.error('Error creating pais:', err)
      throw err
    } finally {
      loading.value = false
    }
  }

  const updatePais = async (id, paisData) => {
    loading.value = true
    error.value = null
    
    try {
      const response = await fetch(`/api/paises/${id}`, {
        method: 'PUT',
        headers: {
          'Authorization': `Bearer ${authStore.token}`,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(paisData)
      })

      if (!response.ok) {
        const errorData = await response.json()
        throw new Error(errorData.message || 'Error al actualizar país')
      }

      const data = await response.json()
      
      // Actualizar lista local
      await fetchPaises()
      
      return data.data
    } catch (err) {
      error.value = err.message
      console.error('Error updating pais:', err)
      throw err
    } finally {
      loading.value = false
    }
  }

  const deletePais = async (id) => {
    loading.value = true
    error.value = null
    
    try {
      const response = await fetch(`/api/paises/${id}`, {
        method: 'DELETE',
        headers: {
          'Authorization': `Bearer ${authStore.token}`,
          'Content-Type': 'application/json'
        }
      })

      if (!response.ok) {
        const errorData = await response.json()
        throw new Error(errorData.message || 'Error al eliminar país')
      }

      // Actualizar lista local
      await fetchPaises()
      
      return true
    } catch (err) {
      error.value = err.message
      console.error('Error deleting pais:', err)
      throw err
    } finally {
      loading.value = false
    }
  }

  const togglePaisActivo = async (id) => {
    loading.value = true
    error.value = null
    
    try {
      const response = await fetch(`/api/paises/${id}/toggle-activo`, {
        method: 'PATCH',
        headers: {
          'Authorization': `Bearer ${authStore.token}`,
          'Content-Type': 'application/json'
        }
      })

      if (!response.ok) {
        const errorData = await response.json()
        throw new Error(errorData.message || 'Error al cambiar estado del país')
      }

      const data = await response.json()
      
      // Actualizar lista local
      await fetchPaises()
      
      return data.data
    } catch (err) {
      error.value = err.message
      console.error('Error toggling pais activo:', err)
      throw err
    } finally {
      loading.value = false
    }
  }

  // Funciones de utilidad
  const getBanderaEmoji = (codigoISO2) => {
    if (!codigoISO2) return '🏳️'
    
    // Convertir código ISO2 a emoji de bandera
    const code = codigoISO2.toUpperCase()
    const offset = 127397
    
    try {
      return String.fromCodePoint(...[...code].map(char => char.charCodeAt() + offset))
    } catch {
      return '🏳️'
    }
  }

  const formatMoneda = (monto, pais) => {
    if (!pais || !monto) return monto
    
    return number_format(
      monto,
      pais.decimales_moneda,
      pais.separador_decimales,
      pais.separador_miles
    )
  }

  const resetError = () => {
    error.value = null
  }

  const clearStore = () => {
    paises.value = []
    paisesActivos.value = []
    currentPais.value = null
    error.value = null
    loading.value = false
  }

  return {
    // Estado
    paises,
    paisesActivos,
    currentPais,
    loading,
    error,
    
    // Getters
    getPaisById,
    getPaisByCodigoISO2,
    getPaisByCodigoISO3,
    paisesPorContinente,
    
    // Acciones
    fetchPaises,
    fetchPaisesActivos,
    fetchPais,
    createPais,
    updatePais,
    deletePais,
    togglePaisActivo,
    
    // Utilidades
    getBanderaEmoji,
    formatMoneda,
    resetError,
    clearStore
  }
})
