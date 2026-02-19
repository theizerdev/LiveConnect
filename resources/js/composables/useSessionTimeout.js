import { ref, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

const INACTIVITY_TIME = 4 * 60 * 1000 // 4 minutos
const WARNING_TIME = 60 // 60 segundos

export function useSessionTimeout() {
  const authStore = useAuthStore()
  const router = useRouter()
  
  const showWarning = ref(false)
  const countdown = ref(WARNING_TIME)
  
  let inactivityTimer = null
  let countdownInterval = null

  const resetTimer = () => {
    clearTimeout(inactivityTimer)
    clearInterval(countdownInterval)
    
    if (showWarning.value) {
      showWarning.value = false
      countdown.value = WARNING_TIME
    }

    if (authStore.isAuthenticated) {
      inactivityTimer = setTimeout(() => {
        startWarning()
      }, INACTIVITY_TIME)
    }
  }

  const startWarning = () => {
    showWarning.value = true
    countdown.value = WARNING_TIME

    countdownInterval = setInterval(() => {
      countdown.value--
      
      if (countdown.value <= 0) {
        handleLogout()
      }
    }, 1000)
  }

  const handleContinue = async () => {
    try {
      await authStore.refreshToken()
      showWarning.value = false
      countdown.value = WARNING_TIME
      clearInterval(countdownInterval)
      resetTimer()
      
      // Mostrar notificación de éxito
      const { success } = await import('@/composables/useNotification')
      success('Token renovado correctamente')
    } catch (error) {
      handleLogout()
    }
  }

  const handleLogout = async () => {
    clearTimeout(inactivityTimer)
    clearInterval(countdownInterval)
    showWarning.value = false
    
    // Marcar que la sesión expiró por inactividad
    localStorage.setItem('session_expired', 'true')
    
    await authStore.logout()
    
    // Solo redirigir si no estamos ya en login
    if (router.currentRoute.value.path !== '/login') {
      router.push('/login')
    }
  }

  const setupListeners = () => {
    const events = ['mousedown', 'keydown', 'scroll', 'touchstart', 'click']
    events.forEach(event => {
      document.addEventListener(event, resetTimer, true)
    })
  }

  const removeListeners = () => {
    const events = ['mousedown', 'keydown', 'scroll', 'touchstart', 'click']
    events.forEach(event => {
      document.removeEventListener(event, resetTimer, true)
    })
  }

  onMounted(() => {
    if (authStore.isAuthenticated) {
      setupListeners()
      resetTimer()
    }
  })

  onUnmounted(() => {
    removeListeners()
    clearTimeout(inactivityTimer)
    clearInterval(countdownInterval)
  })

  return {
    showWarning,
    countdown,
    handleContinue,
    handleLogout,
  }
}
