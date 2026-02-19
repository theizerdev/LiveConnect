<script setup>
import { $api } from '@/utils/api'
import MapPicker from '@/components/paises/MapPicker.vue'
import ConfirmDialog from '@/components/dialogs/ConfirmDialog.vue'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const route = useRoute()
const router = useRouter()
const { success, error } = useNotification()

const loading = ref(false)
const empresa = ref(null)
const togglingActivo = ref(false)
const isDeleteDialogVisible = ref(false)

const formatDate = date => {
  if (!date) return 'N/A'

  return new Date(date).toLocaleDateString('es-ES', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const hasCoordinates = computed(() => {
  return empresa.value?.latitud != null && empresa.value?.longitud != null
})

const fetchEmpresa = async () => {
  loading.value = true
  try {
    empresa.value = await $api(`/empresas/${route.params.id}`)
  } catch (err) {
    console.error(err)
    error('Error al cargar la empresa')
  } finally {
    loading.value = false
  }
}

const toggleActivo = async () => {
  togglingActivo.value = true
  try {
    const data = await $api(`/empresas/${empresa.value.id}/toggle-status`, { method: 'PATCH' })

    empresa.value.activo = data.activo ?? !empresa.value.activo
    success(`Empresa ${empresa.value.activo ? 'activada' : 'desactivada'} exitosamente`)
  } catch (err) {
    console.error(err)
    empresa.value.activo = !empresa.value.activo
    error('Error al cambiar el estado')
  } finally {
    togglingActivo.value = false
  }
}

const onDeleteConfirm = async confirmed => {
  if (!confirmed) return

  try {
    await $api(`/empresas/${empresa.value.id}`, { method: 'DELETE' })
    router.push('/admin/empresas')
  } catch (err) {
    console.error(err)
    error('Error al eliminar la empresa')
  }
}

const generalInfo = computed(() => {
  if (!empresa.value) return []

  return [
    { label: 'Razón Social', value: empresa.value.razon_social, icon: 'ri-building-line' },
    { label: 'Documento', value: empresa.value.documento, icon: 'ri-file-text-line' },
    { label: 'Teléfono', value: empresa.value.telefono, icon: 'ri-phone-line' },
    { label: 'Correo', value: empresa.value.correo, icon: 'ri-mail-line' },
    { label: 'País', value: empresa.value.pais?.nombre, icon: 'ri-earth-line' },
    { label: 'Dirección', value: empresa.value.direccion, icon: 'ri-map-pin-line' },
  ]
})

onMounted(fetchEmpresa)
</script>

<template>
  <!-- Loading skeleton -->
  <div v-if="loading">
    <VCard class="mb-6">
      <VCardText>
        <VSkeletonLoader type="heading" />
      </VCardText>
    </VCard>
    <VRow>
      <VCol
        v-for="n in 3"
        :key="n"
        cols="12"
        md="6"
      >
        <VCard>
          <VCardText>
            <VSkeletonLoader type="list-item-three-line, list-item-three-line, list-item-three-line" />
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>

  <!-- Content -->
  <div v-else-if="empresa">
    <!-- Header -->
    <VCard class="mb-6">
      <VCardText class="d-flex align-center flex-wrap gap-4">
        <div class="d-flex align-center gap-3 flex-grow-1">
          <div>
            <h4 class="text-h4 font-weight-bold">
              {{ empresa.razon_social }}
            </h4>
            <span class="text-body-2 text-medium-emphasis">{{ empresa.documento }}</span>
          </div>
          <VChip
            :color="empresa.activo ? 'success' : 'error'"
            size="small"
            class="ms-2"
          >
            {{ empresa.activo ? 'Activo' : 'Inactivo' }}
          </VChip>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <VBtn
            color="primary"
            prepend-icon="ri-edit-line"
            :to="`/admin/empresas/${empresa.id}/edit`"
          >
            Editar
          </VBtn>
          <VBtn
            color="error"
            variant="outlined"
            prepend-icon="ri-delete-bin-line"
            @click="isDeleteDialogVisible = true"
          >
            Eliminar
          </VBtn>
          <VBtn
            color="secondary"
            variant="outlined"
            prepend-icon="ri-arrow-left-line"
            to="/admin/empresas"
          >
            Volver
          </VBtn>
        </div>
      </VCardText>
    </VCard>

    <VRow>
      <!-- Card 1: Información General -->
      <VCol
        cols="12"
        md="6"
      >
        <VCard>
          <VCardTitle class="d-flex align-center gap-2">
            <VIcon
              icon="ri-information-line"
              size="20"
            />
            Información General
          </VCardTitle>
          <VCardText class="pa-0">
            <VList>
              <VListItem
                v-for="item in generalInfo"
                :key="item.label"
              >
                <template #prepend>
                  <VIcon
                    :icon="item.icon"
                    size="20"
                    class="me-3"
                  />
                </template>
                <VListItemTitle class="text-body-2 text-medium-emphasis">
                  {{ item.label }}
                </VListItemTitle>
                <VListItemSubtitle class="text-body-1 font-weight-medium text-high-emphasis">
                  {{ item.value || 'N/A' }}
                </VListItemSubtitle>
              </VListItem>
            </VList>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Card 2: Ubicación -->
      <VCol
        cols="12"
        md="6"
      >
        <VCard>
          <VCardTitle class="d-flex align-center gap-2">
            <VIcon
              icon="ri-map-pin-line"
              size="20"
            />
            Ubicación
          </VCardTitle>
          <VCardText>
            <template v-if="hasCoordinates">
              <MapPicker
                :latitude="empresa.latitud"
                :longitude="empresa.longitud"
                :editable="false"
              />
              <div class="d-flex gap-6 mt-4">
                <div>
                  <span class="text-body-2 text-medium-emphasis">Latitud</span>
                  <p class="text-body-1 font-weight-medium mb-0">
                    {{ empresa.latitud }}
                  </p>
                </div>
                <div>
                  <span class="text-body-2 text-medium-emphasis">Longitud</span>
                  <p class="text-body-1 font-weight-medium mb-0">
                    {{ empresa.longitud }}
                  </p>
                </div>
              </div>
            </template>
            <VAlert
              v-else
              type="info"
              variant="tonal"
            >
              No hay coordenadas registradas para esta empresa.
            </VAlert>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Card 3: Información del Sistema -->
      <VCol
        cols="12"
        md="6"
      >
        <VCard>
          <VCardTitle class="d-flex align-center gap-2">
            <VIcon
              icon="ri-computer-line"
              size="20"
            />
            Información del Sistema
          </VCardTitle>
          <VCardText>
            <VList>
              <VListItem>
                <template #prepend>
                  <VIcon
                    icon="ri-calendar-check-line"
                    size="20"
                    class="me-3"
                  />
                </template>
                <VListItemTitle class="text-body-2 text-medium-emphasis">
                  Fecha de Creación
                </VListItemTitle>
                <VListItemSubtitle class="text-body-1 font-weight-medium text-high-emphasis">
                  {{ formatDate(empresa.created_at) }}
                </VListItemSubtitle>
              </VListItem>
              <VListItem>
                <template #prepend>
                  <VIcon
                    icon="ri-refresh-line"
                    size="20"
                    class="me-3"
                  />
                </template>
                <VListItemTitle class="text-body-2 text-medium-emphasis">
                  Última Actualización
                </VListItemTitle>
                <VListItemSubtitle class="text-body-1 font-weight-medium text-high-emphasis">
                  {{ formatDate(empresa.updated_at) }}
                </VListItemSubtitle>
              </VListItem>
            </VList>

            <VDivider class="my-4" />

            <div class="d-flex align-center justify-space-between">
              <div>
                <p class="text-body-1 font-weight-medium mb-0">
                  Estado de la Empresa
                </p>
                <span class="text-body-2 text-medium-emphasis">
                  {{ empresa.activo ? 'La empresa está activa en el sistema' : 'La empresa está inactiva' }}
                </span>
              </div>
              <VSwitch
                :model-value="empresa.activo"
                :loading="togglingActivo"
                color="success"
                hide-details
                @update:model-value="toggleActivo"
              />
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- Delete Confirm Dialog -->
    <ConfirmDialog
      v-model:isDialogVisible="isDeleteDialogVisible"
      confirmation-question="¿Estás seguro de eliminar esta empresa?"
      confirm-title="Empresa Eliminada"
      confirm-msg="La empresa ha sido eliminada exitosamente"
      cancel-title="Cancelado"
      cancel-msg="La eliminación ha sido cancelada"
      @confirm="onDeleteConfirm"
    />
  </div>
</template>
