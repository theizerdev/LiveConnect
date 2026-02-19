<script setup>
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const authStore = useAuthStore()
const router = useRouter()

onMounted(async () => {
  if (!authStore.currentUser) {
    await authStore.fetchUser()
  }
})

const handleLogout = async () => {
  await authStore.logout()
  router.push('/login')
}
</script>

<template>
  <div>
    <VCard
      class="mb-6"
      title="¡Bienvenido! 🚀"
    >
      <VCardText>
        <div v-if="authStore.currentUser">
          <p>Hola, <strong>{{ authStore.currentUser.name }}</strong>!</p>
          <p>Email: {{ authStore.currentUser.email }}</p>
        </div>
        <p>Has iniciado sesión exitosamente.</p>
      </VCardText>
      <VCardActions>
        <VBtn
          color="error"
          @click="handleLogout"
        >
          Cerrar Sesión
        </VBtn>
      </VCardActions>
    </VCard>

    <VCard
      class="mb-6"
      title="Sistema de Autenticación JWT 🔒"
    >
      <VCardText>
        <p>El sistema de autenticación está completamente configurado con:</p>
        <ul>
          <li>✅ Registro de usuarios</li>
          <li>✅ Login con JWT</li>
          <li>✅ Verificación de email</li>
          <li>✅ Recuperación de contraseña</li>
          <li>✅ Protección de rutas</li>
        </ul>
      </VCardText>
    </VCard>

    <VCard title="Documentación 📚">
      <VCardText>
        <p>Lee los archivos de documentación para más información:</p>
        <ul>
          <li><code>AUTH_README.md</code> - Documentación completa</li>
          <li><code>QUICK_START.md</code> - Guía rápida de inicio</li>
        </ul>
      </VCardText>
    </VCard>
  </div>
</template>
