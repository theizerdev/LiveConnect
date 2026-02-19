<script setup>
import DataTable from '@/components/DataTable.vue'
import { useDataTable } from '@/composables/useDataTable'
import { $api } from '@/utils/api'

definePage({
  meta: {
    requiresAuth: true,
  },
})

const stats = ref({ total: 0, con_permisos: 0, sin_permisos: 0 })

const fetchStats = async () => {
  try {
    stats.value = await $api('/roles/stats')
  } catch (e) {
    console.error(e)
  }
}

const { loading, items: roles, totalItems, selected, search, fetchItems, deleteItem, bulkDelete } = useDataTable('/roles')

const headers = [
  { title: 'Nombre', key: 'name', sortable: true },
  { title: 'Permisos', key: 'permissions_count', align: 'center', sortable: true },
  { title: 'Acciones', key: 'actions', sortable: false, align: 'center' },
]

const handleDelete = async (item) => {
  if (['Super Administrador', 'Administrador'].includes(item.name)) {
    const { error } = useNotification()
    error('No se puede eliminar este rol del sistema')
    return
  }
  const deleted = await deleteItem(item.id, item.name)
  if (deleted) fetchStats()
}

const handleBulkDelete = async () => {
  await bulkDelete()
  fetchStats()
}

onMounted(() => {
  fetchItems()
  fetchStats()
})
</script>

<template>
  <div>
    <div class="d-flex justify-space-between align-center mb-6">
      <div>
        <h4 class="text-h4 mb-1">
          <VIcon icon="ri-shield-user-line" class="me-2" />
          Gestión de Roles
        </h4>
        <p class="text-body-2 text-disabled mb-0">
          Administra los roles y permisos del sistema
        </p>
      </div>
      <div class="d-flex gap-2">
        <VBtn
          v-if="selected.length"
          color="error"
          variant="tonal"
          prepend-icon="ri-delete-bin-line"
          @click="handleBulkDelete"
        >
          Eliminar ({{ selected.length }})
        </VBtn>
        <VBtn
          color="primary"
          prepend-icon="ri-add-line"
          to="/admin/roles/create"
        >
          Nuevo Rol
        </VBtn>
      </div>
    </div>

    <VRow class="mb-6">
      <VCol cols="12" sm="6" md="4">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="primary" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-shield-user-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ stats.total }}
              </div>
              <div class="text-body-2 text-disabled">
                Total Roles
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="12" sm="6" md="4">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="success" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-check-double-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ stats.con_permisos }}
              </div>
              <div class="text-body-2 text-disabled">
                Con Permisos
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="12" sm="6" md="4">
        <VCard>
          <VCardText class="d-flex align-center">
            <VAvatar color="warning" variant="tonal" size="40" class="me-3">
              <VIcon icon="ri-close-circle-line" />
            </VAvatar>
            <div>
              <div class="text-h5 font-weight-bold">
                {{ stats.sin_permisos }}
              </div>
              <div class="text-body-2 text-disabled">
                Sin Permisos
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <VCard class="mb-6">
      <VCardText>
        <VRow>
          <VCol cols="12" md="6">
            <VTextField
              v-model="search"
              placeholder="Buscar por nombre..."
              prepend-inner-icon="ri-search-line"
              density="compact"
              clearable
              hide-details
            />
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <VCard>
      <DataTable
        v-model:selected="selected"
        :headers="headers"
        :items="roles"
        :items-length="totalItems"
        :loading="loading"
        :search="search"
        show-select
        @update:options="fetchItems"
      >
        <template #item.permissions_count="{ item }">
          <VChip
            size="small"
            :color="item.permissions_count > 0 ? 'success' : 'default'"
          >
            {{ item.permissions_count }} permisos
          </VChip>
        </template>

        <template #item.actions="{ item }">
          <div class="d-flex gap-1 justify-center">
            <VBtn
              icon="ri-eye-line"
              size="small"
              variant="text"
              color="info"
              :to="`/admin/roles/${item.id}`"
            />
            <VBtn
              icon="ri-edit-line"
              size="small"
              variant="text"
              color="primary"
              :to="`/admin/roles/${item.id}/edit`"
            />
            <VBtn
              icon="ri-delete-bin-line"
              size="small"
              variant="text"
              color="error"
              :disabled="['Super Administrador', 'Administrador'].includes(item.name)"
              @click="handleDelete(item)"
            />
          </div>
        </template>
      </DataTable>
    </VCard>
  </div>
</template>
