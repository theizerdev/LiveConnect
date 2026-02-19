import { useAuthStore } from '@/stores/auth'

const canAccess = (permission) => {
  const authStore = useAuthStore()
  if (!authStore.user?.permissions) return false
  return authStore.user.permissions.some(p => p.name === permission)
}

export default [
  {
    title: 'Dashboard',
    to: { name: 'root' },
    icon: { icon: 'ri-dashboard-line' },
  },
  {
    title: 'Configuración',
    icon: { icon: 'ri-settings-3-line' },
    children: [
      {
        title: 'Empresas',
        to: { name: 'admin-empresas' },
        icon: { icon: 'ri-building-2-line' },
        action: () => canAccess('access empresas'),
      },
      {
        title: 'Sucursales',
        to: { name: 'admin-sucursales' },
        icon: { icon: 'ri-building-line' },
        action: () => canAccess('access sucursales'),
      },
      {
        title: 'Países',
        to: { name: 'admin-paises' },
        icon: { icon: 'ri-earth-line' },
        action: () => canAccess('access paises'),
      },
      {
        title: 'Usuarios',
        to: { name: 'admin-users' },
        icon: { icon: 'ri-user-line' },
        action: () => canAccess('access users'),
      },
      {
        title: 'Roles',
        to: { name: 'admin-roles' },
        icon: { icon: 'ri-shield-user-line' },
        action: () => canAccess('access roles'),
      },
    ],
  },
 /* {
    title: 'Monitoreo',
    icon: { icon: 'ri-line-chart-line' },
    children: [
      {
        title: 'Sesiones Activas',
        to: { name: 'admin-sessions' },
        icon: { icon: 'ri-user-settings-line' },
        action: () => canAccess('view active sessions'),
      },
      {
        title: 'Actividad del Sistema',
        to: { name: 'admin-activity' },
        icon: { icon: 'ri-history-line' },
        action: () => canAccess('access activity log'),
      },
    ],
  },
  {
    title: 'Comunicaciones',
    icon: { icon: 'ri-message-3-line' },
    children: [
      {
        title: 'WhatsApp',
        to: { name: 'admin-whatsapp' },
        icon: { icon: 'ri-whatsapp-line' },
        action: () => canAccess('access whatsapp'),
      },
    ],
  },*/
]
