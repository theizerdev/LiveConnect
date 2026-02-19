<script setup>
import { $api } from '@/utils/api'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const route = useRoute()
const router = useRouter()
const loading = ref(false)
const loadingData = ref(false)
const loadingPermissions = ref(false)
const formRef = ref(null)
const { success, error } = useNotification()

const form = ref({
  name: '',
  permissions: [],
})

const permissionsStructure = ref({})
const isSystemRole = ref(false)
const activeTab = ref(null)
const selectAll = ref(false)

const rules = {
  required: v => !!v || 'Campo requerido',
}

const totalSelected = computed(() => form.value.permissions.length)

const totalPermissions = computed(() => {
  let total = 0
  Object.values(permissionsStructure.value).forEach(sector => {
    Object.values(sector.modules).forEach(module => {
      total += module.permissions.length
    })
  })
  return total
})

const getSectorStats = (sector) => {
  let total = 0
  let selected = 0
  Object.values(sector.modules).forEach(module => {
    module.permissions.forEach(permission => {
      total++
      if (form.value.permissions.includes(permission.name)) selected++
    })
  })
  return { total, selected }
}

const toggleSelectAll = () => {
  if (selectAll.value) {
    form.value.permissions = []
    selectAll.value = false
  } else {
    const allPermissions = []
    Object.values(permissionsStructure.value).forEach(sector => {
      Object.values(sector.modules).forEach(module => {
        module.permissions.forEach(permission => {
          allPermissions.push(permission.name)
        })
      })
    })
    form.value.permissions = allPermissions
    selectAll.value = true
  }
}

watch(() => form.value.permissions.length, (newVal) => {
  selectAll.value = newVal === totalPermissions.value && newVal > 0
})

const loadRole = async () => {
  loadingData.value = true
  try {
    const data = await $api(`/roles/${route.params.id}`)
    form.value.name = data.name
    form.value.permissions = data.permissions.map(p => p.name)
    isSystemRole.value = ['Super Administrador', 'Administrador'].includes(data.name)
  } catch (err) {
    error('Error al cargar el rol')
    router.push('/admin/roles')
  } finally {
    loadingData.value = false
  }
}

const loadPermissionsStructure = async () => {
  loadingPermissions.value = true
  try {
    permissionsStructure.value = await $api('/roles/permissions-structure')
    const firstSectorKey = Object.keys(permissionsStructure.value)[0]
    if (firstSectorKey) activeTab.value = firstSectorKey
  } catch (err) {
    error('Error al cargar los permisos')
  } finally {
    loadingPermissions.value = false
  }
}

const toggleSector = (sector) => {
  const sectorPermissions = []
  
  Object.values(sector.modules).forEach(module => {
    module.permissions.forEach(permission => {
      sectorPermissions.push(permission.name)
    })
  })

  const allSelected = sectorPermissions.every(p => form.value.permissions.includes(p))

  if (allSelected) {
    form.value.permissions = form.value.permissions.filter(p => !sectorPermissions.includes(p))
  } else {
    sectorPermissions.forEach(p => {
      if (!form.value.permissions.includes(p)) {
        form.value.permissions.push(p)
      }
    })
  }
}

const toggleModule = (module) => {
  const modulePermissions = module.permissions.map(p => p.name)
  const allSelected = modulePermissions.every(p => form.value.permissions.includes(p))

  if (allSelected) {
    form.value.permissions = form.value.permissions.filter(p => !modulePermissions.includes(p))
  } else {
    modulePermissions.forEach(p => {
      if (!form.value.permissions.includes(p)) {
        form.value.permissions.push(p)
      }
    })
  }
}

const isModuleIndeterminate = (module) => {
  const modulePermissions = module.permissions.map(p => p.name)
  const selectedCount = modulePermissions.filter(p => form.value.permissions.includes(p)).length
  return selectedCount > 0 && selectedCount < modulePermissions.length
}

const isSectorIndeterminate = (sector) => {
  const sectorPermissions = []
  Object.values(sector.modules).forEach(module => {
    module.permissions.forEach(permission => {
      sectorPermissions.push(permission.name)
    })
  })
  const selectedCount = sectorPermissions.filter(p => form.value.permissions.includes(p)).length
  return selectedCount > 0 && selectedCount < sectorPermissions.length
}

const isSectorSelected = (sector) => {
  const sectorPermissions = []
  Object.values(sector.modules).forEach(module => {
    module.permissions.forEach(permission => {
      sectorPermissions.push(permission.name)
    })
  })
  return sectorPermissions.length > 0 && sectorPermissions.every(p => form.value.permissions.includes(p))
}

const isModuleSelected = (module) => {
  const modulePermissions = module.permissions.map(p => p.name)
  return modulePermissions.length > 0 && modulePermissions.every(p => form.value.permissions.includes(p))
}

