<script setup>
import { $api } from '@/utils/api'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const router = useRouter()
const loading = ref(false)
const formRef = ref(null)
const empresasActivas = ref([])
const sucursalesOptions = ref([])
const rolesOptions = ref([])
const generatedPassword = ref('')
const { success, error } = useNotification()

const form = ref({
  name: '',
  username: '',
  email: '',
  phone: '',
  empresa_id: null,
  sucursal_id: null,
  status: true,
  roles: [],
})

const rules = {
  required: v => !!v || 'Campo requerido',
  email: v => !v || /^\S+@\S+\.\S+$/.test(v) || 'Email no válido',
}

// Generar username automáticamente al escribir el nombre
watch(() => form.value.name, async (newName) => {
  if (newName && newName.trim().length > 2) {
    try {
      const response = await $api('/users/generate-username', {
        method: 'POST',
        body: { name: newName },
      })
      form.value.username = response.username
    } catch (err) {
      console.error('Error generating username:', err)
    }
  }
})

// Cargar sucursales cuando cambia la empresa
watch(() => form.value.empresa_id, async (newEmpresaId) => {
  form.value.sucursal_id = null
  sucursalesOptions.value = []
  
  if (newEmpresaId) {
    try {
      const data = await $api('/sucursales', {
        params: { empresa_id: newEmpresaId, per_page: 100 },
      })
      sucursalesOptions.value = data.data.map(s => ({
        title: s.nombre,
        value: s.id,
      }))
    } catch (err) {
      console.error('Error loading sucursales:', err)
    }
  }
})

const loadEmpresasActivas = async () => {
  try {
    empresasActivas.value = await $api('/empresas/activas')
  } catch (err) {
    console.error('Error al cargar empresas activas:', err)
  }
}

const loadRoles = async () => {
  try {
    // Aquí deberías tener un endpoint para obtener roles
    // Por ahora lo dejamos vacío
    rolesOptions.value = [
      { title: 'Administrador', value: 'Administrador' },
      { title: 'Usuario', value: 'Usuario' },
    ]
  } catch (err) {
    console.error('Error al cargar roles:', err)
  }
}

const save = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return

  loading.value = true
  try {
    const response = await $api('/users', { method: 'POST', body: form.value })
    generatedPassword.value = response.password
    
    success('Usuario creado exitosamente')
    
    // Mostrar contraseña generada
    if (response.password) {
      setTimeout(() => {
        alert(`Contraseña generada: ${response.password}\n\nPor favor, guárdela en un lugar seguro.`)
      }, 500)
    }
    
    setTimeout(() => router.push('/admin/users'), 2000)
  } catch (err) {
    error(err.data?.message || 'Error al crear el usuario')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadEmpresasActivas()
  loadRoles()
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
        to="/admin/users"
      >
        <VIcon icon="ri-arrow-left-line" />
      </VBtn>

      <div>
        <h4 class="text-h4">
          Nuevo Usuario
        </h4>
        <VBreadcrumbs
          :items="[
            { title: 'Usuarios', to: '/admin/users' },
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
      <!-- Card 1 - Información Personal -->
      <VCard class="mb-6">
        <VCardTitle class="d-flex align-center gap-2">
          <VIcon
            icon="ri-user-line"
            size="20"
          />
          Información Personal
        </VCardTitle>

        <VCardText>
          <VRow>
            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.name"
                label="Nombre Completo *"
                :rules="[rules.required]"
                prepend-inner-icon="ri-user-line"
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.username"
                label="Usuario *"
                :rules="[rules.required]"
                prepend-inner-icon="ri-at-line"
                hint="Se genera automáticamente al escribir el nombre"
                persistent-hint
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.email"
                label="Email *"
                type="email"
                :rules="[rules.required, rules.email]"
                prepend-inner-icon="ri-mail-line"
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VTextField
                v-model="form.phone"
                label="Teléfono / WhatsApp"
                prepend-inner-icon="ri-phone-line"
                hint="Para enviar credenciales por WhatsApp"
                persistent-hint
              />
            </VCol>
          </VRow>
        </VCardText>
      </VCard>

      <!-- Card 2 - Asignación -->
      <VCard class="mb-6">
        <VCardTitle class="d-flex align-center gap-2">
          <VIcon
            icon="ri-building-line"
            size="20"
          />
          Asignación
        </VCardTitle>

        <VCardText>
          <VRow>
            <VCol
              cols="12"
              md="6"
            >
              <VAutocomplete
                v-model="form.empresa_id"
                :items="empresasActivas"
                item-title="razon_social"
                item-value="id"
                label="Empresa"
                prepend-inner-icon="ri-building-line"
                clearable
              />
            </VCol>

            <VCol
              cols="12"
              md="6"
            >
              <VAutocomplete
                v-model="form.sucursal_id"
                :items="sucursalesOptions"
                label="Sucursal"
                prepend-inner-icon="ri-store-2-line"
                :disabled="!form.empresa_id"
                clearable
              />
            </VCol>

            <VCol cols="12">
              <VAutocomplete
                v-model="form.roles"
                :items="rolesOptions"
                label="Roles"
                prepend-inner-icon="ri-shield-user-line"
                multiple
                chips
                closable-chips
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

      <!-- Alert Info -->
      <VAlert
        type="info"
        variant="tonal"
        class="mb-6"
      >
        <VAlertTitle>Información Importante</VAlertTitle>
        Se generará una contraseña automática que será enviada al usuario por WhatsApp (si proporcionó número de teléfono).
      </VAlert>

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
          to="/admin/users"
          variant="outlined"
        >
          Cancelar
        </VBtn>
      </div>
    </VForm>
  </div>
</template>
