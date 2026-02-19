<script setup>
import { $api } from '@/utils/api'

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
const sucursalesOptions = ref([])
const rolesOptions = ref([])
const originalUsername = ref('')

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
  if (newName && newName.trim().length > 2 && form.value.username === originalUsername.value) {
    try {
      const response = await $api('/users/generate-username', {
        method: 'POST',
        body: { name: newName, user_id: route.params.id },
      })
      form.value.username = response.username
    } catch (err) {
      console.error('Error generating username:', err)
    }
  }
})

// Cargar sucursales cuando cambia la empresa
watch(() => form.value.empresa_id, async (newEmpresaId) => {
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
  } else {
    form.value.sucursal_id = null
    sucursalesOptions.value = []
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
    rolesOptions.value = [
      { title: 'Administrador', value: 'Administrador' },
      { title: 'Usuario', value: 'Usuario' },
    ]
  } catch (err) {
    console.error('Error al cargar roles:', err)
  }
}

const fetchUser = async () => {
  loading.value = true
  try {
    const data = await $api(`/users/${route.params.id}`)

    form.value = {
      name: data.name ?? '',
      username: data.username ?? '',
      email: data.email ?? '',
      phone: data.phone ?? '',
      empresa_id: data.empresa_id ?? null,
      sucursal_id: data.sucursal_id ?? null,
      status: data.status ?? true,
      roles: data.roles?.map(r => r.name) ?? [],
    }
    
    originalUsername.value = data.username ?? ''

    // Cargar sucursales si tiene empresa
    if (data.empresa_id) {
      const sucursales = await $api('/sucursales', {
        params: { empresa_id: data.empresa_id, per_page: 100 },
      })
      sucursalesOptions.value = sucursales.data.map(s => ({
        title: s.nombre,
        value: s.id,
      }))
    }
  } catch (err) {
    error('Error al cargar el usuario')
  } finally {
    loading.value = false
  }
}

const save = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return

  saving.value = true
  try {
    await $api(`/users/${route.params.id}`, { method: 'PUT', body: form.value })
    success('Usuario actualizado correctamente')
    setTimeout(() => router.push('/admin/users'), 1000)
  } catch (err) {
    error(err.data?.message || 'Error al actualizar el usuario')
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  await Promise.all([fetchUser(), loadEmpresasActivas(), loadRoles()])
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
          @click="router.push('/admin/users')"
        >
          <VIcon icon="ri-arrow-left-line" />
        </VBtn>
        <div>
          <h4 class="text-h4">
            Editar Usuario{{ form.name ? `: ${form.name}` : '' }}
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
        <!-- Card 1: Información Personal -->
        <VCol cols="12">
          <VCard>
            <VCardTitle>
              <VIcon
                icon="ri-user-line"
                class="me-2"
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
                  />
                </VCol>
              </VRow>
            </VCardText>
          </VCard>
        </VCol>

        <!-- Card 2: Asignación -->
        <VCol cols="12">
          <VCard>
            <VCardTitle>
              <VIcon
                icon="ri-building-line"
                class="me-2"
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
            @click="router.push('/admin/users')"
          >
            Cancelar
          </VBtn>
        </VCol>
      </VRow>
    </VForm>
  </div>
</template>
