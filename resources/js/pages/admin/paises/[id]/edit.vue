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

const formRef = ref(null)
const loading = ref(false)
const saving = ref(false)
const { success, error } = useNotification()

const form = ref({
  nombre: '',
  codigo_iso2: '',
  codigo_iso3: '',
  codigo_telefonico: '',
  moneda_principal: '',
  idioma_principal: '',
  continente: '',
  latitud: null,
  longitud: null,
  zona_horaria: '',
  formato_fecha: '',
  formato_moneda: '',
  impuesto_predeterminado: null,
  separador_miles: '',
  separador_decimales: '',
  decimales_moneda: null,
  activo: true,
})

const continentes = ['América del Norte', 'América Central', 'América del Sur', 'El Caribe', 'Europa', 'Asia', 'África', 'Oceanía']

const rules = {
  required: v => !!v || 'Campo requerido',
  iso2: v => (v && v.length === 2) || 'Debe tener 2 caracteres',
  iso3: v => (v && v.length === 3) || 'Debe tener 3 caracteres',
}

const flagEmoji = computed(() => {
  const code = form.value.codigo_iso2
  if (!code || code.length !== 2) return ''

  return String.fromCodePoint(...[...code.toUpperCase()].map(c => c.charCodeAt() + 127397))
})

const updateCoordinates = ({ latitude, longitude }) => {
  form.value.latitud = latitude
  form.value.longitud = longitude
}

const fetchPais = async () => {
  loading.value = true
  try {
    const data = await $api(`/paises/${route.params.id}`)

    form.value = {
      nombre: data.nombre ?? '',
      codigo_iso2: data.codigo_iso2 ?? '',
      codigo_iso3: data.codigo_iso3 ?? '',
      codigo_telefonico: data.codigo_telefonico ?? '',
      moneda_principal: data.moneda_principal ?? '',
      idioma_principal: data.idioma_principal ?? '',
      continente: data.continente ?? '',
      latitud: data.latitud,
      longitud: data.longitud,
      zona_horaria: data.zona_horaria ?? '',
      formato_fecha: data.formato_fecha ?? '',
      formato_moneda: data.formato_moneda ?? '',
      impuesto_predeterminado: data.impuesto_predeterminado,
      separador_miles: data.separador_miles ?? '',
      separador_decimales: data.separador_decimales ?? '',
      decimales_moneda: data.decimales_moneda,
      activo: data.activo ?? true,
    }
  } catch (err) {
    error('Error al cargar el país')
  } finally {
    loading.value = false
  }
}

const save = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return

  saving.value = true
  try {
    await $api(`/paises/${route.params.id}`, { method: 'PUT', body: form.value })
    success('País actualizado correctamente')
    setTimeout(() => router.push('/admin/paises'), 1000)
  } catch (err) {
    error('Error al actualizar el país')
  } finally {
    saving.value = false
  }
}

onMounted(fetchPais)
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center justify-space-between flex-wrap mb-6">
      <div class="d-flex align-center gap-4">
        <VBtn
          icon
          variant="text"
          @click="router.push('/admin/paises')"
        >
          <VIcon icon="ri-arrow-left-line" />
        </VBtn>
        <div>
          <h4 class="text-h4">
            {{ flagEmoji }} Editar País{{ form.nombre ? `: ${form.nombre}` : '' }}
          </h4>
        </div>
      </div>
      <VChip
        v-if="!loading"
        :color="form.activo ? 'success' : 'error'"
        variant="tonal"
      >
        {{ form.activo ? 'Activo' : 'Inactivo' }}
      </VChip>
    </div>

    <!-- Loading Skeleton -->
    <VRow v-if="loading">
      <VCol
        v-for="n in 4"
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
                    prepend-inner-icon="ri-earth-line"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <VTextField
                    v-model="form.codigo_iso2"
                    label="Código ISO2 *"
                    :rules="[rules.required, rules.iso2]"
                    maxlength="2"
                    counter
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="3"
                >
                  <VTextField
                    v-model="form.codigo_iso3"
                    label="Código ISO3 *"
                    :rules="[rules.required, rules.iso3]"
                    maxlength="3"
                    counter
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VTextField
                    v-model="form.codigo_telefonico"
                    label="Código Telefónico"
                    prepend-inner-icon="ri-phone-line"
                    placeholder="+00"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VTextField
                    v-model="form.moneda_principal"
                    label="Moneda Principal"
                    prepend-inner-icon="ri-money-dollar-circle-line"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VTextField
                    v-model="form.idioma_principal"
                    label="Idioma Principal"
                    prepend-inner-icon="ri-translate-2"
                  />
                </VCol>
              </VRow>
            </VCardText>
          </VCard>
        </VCol>

        <!-- Card 2: Ubicación Geográfica -->
        <VCol cols="12">
          <VCard>
            <VCardTitle>
              <VIcon
                icon="ri-map-pin-line"
                class="me-2"
              />
              Ubicación Geográfica
            </VCardTitle>
            <VCardText>
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VSelect
                    v-model="form.continente"
                    :items="continentes"
                    label="Continente"
                    prepend-inner-icon="ri-global-line"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="form.zona_horaria"
                    label="Zona Horaria"
                    prepend-inner-icon="ri-time-line"
                    placeholder="America/New_York"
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

        <!-- Card 3: Configuración Regional -->
        <VCol cols="12">
          <VCard>
            <VCardTitle>
              <VIcon
                icon="ri-settings-3-line"
                class="me-2"
              />
              Configuración Regional
            </VCardTitle>
            <VCardText>
              <VRow>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="form.formato_fecha"
                    label="Formato de Fecha"
                    placeholder="DD/MM/YYYY"
                    prepend-inner-icon="ri-calendar-line"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="6"
                >
                  <VTextField
                    v-model="form.formato_moneda"
                    label="Formato de Moneda"
                    placeholder="$1,000.00"
                    prepend-inner-icon="ri-money-dollar-circle-line"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VTextField
                    v-model.number="form.impuesto_predeterminado"
                    label="Impuesto Predeterminado (%)"
                    type="number"
                    step="0.01"
                    prepend-inner-icon="ri-percent-line"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VTextField
                    v-model="form.separador_miles"
                    label="Separador de Miles"
                    placeholder=","
                    maxlength="1"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VTextField
                    v-model="form.separador_decimales"
                    label="Separador de Decimales"
                    placeholder="."
                    maxlength="1"
                  />
                </VCol>
                <VCol
                  cols="12"
                  md="4"
                >
                  <VTextField
                    v-model.number="form.decimales_moneda"
                    label="Decimales de Moneda"
                    type="number"
                    min="0"
                    max="4"
                  />
                </VCol>
              </VRow>
            </VCardText>
          </VCard>
        </VCol>

        <!-- Card 4: Estado -->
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
                v-model="form.activo"
                :label="form.activo ? 'Activo' : 'Inactivo'"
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
            @click="router.push('/admin/paises')"
          >
            Cancelar
          </VBtn>
        </VCol>
      </VRow>
    </VForm>
  </div>
</template>
