<script setup>
import { useSessionTimeout } from '@/composables/useSessionTimeout'

const { showWarning, countdown, handleContinue, handleLogout } = useSessionTimeout()

const formatTime = (seconds) => {
  const mins = Math.floor(seconds / 60)
  const secs = seconds % 60
  return `${mins}:${secs.toString().padStart(2, '0')}`
}
</script>

<template>
  <VDialog
    v-model="showWarning"
    max-width="500"
    persistent
  >
    <VCard>
      <VCardTitle class="d-flex align-center gap-2 bg-warning">
        <VIcon
          icon="ri-time-line"
          size="24"
        />
        Sesión por Expirar
      </VCardTitle>

      <VCardText class="pt-6">
        <div class="text-center">
          <VIcon
            icon="ri-alarm-warning-line"
            size="64"
            color="warning"
            class="mb-4"
          />
          
          <h3 class="text-h5 mb-2">
            Tu sesión está por expirar
          </h3>
          
          <p class="text-body-1 mb-4">
            No hemos detectado actividad en los últimos 4 minutos.
          </p>

          <VCard
            variant="tonal"
            color="warning"
            class="mb-4"
          >
            <VCardText class="text-center">
              <p class="text-body-2 mb-2">
                La sesión se cerrará en:
              </p>
              <p class="text-h3 font-weight-bold">
                {{ formatTime(countdown) }}
              </p>
            </VCardText>
          </VCard>

          <p class="text-body-2 text-medium-emphasis">
            ¿Deseas continuar con tu sesión?
          </p>
        </div>
      </VCardText>

      <VCardActions class="justify-center pb-4">
        <VBtn
          color="success"
          variant="elevated"
          size="large"
          prepend-icon="ri-refresh-line"
          @click="handleContinue"
        >
          Continuar Sesión
        </VBtn>
        
        <VBtn
          color="error"
          variant="outlined"
          size="large"
          prepend-icon="ri-logout-box-line"
          @click="handleLogout"
        >
          Cerrar Sesión
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
