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
const paisesActivos = ref([])
const { success, error } = useNotification()

const form = ref({
  razon_social: '',
  documento: '',
  telefono: '',
  correo: '',
  status: true,
  pais_id: null,
  direccion: '',
  longitud: null,
  latitud: null,
})

const rules = {
  required: v => !!v || 'Campo requerido',
  email: v => !v || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || 'Correo no válido',
}

const loadPaisesActivos = async () => {
  try {
    const response = await $api('/paises/activos')

    paisesActivos.value = response
  } catch (err) {
    console.error('Error al cargar países activos:', err)
  }
}

watch(() => form.value.pais_id, newPaisId => {
  if (newPaisId) {
    const pais = paisesActivos.value.find(p => p.id === newPaisId)
    if (pais?.latitud && pais?.longitud) {
      form.value.latitud = pais.latitud
      form.value.longitud = pais.longitud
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
    await $api('/empresas', { method: 'POST', body: form.value })
    success('Empresa creada exitosamente')
    setTimeout(() => router.push('/admin/empresas'), 1500)
  } catch (err) {
    error(err.data?.message || 'Error al crear la empresa')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadPaisesActivos()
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
        to="/admin/empresas"
      >
        <VIcon icon="ri-arrow-left-line" />
      </VBtn>

      <div>
        <h4 class="text-h4">
          Nueva Empresa
        </h4>
        <VBreadcrumbs
          :items="[
            { title: 'Empresas', to: '/admin/empresas' },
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
            icon="ri-building-line"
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
                v-model="form.razon_social"
                label="Razón Social *"
                :rules="[rules.required]"
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.documento"
                label="Documento *"
                :rules="[rules.required]"
              />
            </VCol>

            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model="form.telefono"
                label="Teléfono"
                prepend-inner-icon="ri-phone-line"
              />
            </VCol>

            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model="form.correo"
                label="Correo"
                prepend-inner-icon="ri-mail-line"
                :rules="[rules.email]"
              />
            </VCol>

            <VCol
              cols="12"
              md="4"
            >
              <VAutocomplete
                v-model="form.pais_id"
                :items="paisesActivos"
                item-title="nombre"
                item-value="id"
                label="País"
                clearable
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
          to="/admin/empresas"
          variant="outlined"
        >
          Cancelar
        </VBtn>
      </div>
    </VForm>
  </div>
</template>
