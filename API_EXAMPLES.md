# Ejemplos de Uso de la API

## Registro de Usuario

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Juan Pérez",
    "email": "juan@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

**Respuesta:**
```json
{
  "message": "Usuario registrado exitosamente. Por favor verifica tu correo electrónico.",
  "user": {
    "name": "Juan Pérez",
    "email": "juan@example.com",
    "updated_at": "2024-01-01T00:00:00.000000Z",
    "created_at": "2024-01-01T00:00:00.000000Z",
    "id": 1
  }
}
```

## Login

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "juan@example.com",
    "password": "password123"
  }'
```

**Respuesta:**
```json
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "token_type": "bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "name": "Juan Pérez",
    "email": "juan@example.com",
    "email_verified_at": "2024-01-01T00:00:00.000000Z"
  }
}
```

## Obtener Usuario Actual

```bash
curl -X GET http://localhost:8000/api/auth/me \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

**Respuesta:**
```json
{
  "id": 1,
  "name": "Juan Pérez",
  "email": "juan@example.com",
  "email_verified_at": "2024-01-01T00:00:00.000000Z",
  "created_at": "2024-01-01T00:00:00.000000Z",
  "updated_at": "2024-01-01T00:00:00.000000Z"
}
```

## Refrescar Token

```bash
curl -X POST http://localhost:8000/api/auth/refresh \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

**Respuesta:**
```json
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "token_type": "bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "name": "Juan Pérez",
    "email": "juan@example.com"
  }
}
```

## Logout

```bash
curl -X POST http://localhost:8000/api/auth/logout \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

**Respuesta:**
```json
{
  "message": "Sesión cerrada exitosamente"
}
```

## Olvidé mi Contraseña

```bash
curl -X POST http://localhost:8000/api/auth/forgot-password \
  -H "Content-Type: application/json" \
  -d '{
    "email": "juan@example.com"
  }'
```

**Respuesta:**
```json
{
  "message": "Link de recuperación enviado a tu correo"
}
```

## Resetear Contraseña

```bash
curl -X POST http://localhost:8000/api/auth/reset-password \
  -H "Content-Type: application/json" \
  -d '{
    "token": "TOKEN_FROM_EMAIL",
    "email": "juan@example.com",
    "password": "newpassword123",
    "password_confirmation": "newpassword123"
  }'
```

**Respuesta:**
```json
{
  "message": "Contraseña restablecida exitosamente"
}
```

## Reenviar Email de Verificación

```bash
curl -X POST http://localhost:8000/api/auth/resend-verification \
  -H "Content-Type: application/json" \
  -d '{
    "email": "juan@example.com"
  }'
```

**Respuesta:**
```json
{
  "message": "Email de verificación enviado"
}
```

## Verificar Email

```bash
curl -X GET "http://localhost:8000/api/auth/verify-email/1/HASH_FROM_EMAIL"
```

**Respuesta:**
```json
{
  "message": "Email verificado exitosamente"
}
```

## Códigos de Estado HTTP

- `200` - Éxito
- `201` - Creado (registro exitoso)
- `401` - No autorizado (credenciales inválidas o token expirado)
- `403` - Prohibido (email no verificado)
- `404` - No encontrado (usuario no existe)
- `422` - Error de validación

## Errores Comunes

### Error 401 - Credenciales Inválidas
```json
{
  "error": "Credenciales inválidas"
}
```

### Error 403 - Email No Verificado
```json
{
  "error": "Por favor verifica tu correo electrónico"
}
```

### Error 422 - Validación
```json
{
  "errors": {
    "email": ["El campo email es obligatorio."],
    "password": ["El campo password debe tener al menos 8 caracteres."]
  }
}
```

## Uso en JavaScript/Vue

```javascript
import { $api } from '@/utils/api'

// Login
const response = await $api('/auth/login', {
  method: 'POST',
  body: {
    email: 'juan@example.com',
    password: 'password123'
  }
})

// El token se guarda automáticamente en localStorage
// y se envía en todas las peticiones subsecuentes

// Obtener usuario
const user = await $api('/auth/me')

// Logout
await $api('/auth/logout', { method: 'POST' })
```

## Postman Collection

Puedes importar esta colección en Postman para probar todos los endpoints:

1. Crea una nueva colección
2. Agrega una variable `base_url` con valor `http://localhost:8000/api`
3. Agrega una variable `token` para almacenar el JWT
4. Importa los endpoints de arriba

## Testing con PHPUnit

```php
// tests/Feature/AuthTest.php
public function test_user_can_register()
{
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(201)
             ->assertJsonStructure(['message', 'user']);
}
```