const save = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return

  loading.value = true
  try {
    await $api(`/roles/${route.params.id}`, { method: 'PUT', body: form.value })
    success('Rol actualizado exitosamente')
    setTimeout(() => router.push('/admin/roles'), 1500)
  } catch (err) {
    error(err.data?.message || 'Error al actualizar el rol')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadRole()
  loadPermissionsStructure()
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
        to="/admin/roles"
      >
        <VIcon icon="ri-arrow-left-line" />
      </VBtn>

      <div>
        <h4 class="text-h4">
          Editar Rol
        </h4>
        <VBreadcrumbs
          :items="[
            { title: 'Roles', to: '/admin/roles' },
            { title: 'Editar', disabled: true },
          ]"
          class="pa-0"
        />
      </div>
    </div>

    <VAlert
      v-if="isSystemRole"
      type="warning"
      variant="tonal"
      class="mb-6"
    >
      Este es un rol del sistema. Solo puedes modificar sus permisos, no su nombre.
    </VAlert>

    <VProgressLinear
      v-if="loadingData"
      indeterminate
      color="primary"
      class="mb-6"
    />

    <VForm
      v-else
      ref="formRef"
      @submit.prevent="save"
    >
      <!-- Card 1 - Información del Rol -->
      <VCard class="mb-6">
        <VCardTitle class="d-flex align-center gap-2">
          <VIcon
            icon="ri-shield-user-line"
            size="20"
          />
          Información del Rol
        </VCardTitle>

        <VCardText>
          <VTextField
            v-model="form.name"
            label="Nombre del Rol *"
            :rules="[rules.required]"
            :disabled="isSystemRole"
            prepend-inner-icon="ri-shield-user-line"
          />
        </VCardText>
      </VCard>

      <!-- Card 2 - Permisos por Sectores -->
      <VCard class="mb-6">
        <VCardTitle class="d-flex justify-space-between align-center">
          <div class="d-flex align-center gap-2">
            <VIcon
              icon="ri-lock-unlock-line"
              size="20"
            />
            Asignación de Permisos
          </div>
          <div class="d-flex align-center gap-3">
            <VChip color="primary" variant="tonal">
              {{ totalSelected }} permisos seleccionados
            </VChip>
            <VSwitch
              v-model="selectAll"
              label="Seleccionar todos"
              color="primary"
              hide-details
              density="compact"
              @click="toggleSelectAll"
            />
          </div>
        </VCardTitle>

        <VCardText>
          <VAlert
            v-if="loadingPermissions"
            type="info"
            variant="tonal"
          >
            Cargando permisos...
          </VAlert>

          <VTabs v-else v-model="activeTab">
            <VTab
              v-for="(sector, sectorKey) in permissionsStructure"
              :key="sectorKey"
              :value="sectorKey"
            >
              {{ sector.name }}
              <VChip
                :color="sector.color"
                size="small"
                class="ms-2"
              >
                {{ getSectorStats(sector).selected }}/{{ getSectorStats(sector).total }}
              </VChip>
            </VTab>
          </VTabs>

          <VWindow v-model="activeTab" class="mt-4">
            <VWindowItem
              v-for="(sector, sectorKey) in permissionsStructure"
              :key="sectorKey"
              :value="sectorKey"
            >
              <!-- Sector Header -->
              <VAlert
                :color="sector.color"
                variant="tonal"
                class="mb-4"
              >
                <div class="d-flex justify-space-between align-center">
                  <div>
                    <div class="text-h6 mb-1">
                      {{ sector.name }}
                    </div>
                    <div class="text-body-2">
                      {{ sector.description }}
                    </div>
                  </div>
                  <VSwitch
                    :model-value="isSectorSelected(sector)"
                    :indeterminate="isSectorIndeterminate(sector)"
                    label="Todo el sector"
                    color="primary"
                    hide-details
                    @click="toggleSector(sector)"
                  />
                </div>
              </VAlert>

              <!-- Módulos del Sector -->
              <VRow>
                <VCol
                  v-for="(module, moduleKey) in sector.modules"
                  :key="moduleKey"
                  cols="12"
                  md="6"
                  lg="4"
                >
                  <VCard 
                    variant="outlined"
                    :class="{
                      'border-primary': isModuleSelected(module),
                      'border-warning': isModuleIndeterminate(module)
                    }"
                  >
                    <VCardText>
                      <!-- Módulo Header -->
                      <div class="d-flex align-center justify-space-between mb-3">
                        <div class="d-flex align-center gap-2">
                          <VCheckbox
                            :model-value="isModuleSelected(module)"
                            :indeterminate="isModuleIndeterminate(module)"
                            hide-details
                            density="compact"
                            color="primary"
                            @click="toggleModule(module)"
                          />
                          <span class="font-weight-bold text-body-1">{{ module.name }}</span>
                        </div>
                        <VChip
                          size="x-small"
                          :color="isModuleSelected(module) ? 'success' : isModuleIndeterminate(module) ? 'warning' : 'default'"
                        >
                          {{ module.permissions.filter(p => form.permissions.includes(p.name)).length }}/{{ module.permissions.length }}
                        </VChip>
                      </div>

                      <VDivider class="mb-3" />

                      <!-- Permisos del Módulo -->
                      <div class="d-flex flex-column gap-1">
                        <VCheckbox
                          v-for="permission in module.permissions"
                          :key="permission.id"
                          v-model="form.permissions"
                          :value="permission.name"
                          :label="permission.display_name"
                          hide-details
                          density="compact"
                          color="primary"
                        />
                      </div>
                    </VCardText>
                  </VCard>
                </VCol>
              </VRow>
            </VWindowItem>
          </VWindow>
        </VCardText>
      </VCard>

      <!-- Action Buttons -->
      <div class="d-flex gap-4">
        <VBtn
          type="submit"
          color="primary"
          :loading="loading"
        >
          Actualizar
        </VBtn>

        <VBtn
          to="/admin/roles"
          variant="outlined"
        >
          Cancelar
        </VBtn>
      </div>
    </VForm>
  </div>
</template>
