# Sistema de Notificaciones Estandarizado

## 📋 Descripción

Sistema centralizado de notificaciones para toda la aplicación usando composables de Vue 3.

## 🎯 Características

- ✅ **Centralizado** - Un solo punto de control
- ✅ **Tipado** - success, error, warning, info
- ✅ **Consistente** - Mismo comportamiento en toda la app
- ✅ **Simple** - API intuitiva y fácil de usar
- ✅ **Configurable** - Duración y posición personalizables

## 📦 Instalación

El sistema ya está configurado globalmente en `App.vue`. Solo necesitas importar el composable.

## 🚀 Uso Básico

### En cualquier componente Vue

```vue
<script setup>
import { useNotification } from '@/composables/useNotification'

const { success, error, warning, info } = useNotification()

// Ejemplos de uso
const handleSuccess = () => {
  success('Operación exitosa')
}

const handleError = () => {
  error('Ocurrió un error')
}

const handleWarning = () => {
  warning('Advertencia importante')
}

const handleInfo = () => {
  info('Información relevante')
}
</script>
```

## 📚 Ejemplos Prácticos

### 1. Crear Registro

```vue
<script setup>
const { success, error } = useNotification()

const save = async () => {
  try {
    await $api('/endpoint', { method: 'POST', body: form.value })
    success('Registro creado exitosamente')
    router.push('/list')
  } catch (err) {
    error(err.data?.message || 'Error al crear el registro')
  }
}
</script>
```

### 2. Actualizar Registro

```vue
<script setup>
const { success, error } = useNotification()

const update = async () => {
  try {
    await $api(`/endpoint/${id}`, { method: 'PUT', body: form.value })
    success('Registro actualizado correctamente')
  } catch (err) {
    error('Error al actualizar')
  }
}
</script>
```

### 3. Eliminar Registro

```vue
<script setup>
const { success, error } = useNotification()

const deleteItem = async (item) => {
  try {
    await $api(`/endpoint/${item.id}`, { method: 'DELETE' })
    success(`${item.nombre} eliminado correctamente`)
    fetchData()
  } catch (err) {
    error('Error al eliminar el registro')
  }
}
</script>
```

### 4. Toggle Estado

```vue
<script setup>
const { success, error } = useNotification()

const toggleStatus = async (item) => {
  try {
    const updated = await $api(`/endpoint/${item.id}/toggle`, { method: 'PATCH' })
    success(`${item.nombre} ${updated.activo ? 'activado' : 'desactivado'}`)
  } catch (err) {
    error('Error al cambiar el estado')
  }
}
</script>
```

### 5. Validación de Formulario

```vue
<script setup>
const { warning } = useNotification()

const validate = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) {
    warning('Por favor completa todos los campos requeridos')
    return false
  }
  return true
}
</script>
```

### 6. Con Duración Personalizada

```vue
<script setup>
const { success, error } = useNotification()

// Notificación que dura 5 segundos
success('Operación completada', 5000)

// Error que dura 6 segundos
error('Error crítico', 6000)
</script>
```

## 🎨 Tipos de Notificaciones

| Tipo | Método | Color | Uso |
|------|--------|-------|-----|
| Success | `success()` | Verde | Operaciones exitosas |
| Error | `error()` | Rojo | Errores y fallos |
| Warning | `warning()` | Naranja | Advertencias |
| Info | `info()` | Azul | Información general |

## ⚙️ API Completa

```javascript
const {
  notification,  // Objeto reactivo con el estado
  show,         // Método genérico
  success,      // Notificación de éxito
  error,        // Notificación de error
  warning,      // Notificación de advertencia
  info,         // Notificación de información
  hide,         // Ocultar notificación manualmente
} = useNotification()
```

### Método `show()`

```javascript
show(message, type = 'success', timeout = 3000)
```

**Parámetros:**
- `message` (string): Mensaje a mostrar
- `type` (string): Tipo de notificación ('success', 'error', 'warning', 'info')
- `timeout` (number): Duración en milisegundos

## 🔧 Configuración

### Cambiar Posición Global

Edita `resources/js/composables/useNotification.js`:

```javascript
const notification = ref({
  show: false,
  message: '',
  type: 'success',
  timeout: 3000,
  position: 'bottom center', // Cambiar aquí
})
```

**Posiciones disponibles:**
- `top` / `top center`
- `top left` / `top right`
- `bottom` / `bottom center`
- `bottom left` / `bottom right`
- `left` / `right`
- `center`

### Cambiar Duración por Defecto

```javascript
const success = (message, timeout = 4000) => show(message, 'success', timeout)
const error = (message, timeout = 5000) => show(message, 'error', timeout)
```

## 🎯 Migración desde Snackbar Local

### Antes ❌

```vue
<script setup>
const snackbar = ref({
  show: false,
  message: '',
  color: 'success',
})

const save = async () => {
  try {
    await $api('/endpoint', { method: 'POST', body: form.value })
    snackbar.value = {
      show: true,
      message: 'Éxito',
      color: 'success',
    }
  } catch (error) {
    snackbar.value = {
      show: true,
      message: 'Error',
      color: 'error',
    }
  }
}
</script>

<template>
  <VSnackbar
    v-model="snackbar.show"
    :color="snackbar.color"
    :timeout="3000"
  >
    {{ snackbar.message }}
  </VSnackbar>
</template>
```

### Después ✅

```vue
<script setup>
const { success, error } = useNotification()

const save = async () => {
  try {
    await $api('/endpoint', { method: 'POST', body: form.value })
    success('Éxito')
  } catch (err) {
    error('Error')
  }
}
</script>

<template>
  <!-- No necesitas VSnackbar aquí -->
</template>
```

## 📝 Notas Importantes

1. **No necesitas** agregar `<VSnackbar>` en cada componente
2. El componente `<AppNotification>` ya está en `App.vue`
3. Las notificaciones son **globales** y **reactivas**
4. Solo se muestra **una notificación a la vez**
5. El composable está **auto-importado** por Vite

## 🐛 Troubleshooting

### La notificación no aparece

1. Verifica que `<AppNotification />` esté en `App.vue`
2. Asegúrate de importar correctamente el composable
3. Revisa la consola por errores

### Múltiples notificaciones se superponen

El sistema está diseñado para mostrar una notificación a la vez. Si necesitas múltiples notificaciones simultáneas, considera usar un array de notificaciones.

## 🔄 Próximas Mejoras

- [ ] Cola de notificaciones
- [ ] Notificaciones persistentes
- [ ] Acciones personalizadas en notificaciones
- [ ] Iconos personalizados por tipo
- [ ] Animaciones personalizadas
