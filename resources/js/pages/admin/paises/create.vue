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
  formato_fecha: 'dd/mm/yyyy',
  formato_moneda: '1.234,56',
  impuesto_predeterminado: 0,
  separador_miles: '.',
  separador_decimales: ',',
  decimales_moneda: 2,
  activo: true,
})

const rules = {
  required: v => !!v || 'Campo requerido',
  iso2: v => (v && v.length === 2) || 'Debe tener 2 caracteres',
  iso3: v => (v && v.length === 3) || 'Debe tener 3 caracteres',
}

const continentes = ['América del Norte', 'América Central', 'América del Sur', 'El Caribe', 'Europa', 'Asia', 'África', 'Oceanía']

const updateCoordinates = ({ latitude, longitude }) => {
  form.value.latitud = latitude
  form.value.longitud = longitude
}

const save = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return

  loading.value = true
  try {
    await $api('/paises', { method: 'POST', body: form.value })
    success('País creado exitosamente')
    setTimeout(() => router.push('/admin/paises'), 1500)
  } catch (err) {
    error(err.data?.message || 'Error al crear el país')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center gap-4 mb-6">
      <VBtn
        icon
        variant="text"
        size="small"
        to="/admin/paises"
      >
        <VIcon icon="ri-arrow-left-line" />
      </VBtn>

      <div>
        <h4 class="text-h4">
          Nuevo País
        </h4>
        <VBreadcrumbs
          :items="[
            { title: 'Países', to: '/admin/paises' },
            { title: 'Nuevo', disabled: true },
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
            icon="ri-global-line"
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
              md="3"
            >
              <VTextField
                v-model="form.codigo_iso2"
                label="Código ISO2 *"
                maxlength="2"
                :rules="[rules.required, rules.iso2]"
                @input="form.codigo_iso2 = form.codigo_iso2.toUpperCase()"
              />
            </VCol>

            <VCol
              cols="12"
              md="3"
            >
              <VTextField
                v-model="form.codigo_iso3"
                label="Código ISO3 *"
                maxlength="3"
                :rules="[rules.required, rules.iso3]"
                @input="form.codigo_iso3 = form.codigo_iso3.toUpperCase()"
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

      <!-- Card 2 - Ubicación Geográfica -->
      <VCard class="mb-6">
        <VCardTitle class="d-flex align-center gap-2">
          <VIcon
            icon="ri-map-pin-line"
            size="20"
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
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.zona_horaria"
                label="Zona Horaria"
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

      <!-- Card 3 - Configuración Regional -->
      <VCard class="mb-6">
        <VCardTitle class="d-flex align-center gap-2">
          <VIcon
            icon="ri-settings-3-line"
            size="20"
          />
          Configuración Regional
        </VCardTitle>

        <VCardText>
          <VRow>
            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.formato_fecha"
                :items="['dd/mm/yyyy', 'mm/dd/yyyy', 'yyyy-mm-dd']"
                label="Formato de Fecha"
              />
            </VCol>

            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.formato_moneda"
                :items="['1.234,56', '1,234.56']"
                label="Formato de Moneda"
              />
            </VCol>

            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model.number="form.impuesto_predeterminado"
                label="Impuesto Predeterminado"
                type="number"
                suffix="%"
                min="0"
                max="100"
              />
            </VCol>

            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.separador_miles"
                :items="['.', ',']"
                label="Separador de Miles"
              />
            </VCol>

            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.separador_decimales"
                :items="[',', '.']"
                label="Separador de Decimales"
              />
            </VCol>

            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.decimales_moneda"
                :items="[0, 1, 2, 3]"
                label="Decimales de Moneda"
              />
            </VCol>
          </VRow>
        </VCardText>
      </VCard>

      <!-- Card 4 - Estado -->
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
            v-model="form.activo"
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
          to="/admin/paises"
          variant="outlined"
        >
          Cancelar
        </VBtn>
      </div>
    </VForm>
  </div>
</template>
