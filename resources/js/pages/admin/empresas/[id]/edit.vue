<script setup>
import { $api } from '@/utils/api'
import MapPicker from '@/components/paises/MapPicker.vue'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const route = useRoute()
const router = useRouter()
const { success, error } = useNotification()

const formRef = ref(null)
const loading = ref(false)
const saving = ref(false)
const paisesActivos = ref([])
const originalPaisId = ref(null)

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
  email: v => !v || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || 'Correo inválido',
}

const updateCoordinates = ({ latitude, longitude }) => {
  form.value.latitud = latitude
  form.value.longitud = longitude
}

const updateAddress = (address) => {
  form.value.direccion = address
}

watch(() => form.value.pais_id, newPaisId => {
  if (newPaisId && newPaisId !== originalPaisId.value) {
    const pais = paisesActivos.value.find(p => p.id === newPaisId)
    if (pais) {
      if (pais.latitud != null) form.value.latitud = pais.latitud
      if (pais.longitud != null) form.value.longitud = pais.longitud
    }
  }
})

const fetchPaisesActivos = async () => {
  try {
    const data = await $api('/paises/activos')
    paisesActivos.value = data
  } catch (err) {
    error('Error al cargar los países')
  }
}

const fetchEmpresa = async () => {
  loading.value = true
  try {
    const data = await $api(`/empresas/${route.params.id}`)

    form.value = {
      razon_social: data.razon_social ?? '',
      documento: data.documento ?? '',
      telefono: data.telefono ?? '',
      correo: data.correo ?? '',
      status: data.status ?? true,
      pais_id: data.pais_id ?? null,
      direccion: data.direccion ?? '',
      longitud: data.longitud ?? null,
      latitud: data.latitud ?? null,
    }
    originalPaisId.value = data.pais_id ?? null
  } catch (err) {
    error('Error al cargar la empresa')
  } finally {
    loading.value = false
  }
}

const save = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return

  saving.value = true
  try {
    await $api(`/empresas/${route.params.id}`, { method: 'PUT', body: form.value })
    success('Empresa actualizada correctamente')
    setTimeout(() => router.push('/admin/empresas'), 1000)
  } catch (err) {
    error('Error al actualizar la empresa')
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  await Promise.all([fetchEmpresa(), fetchPaisesActivos()])
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center justify-space-between flex-wrap mb-6">
      <div class="d-flex align-center gap-4">
        <VBtn
          icon
          variant="text"
          @click="router.push('/admin/empresas')"
        >
          <VIcon icon="ri-arrow-left-line" />
        </VBtn>
        <div>
          <h4 class="text-h4">
            Editar Empresa{{ form.razon_social ? `: ${form.razon_social}` : '' }}
          </h4>
        </div>
      </div>
      <VChip
        v-if="!loading"
        :color="form.status ? 'success' : 'error'"
        variant="tonal"
      >
        {{ form.status ? 'Activo' : 'Inactivo' }}
      </VChip>
    </div>

    <!-- Loading Skeleton -->
    <VRow v-if="loading">
      <VCol
        v-for="n in 3"
        :key="n"
        cols="12"
      >
        <VSkeletonLoader type="card" />
      </VCol>
    </VRow>

    <!-- Form -->
    <VForm
      v-else
      ref="formRef"
      @submit.prevent="save"
    >
      <VRow>
        <!-- Card 1: Información General -->
        <VCol cols="12">
          <VCard>
            <VCardTitle>
              <VIcon
                icon="ri-information-line"
                class="me-2"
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
                    prepend-inner-icon="ri-building-line"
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
                    prepend-inner-icon="ri-file-text-line"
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
                    :rules="[rules.email]"
                    prepend-inner-icon="ri-mail-line"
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
                    label="País *"
                    :rules="[rules.required]"
                    prepend-inner-icon="ri-earth-line"
                  />
                </VCol>
              </VRow>
            </VCardText>
          </VCard>
        </VCol>

        <!-- Card 2: Ubicación -->
        <VCol cols="12">
          <VCard>
            <VCardTitle>
              <VIcon
                icon="ri-map-pin-line"
                class="me-2"
              />
              Ubicación
            </VCardTitle>
            <VCardText>
              <VRow>
                <VCol cols="12">
                  <VTextarea
                    v-model="form.direccion"
                    label="Dirección"
                    prepend-inner-icon="ri-map-pin-2-line"
                    rows="3"
                  />
                </VCol>
                <VCol cols="12">
                  <p class="text-subtitle-2 mb-2">
                    Ubicación en el mapa (haz clic para seleccionar)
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
                    prepend-inner-icon="ri-compass-3-line"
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
                    prepend-inner-icon="ri-compass-3-line"
                  />
                </VCol>
              </VRow>
            </VCardText>
          </VCard>
        </VCol>

        <!-- Card 3: Estado -->
        <VCol cols="12">
          <VCard>
            <VCardTitle>
              <VIcon
                icon="ri-toggle-line"
                class="me-2"
              />
              Estado
            </VCardTitle>
            <VCardText>
              <VSwitch
                v-model="form.status"
                :label="form.status ? 'Activo' : 'Inactivo'"
                color="success"
                inset
              />
            </VCardText>
          </VCard>
        </VCol>

        <!-- Action Buttons -->
        <VCol
          cols="12"
          class="d-flex gap-4"
        >
          <VBtn
            type="submit"
            color="primary"
            :loading="saving"
            prepend-icon="ri-save-line"
          >
            Actualizar
          </VBtn>
          <VBtn
            variant="outlined"
            @click="router.push('/admin/empresas')"
          >
            Cancelar
          </VBtn>
        </VCol>
      </VRow>
    </VForm>
  </div>
</template>
