# Sistema de Timeout de Sesión

## 📋 Descripción

Sistema automático que detecta inactividad del usuario y muestra una alerta antes de cerrar la sesión.

## ⚙️ Configuración

### Tiempos Configurados

- **Token JWT**: 60 minutos (configurado en `config/jwt.php`)
- **Tiempo de inactividad**: 4 minutos
- **Tiempo de advertencia**: 60 segundos (1 minuto)

### Eventos que Resetean el Timer

- Click del mouse
- Teclas presionadas
- Scroll
- Touch (dispositivos móviles)

## 🎯 Flujo de Funcionamiento

1. **Usuario inactivo por 4 minutos**
   - Se muestra un diálogo de advertencia
   - Comienza un contador regresivo de 1:00

2. **Usuario tiene 2 opciones:**

   ### Opción A: Continuar Sesión
   - Se refresca el token JWT
   - Se muestra notificación: "Token renovado correctamente"
   - El timer de inactividad se reinicia
   - El usuario continúa trabajando

   ### Opción B: Cerrar Sesión
   - Se ejecuta el logout
   - Se limpia el token del localStorage
   - Se redirige al login

3. **Si el contador llega a 0:00**
   - Se cierra la sesión automáticamente
   - Se redirige al login

## 📁 Archivos Creados

### 1. `composables/useSessionTimeout.js`
Composable que maneja la lógica de detección de inactividad:
- Detecta eventos del usuario
- Maneja timers de inactividad
- Controla el contador regresivo
- Ejecuta refresh del token o logout

### 2. `components/SessionTimeoutDialog.vue`
Componente visual del diálogo de advertencia:
- Muestra el contador regresivo
- Botones de acción (Continuar/Salir)
- Diseño con iconos y colores de advertencia

### 3. Actualización en `stores/auth.js`
Agregado método `refreshToken()`:
```javascript
async refreshToken() {
  const response = await $api('/auth/refresh', { method: 'POST' })
  this.token = response.access_token
  localStorage.setItem('token', response.access_token)
  return response
}
```

## 🚀 Uso

El sistema se activa automáticamente cuando:
- El usuario está autenticado
- La aplicación está montada en `App.vue`

No requiere configuración adicional en los componentes.

## 🎨 Interfaz del Diálogo

```
┌─────────────────────────────────────┐
│  ⏰ Sesión por Expirar             │
├─────────────────────────────────────┤
│                                     │
│         ⚠️ (Icono grande)          │
│                                     │
│   Tu sesión está por expirar       │
│                                     │
│   No hemos detectado actividad     │
│   en los últimos 4 minutos.        │
│                                     │
│   ┌─────────────────────────┐     │
│   │ La sesión se cerrará en:│     │
│   │         1:00            │     │
│   └─────────────────────────┘     │
│                                     │
│   ¿Deseas continuar con tu sesión? │
│                                     │
│  [🔄 Continuar Sesión] [🚪 Salir] │
└─────────────────────────────────────┘
```

## 🔧 Personalización

### Cambiar Tiempo de Inactividad

Edita `composables/useSessionTimeout.js`:

```javascript
const INACTIVITY_TIME = 5 * 60 * 1000 // 5 minutos
```

### Cambiar Tiempo de Advertencia

```javascript
const WARNING_TIME = 120 // 2 minutos
```

### Agregar Más Eventos

```javascript
const events = ['mousedown', 'keydown', 'scroll', 'touchstart', 'click', 'mousemove']
```

## 📊 Diagrama de Flujo

```
Usuario Autenticado
        ↓
   Timer Inicia (4 min)
        ↓
   ¿Hay actividad? ──→ SÍ ──→ Timer se reinicia
        ↓ NO
   Mostrar Diálogo
        ↓
   Contador 1:00
        ↓
   ┌─────────────┬─────────────┐
   ↓             ↓             ↓
Continuar    Cerrar      Tiempo = 0
   ↓             ↓             ↓
Refresh      Logout        Logout
Token          ↓             ↓
   ↓          Login        Login
Notificación
   ↓
Timer Reinicia
```

## 🐛 Troubleshooting

### El diálogo no aparece
1. Verifica que estés autenticado
2. Revisa la consola por errores
3. Confirma que `SessionTimeoutDialog` esté en `App.vue`

### El token no se refresca
1. Verifica que el endpoint `/auth/refresh` funcione
2. Revisa que el token no haya expirado completamente
3. Confirma la configuración JWT en el backend

### El contador no funciona
1. Verifica que no haya errores en la consola
2. Confirma que los timers no estén siendo bloqueados

## 📝 Notas Importantes

1. El sistema solo funciona cuando el usuario está autenticado
2. Los timers se limpian automáticamente al desmontar componentes
3. El refresh del token extiende la sesión por otros 60 minutos
4. Si el backend rechaza el refresh, se cierra la sesión automáticamente

## 🔐 Seguridad

- El token se almacena en localStorage
- El refresh requiere un token válido
- El backend valida cada refresh
- Los tokens expirados no pueden refrescarse
