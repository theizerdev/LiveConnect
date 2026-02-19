# Sistema de Autenticación JWT - LaraVue

Sistema completo de autenticación con Laravel + JWT + Vue 3

## 🚀 Características

- ✅ Registro de usuarios
- ✅ Login con JWT
- ✅ Verificación de email
- ✅ Recuperación de contraseña
- ✅ Reseteo de contraseña
- ✅ Logout
- ✅ Refresh token
- ✅ Protección de rutas

## 📋 Configuración Backend

### 1. Instalar dependencias
```bash
composer install
```

### 2. Configurar .env
```env
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173

# Configurar base de datos
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravue
DB_USERNAME=root
DB_PASSWORD=

# Configurar email (ejemplo con Mailtrap)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=tu_username
MAIL_PASSWORD=tu_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@laravue.com"
MAIL_FROM_NAME="${APP_NAME}"
```

### 3. Ejecutar migraciones
```bash
php artisan migrate
```

### 4. Iniciar servidor
```bash
php artisan serve
```

## 📋 Configuración Frontend

### 1. Instalar dependencias
```bash
pnpm install
```

### 2. Configurar variables de entorno
Crear archivo `.env` en la raíz:
```env
VITE_API_BASE_URL=http://localhost:8000/api
```

### 3. Iniciar servidor de desarrollo
```bash
pnpm dev
```

## 🔐 Endpoints API

### Autenticación
- `POST /api/auth/register` - Registrar usuario
- `POST /api/auth/login` - Iniciar sesión
- `POST /api/auth/logout` - Cerrar sesión (requiere auth)
- `POST /api/auth/refresh` - Refrescar token (requiere auth)
- `GET /api/auth/me` - Obtener usuario actual (requiere auth)

### Verificación de Email
- `GET /api/auth/verify-email/{id}/{hash}` - Verificar email
- `POST /api/auth/resend-verification` - Reenviar email de verificación

### Recuperación de Contraseña
- `POST /api/auth/forgot-password` - Solicitar reseteo
- `POST /api/auth/reset-password` - Resetear contraseña

## 🎨 Rutas Frontend

- `/login` - Iniciar sesión
- `/auth/register` - Registro
- `/password/forgot` - Olvidé mi contraseña
- `/password/reset` - Resetear contraseña
- `/verify/email` - Verificar email
- `/verify/email/:id/:hash` - Verificación automática

## 📁 Estructura de Archivos

### Backend
```
app/
├── Http/Controllers/Api/
│   └── AuthController.php
├── Models/
│   └── User.php
└── Notifications/
    ├── VerifyEmail.php
    └── ResetPassword.php

routes/
└── api.php

config/
├── auth.php
└── jwt.php
```

### Frontend
```
resources/js/
├── pages/
│   ├── login.vue
│   ├── auth/
│   │   └── register.vue
│   ├── password/
│   │   ├── forgot.vue
│   │   └── reset.vue
│   └── verify/
│       └── email.vue
├── stores/
│   └── auth.js
├── utils/
│   └── api.js
└── plugins/
    └── auth-middleware.js
```

## 🔧 Uso del Store de Autenticación

```javascript
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()

// Registrar
await authStore.register({ name, email, password, password_confirmation })

// Login
await authStore.login({ email, password })

// Logout
await authStore.logout()

// Obtener usuario actual
await authStore.fetchUser()

// Verificar si está autenticado
authStore.isAuthenticated

// Usuario actual
authStore.currentUser
```

## 🛡️ Protección de Rutas

Las rutas se protegen automáticamente usando el meta campo:

```javascript
definePage({
  meta: {
    requiresAuth: true, // Requiere autenticación
    // o
    public: true, // Ruta pública (redirige si está autenticado)
  },
})
```

## 📧 Configuración de Email

Para desarrollo, puedes usar:
- **Mailtrap**: https://mailtrap.io
- **MailHog**: https://github.com/mailhog/MailHog
- **Log**: `MAIL_MAILER=log` (emails en storage/logs)

## 🔑 Token JWT

El token se almacena en `localStorage` y se envía automáticamente en cada petición mediante el interceptor de `ofetch`.

**Duración del token**: 60 minutos (configurable en `config/jwt.php`)

## ⚠️ Notas Importantes

1. Asegúrate de tener configurado CORS en Laravel si el frontend está en un dominio diferente
2. El JWT_SECRET se genera automáticamente al instalar el paquete
3. Los emails de verificación y reseteo de contraseña usan las URLs del frontend configuradas en `FRONTEND_URL`
4. Para producción, cambia `MAIL_MAILER` a un servicio real (SendGrid, SES, etc.)

## 🐛 Troubleshooting

### Error: "Unauthenticated"
- Verifica que el token esté en localStorage
- Revisa que el header Authorization se esté enviando
- Confirma que el JWT_SECRET esté configurado

### Emails no se envían
- Verifica la configuración de MAIL en .env
- Revisa los logs en `storage/logs/laravel.log`
- Usa `MAIL_MAILER=log` para debugging

### CORS errors
- Agrega el paquete `fruitcake/laravel-cors`
- Configura los dominios permitidos en `config/cors.php`
