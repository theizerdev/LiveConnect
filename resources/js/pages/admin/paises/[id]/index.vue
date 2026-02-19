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
const pais = ref(null)
const togglingActivo = ref(false)
const isDeleteDialogVisible = ref(false)

const flagEmoji = computed(() => {
  if (!pais.value?.codigo_iso2) return ''

  return String.fromCodePoint(...[...pais.value.codigo_iso2.toUpperCase()].map(c => c.charCodeAt() + 127397))
})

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
  return pais.value?.latitud != null && pais.value?.longitud != null
})

const fetchPais = async () => {
  loading.value = true
  try {
    pais.value = await $api(`/paises/${route.params.id}`)
  } catch (err) {
    console.error(err)
    error('Error al cargar el país')
  } finally {
    loading.value = false
  }
}

const toggleActivo = async () => {
  togglingActivo.value = true
  try {
    const data = await $api(`/paises/${pais.value.id}/toggle-activo`, { method: 'PATCH' })

    pais.value.activo = data.activo ?? !pais.value.activo
    success(`País ${pais.value.activo ? 'activado' : 'desactivado'} exitosamente`)
  } catch (err) {
    console.error(err)
    pais.value.activo = !pais.value.activo
    error('Error al cambiar el estado')
  } finally {
    togglingActivo.value = false
  }
}

const onDeleteConfirm = async confirmed => {
  if (!confirmed) return

  try {
    await $api(`/paises/${pais.value.id}`, { method: 'DELETE' })
    router.push('/admin/paises')
  } catch (err) {
    console.error(err)
    error('Error al eliminar el país')
  }
}

const generalInfo = computed(() => {
  if (!pais.value) return []

  return [
    { label: 'Nombre', value: pais.value.nombre, icon: 'ri-earth-line' },
    { label: 'Código ISO2', value: pais.value.codigo_iso2, icon: 'ri-hashtag' },
    { label: 'Código ISO3', value: pais.value.codigo_iso3, icon: 'ri-hashtag' },
    { label: 'Código Telefónico', value: pais.value.codigo_telefonico, icon: 'ri-phone-line' },
    { label: 'Moneda', value: pais.value.moneda_principal, icon: 'ri-money-dollar-circle-line' },
    { label: 'Idioma', value: pais.value.idioma_principal, icon: 'ri-translate-2' },
    { label: 'Continente', value: pais.value.continente, icon: 'ri-map-2-line' },
    { label: 'Zona Horaria', value: pais.value.zona_horaria, icon: 'ri-time-line' },
  ]
})

const regionalConfig = computed(() => {
  if (!pais.value) return []

  return [
    { label: 'Formato de Fecha', value: pais.value.formato_fecha, icon: 'ri-calendar-line' },
    { label: 'Formato de Moneda', value: pais.value.formato_moneda, icon: 'ri-money-dollar-circle-line' },
    { label: 'Impuesto Predeterminado', value: pais.value.impuesto_predeterminado != null ? `${pais.value.impuesto_predeterminado}%` : null, icon: 'ri-percent-line' },
    { label: 'Separador de Miles', value: pais.value.separador_miles, icon: 'ri-separator' },
    { label: 'Separador de Decimales', value: pais.value.separador_decimales, icon: 'ri-separator' },
    { label: 'Decimales de Moneda', value: pais.value.decimales_moneda, icon: 'ri-numbers-line' },
  ]
})

onMounted(fetchPais)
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
        v-for="n in 4"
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
  <div v-else-if="pais">
    <!-- Header -->
    <VCard class="mb-6">
      <VCardText class="d-flex align-center flex-wrap gap-4">
        <div class="d-flex align-center gap-3 flex-grow-1">
          <span class="text-h3">{{ flagEmoji }}</span>
          <div>
            <h4 class="text-h4 font-weight-bold">
              {{ pais.nombre }}
            </h4>
            <span class="text-body-2 text-medium-emphasis">{{ pais.codigo_iso2 }} · {{ pais.codigo_iso3 }}</span>
          </div>
          <VChip
            :color="pais.activo ? 'success' : 'error'"
            size="small"
            class="ms-2"
          >
            {{ pais.activo ? 'Activo' : 'Inactivo' }}
          </VChip>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <VBtn
            color="primary"
            prepend-icon="ri-edit-line"
            :to="`/admin/paises/${pais.id}/edit`"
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
            to="/admin/paises"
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
                :latitude="pais.latitud"
                :longitude="pais.longitud"
                :editable="false"
              />
              <div class="d-flex gap-6 mt-4">
                <div>
                  <span class="text-body-2 text-medium-emphasis">Latitud</span>
                  <p class="text-body-1 font-weight-medium mb-0">
                    {{ pais.latitud }}
                  </p>
                </div>
                <div>
                  <span class="text-body-2 text-medium-emphasis">Longitud</span>
                  <p class="text-body-1 font-weight-medium mb-0">
                    {{ pais.longitud }}
                  </p>
                </div>
              </div>
            </template>
            <VAlert
              v-else
              type="info"
              variant="tonal"
            >
              No hay coordenadas registradas para este país.
            </VAlert>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Card 3: Configuración Regional -->
      <VCol
        cols="12"
        md="6"
      >
        <VCard>
          <VCardTitle class="d-flex align-center gap-2">
            <VIcon
              icon="ri-settings-3-line"
              size="20"
            />
            Configuración Regional
          </VCardTitle>
          <VCardText class="pa-0">
            <VList>
              <VListItem
                v-for="item in regionalConfig"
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
                  {{ item.value ?? 'N/A' }}
                </VListItemSubtitle>
              </VListItem>
            </VList>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Card 4: Información del Sistema -->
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
                  {{ formatDate(pais.created_at) }}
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
                  {{ formatDate(pais.updated_at) }}
                </VListItemSubtitle>
              </VListItem>
            </VList>

            <VDivider class="my-4" />

            <div class="d-flex align-center justify-space-between">
              <div>
                <p class="text-body-1 font-weight-medium mb-0">
                  Estado del País
                </p>
                <span class="text-body-2 text-medium-emphasis">
                  {{ pais.activo ? 'El país está activo en el sistema' : 'El país está inactivo' }}
                </span>
              </div>
              <VSwitch
                :model-value="pais.activo"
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
      confirmation-question="¿Estás seguro de eliminar este país?"
      confirm-title="País Eliminado"
      confirm-msg="El país ha sido eliminado exitosamente"
      cancel-title="Cancelado"
      cancel-msg="La eliminación ha sido cancelada"
      @confirm="onDeleteConfirm"
    />
  </div>
</template>
