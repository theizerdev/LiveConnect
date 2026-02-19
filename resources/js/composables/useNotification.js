import { ref } from 'vue'

const notifications = ref([])
let notificationId = 0

export function useNotification() {
  const show = (message, type = 'success', duration = 3000) => {
    const id = ++notificationId
    
    notifications.value.push({
      id,
      message,
      type,
      duration,
    })

    if (duration > 0) {
      setTimeout(() => {
        remove(id)
      }, duration)
    }
  }

  const success = (message, duration = 3000) => show(message, 'success', duration)
  const error = (message, duration = 4000) => show(message, 'error', duration)
  const warning = (message, duration = 3500) => show(message, 'warning', duration)
  const info = (message, duration = 3000) => show(message, 'info', duration)

  const remove = (id) => {
    const index = notifications.value.findIndex(n => n.id === id)
    if (index !== -1) {
      notifications.value.splice(index, 1)
    }
  }

  return {
    notifications,
    show,
    success,
    error,
    warning,
    info,
    remove,
  }
}
