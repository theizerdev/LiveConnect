<script setup>
import { $api } from '@/utils/api'
import MapPicker from '@/components/paises/MapPicker.vue'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const router = useRouter()
const loading = ref(false)
const formRef = ref(null)
const empresasActivas = ref([])
const { success, error } = useNotification()

const form = ref({
  nombre: '',
  empresa_id: null,
  telefono: '',
  encargado: '',
  direccion: '',
  longitud: null,
  latitud: null,
  status: true,
})

const rules = {
  required: v => !!v || 'Campo requerido',
}

const loadEmpresasActivas = async () => {
  try {
    empresasActivas.value = await $api('/empresas/activas')
  } catch (err) {
    console.error('Error al cargar empresas activas:', err)
  }
}

watch(() => form.value.empresa_id, newEmpresaId => {
  if (newEmpresaId) {
    const empresa = empresasActivas.value.find(e => e.id === newEmpresaId)
    if (empresa?.latitud && empresa?.longitud) {
      form.value.latitud = empresa.latitud
      form.value.longitud = empresa.longitud
    }
  }
})

const updateCoordinates = ({ latitude, longitude }) => {
  form.value.latitud = latitude
  form.value.longitud = longitude
}

const updateAddress = (address) => {
  form.value.direccion = address
}

const save = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return

  loading.value = true
  try {
    await $api('/sucursales', { method: 'POST', body: form.value })
    success('Sucursal creada exitosamente')
    setTimeout(() => router.push('/admin/sucursales'), 1500)
  } catch (err) {
    error(err.data?.message || 'Error al crear la sucursal')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadEmpresasActivas()
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center gap-4 mb-6">
      <VBtn
        icon
        variant="text"
        size="small"
        to="/admin/sucursales"
      >
        <VIcon icon="ri-arrow-left-line" />
      </VBtn>

      <div>
        <h4 class="text-h4">
          Nueva Sucursal
        </h4>
        <VBreadcrumbs
          :items="[
            { title: 'Sucursales', to: '/admin/sucursales' },
            { title: 'Nueva', disabled: true },
          ]"
          class="pa-0"
        />
      </div>
    </div>

    <VForm
      ref="formRef"
      @submit.prevent="save"
    >
      <!-- Card 1 - Información General -->
      <VCard class="mb-6">
        <VCardTitle class="d-flex align-center gap-2">
          <VIcon
            icon="ri-store-2-line"
            size="20"
          />
          Información General
        </VCardTitle>

        <VCardText>
          <VRow>
            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.nombre"
                label="Nombre *"
                :rules="[rules.required]"
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VAutocomplete
                v-model="form.empresa_id"
                :items="empresasActivas"
                item-title="razon_social"
                item-value="id"
                label="Empresa *"
                :rules="[rules.required]"
                clearable
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.encargado"
                label="Encargado"
                prepend-inner-icon="ri-user-line"
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.telefono"
                label="Teléfono"
                prepend-inner-icon="ri-phone-line"
              />
            </VCol>
          </VRow>
        </VCardText>
      </VCard>

      <!-- Card 2 - Ubicación -->
      <VCard class="mb-6">
        <VCardTitle class="d-flex align-center gap-2">
          <VIcon
            icon="ri-map-pin-line"
            size="20"
          />
          Ubicación
        </VCardTitle>

        <VCardText>
          <VRow>
            <VCol cols="12">
              <VTextarea
                v-model="form.direccion"
                label="Dirección"
                rows="2"
              />
            </VCol>

            <VCol cols="12">
              <p class="text-subtitle-2 mb-2">
                Ubicación (haz clic en el mapa)
              </p>
              <MapPicker
                :latitude="form.latitud"
                :longitude="form.longitud"
                :editable="true"
                @update:coordinates="updateCoordinates"
                @update:address="updateAddress"
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model.number="form.latitud"
                label="Latitud"
                type="number"
                step="any"
                readonly
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model.number="form.longitud"
                label="Longitud"
                type="number"
                step="any"
                readonly
              />
            </VCol>
          </VRow>
        </VCardText>
      </VCard>

      <!-- Card 3 - Estado -->
      <VCard class="mb-6">
        <VCardTitle class="d-flex align-center gap-2">
          <VIcon
            icon="ri-toggle-line"
            size="20"
          />
          Estado
        </VCardTitle>

        <VCardText>
          <VSwitch
            v-model="form.status"
            label="Activo"
            color="success"
          />
        </VCardText>
      </VCard>

      <!-- Action Buttons -->
      <div class="d-flex gap-4">
        <VBtn
          type="submit"
          color="primary"
          :loading="loading"
        >
          Guardar
        </VBtn>

        <VBtn
          to="/admin/sucursales"
          variant="outlined"
        >
          Cancelar
        </VBtn>
      </div>
    </VForm>
  </div>
</template>
