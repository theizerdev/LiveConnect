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
const empresasActivas = ref([])
const originalEmpresaId = ref(null)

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

const updateCoordinates = ({ latitude, longitude }) => {
  form.value.latitud = latitude
  form.value.longitud = longitude
}

const updateAddress = (address) => {
  form.value.direccion = address
}

watch(() => form.value.empresa_id, newEmpresaId => {
  if (newEmpresaId && newEmpresaId !== originalEmpresaId.value) {
    const empresa = empresasActivas.value.find(e => e.id === newEmpresaId)
    if (empresa) {
      if (empresa.latitud != null) form.value.latitud = empresa.latitud
      if (empresa.longitud != null) form.value.longitud = empresa.longitud
    }
  }
})

const fetchEmpresasActivas = async () => {
  try {
    empresasActivas.value = await $api('/empresas/activas')
  } catch (err) {
    error('Error al cargar las empresas')
  }
}

const fetchSucursal = async () => {
  loading.value = true
  try {
    const data = await $api(`/sucursales/${route.params.id}`)

    form.value = {
      nombre: data.nombre ?? '',
      empresa_id: data.empresa_id ?? null,
      telefono: data.telefono ?? '',
      encargado: data.encargado ?? '',
      direccion: data.direccion ?? '',
      longitud: data.longitud ?? null,
      latitud: data.latitud ?? null,
      status: data.status ?? true,
    }
    originalEmpresaId.value = data.empresa_id ?? null
  } catch (err) {
    error('Error al cargar la sucursal')
  } finally {
    loading.value = false
  }
}

const save = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return

  saving.value = true
  try {
    await $api(`/sucursales/${route.params.id}`, { method: 'PUT', body: form.value })
    success('Sucursal actualizada correctamente')
    setTimeout(() => router.push('/admin/sucursales'), 1000)
  } catch (err) {
    error('Error al actualizar la sucursal')
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  await Promise.all([fetchSucursal(), fetchEmpresasActivas()])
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
          @click="router.push('/admin/sucursales')"
        >
          <VIcon icon="ri-arrow-left-line" />
        </VBtn>
        <div>
          <h4 class="text-h4">
            Editar Sucursal{{ form.nombre ? `: ${form.nombre}` : '' }}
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
                    v-model="form.nombre"
                    label="Nombre *"
                    :rules="[rules.required]"
                    prepend-inner-icon="ri-store-2-line"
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
                    prepend-inner-icon="ri-building-line"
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
            @click="router.push('/admin/sucursales')"
          >
            Cancelar
          </VBtn>
        </VCol>
      </VRow>
    </VForm>
  </div>
</template>
