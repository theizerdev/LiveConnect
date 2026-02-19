# 🚀 Guía Rápida de Inicio

## Pasos para ejecutar el sistema de autenticación

### 1️⃣ Configurar Backend

```bash
# Copiar archivo de entorno
cp .env.example .env

# Editar .env y configurar:
# - APP_URL=http://localhost:8000
# - FRONTEND_URL=http://localhost:5173
# - Base de datos (DB_*)
# - Email (MAIL_*)

# Instalar dependencias
composer install

# Generar key de aplicación
php artisan key:generate

# Ejecutar migraciones
php artisan migrate

# Iniciar servidor
php artisan serve
```

### 2️⃣ Configurar Frontend

```bash
# El archivo .env ya está creado con:
# VITE_API_BASE_URL=http://localhost:8000/api

# Instalar dependencias
pnpm install

# Iniciar servidor de desarrollo
pnpm dev
```

### 3️⃣ Probar el Sistema

1. Abre http://localhost:5173
2. Ve a "Crear una cuenta" o navega a http://localhost:5173/auth/register
3. Registra un nuevo usuario
4. Revisa tu email (o logs si usas MAIL_MAILER=log)
5. Verifica tu email haciendo clic en el enlace
6. Inicia sesión en http://localhost:5173/login

## 📍 Rutas Disponibles

### Frontend
- `/login` - Iniciar sesión
- `/auth/register` - Registro
- `/password/forgot` - Recuperar contraseña
- `/password/reset` - Resetear contraseña (con token)
- `/verify/email` - Reenviar verificación
- `/verify/email/:id/:hash` - Verificar email (automático)

### API Backend
- `POST /api/auth/register`
- `POST /api/auth/login`
- `POST /api/auth/logout` (requiere token)
- `POST /api/auth/refresh` (requiere token)
- `GET /api/auth/me` (requiere token)
- `POST /api/auth/forgot-password`
- `POST /api/auth/reset-password`
- `POST /api/auth/resend-verification`
- `GET /api/auth/verify-email/{id}/{hash}`

## ✅ Checklist de Configuración

- [ ] Archivo .env configurado con URLs correctas
- [ ] Base de datos creada y configurada
- [ ] Migraciones ejecutadas
- [ ] Email configurado (Mailtrap, MailHog o log)
- [ ] Servidor Laravel corriendo en puerto 8000
- [ ] Servidor Vite corriendo en puerto 5173
- [ ] JWT_SECRET generado automáticamente

## 🔧 Comandos Útiles

```bash
# Ver rutas API
php artisan route:list --path=api

# Limpiar cache
php artisan cache:clear
php artisan config:clear

# Ver logs en tiempo real
php artisan pail

# Ejecutar queue (si usas colas para emails)
php artisan queue:work
```

## 📦 Archivos Creados

### Backend
- `app/Http/Controllers/Api/AuthController.php` - Controlador de autenticación
- `app/Notifications/VerifyEmail.php` - Notificación de verificación
- `app/Notifications/ResetPassword.php` - Notificación de reseteo
- `routes/api.php` - Rutas API
- `config/jwt.php` - Configuración JWT

### Frontend
- `resources/js/stores/auth.js` - Store Pinia de autenticación
- `resources/js/utils/api.js` - Cliente HTTP con interceptores
- `resources/js/pages/login.vue` - Página de login
- `resources/js/pages/auth/register.vue` - Página de registro
- `resources/js/pages/password/forgot.vue` - Olvidé contraseña
- `resources/js/pages/password/reset.vue` - Resetear contraseña
- `resources/js/pages/verify/email.vue` - Verificar email
- `resources/js/plugins/auth-middleware.js` - Middleware de rutas

## 🎯 Próximos Pasos

1. Personalizar los emails en `app/Notifications/`
2. Agregar validaciones adicionales
3. Implementar rate limiting
4. Configurar CORS para producción
5. Agregar tests unitarios
6. Implementar refresh token automático
7. Agregar autenticación de dos factores (2FA)

## 💡 Tips

- Usa `MAIL_MAILER=log` durante desarrollo para ver emails en logs
- El token JWT expira en 60 minutos por defecto
- Los enlaces de verificación y reseteo expiran según configuración
- El store de auth se sincroniza automáticamente con localStorage
