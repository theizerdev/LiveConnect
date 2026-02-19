# 🚀 LiveConnect — Plan de Desarrollo

## Visión

Plataforma omnicanal para gestionar conversaciones de **WhatsApp, Facebook Messenger, Instagram DM y Telegram** desde un solo dashboard, con automatización mediante chatbots y supervisión en tiempo real.

---

## 🏗️ Arquitectura Propuesta

```
┌─────────────────────────────────────────────────────────┐
│                     FRONTEND (SPA)                       │
│            React/Vue + WebSockets (tiempo real)          │
└──────────────────────────┬──────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────┐
│                   LIVECONNECT BACKEND                    │
│              Laravel 11 (REST + WebSocket)               │
│          Inbox · CRM · Reportes · Automatización         │
└────┬──────────┬──────────┬──────────┬───────────────────┘
     │          │          │          │
┌────▼────┐ ┌──▼───┐  ┌───▼──┐  ┌───▼──────┐
│WhatsApp │ │Telegram│ │  AI  │  │ Database │
│API v2   │ │Bot API │ │ GPT/ │  │ MySQL/   │
│(Node.js)│ │       │  │Gemini│  │ Redis    │
│EXISTENTE│ │       │  │      │  │          │
└────┬────┘ └──────┘  └──────┘  └──────────┘
     │
     │  Baileys (WhatsApp Web Protocol)
     │
┌────▼──────────────────────────────────┐
│         WhatsApp (Dispositivo)        │
└───────────────────────────────────────┘
```

### Flujo de comunicación entre servicios

```
LiveConnect (Laravel)                 WhatsApp API v2 (Node.js :3001)
       │                                        │
       │── POST /api/whatsapp/send ────────────►│── Baileys ──► WhatsApp
       │                                        │
       │◄── Webhook (mensaje recibido) ─────────│◄── Baileys ◄── WhatsApp
       │                                        │
       │── GET /api/whatsapp/status ───────────►│
       │◄── { connected: true } ────────────────│
       │                                        │
       │── GET /api/whatsapp/qr ───────────────►│
       │◄── { qr: "base64..." } ────────────────│
       │                                        │
       │◄─────── Socket.io (tiempo real) ──────►│
```

---

## 📋 Casos de Uso

### 1. Atención al Cliente (Soporte)

- **Clínicas, hospitales, laboratorios** → Agendar citas por WhatsApp, enviar resultados, recordatorios de consultas.
- **E-commerce** → Seguimiento de pedidos, devoluciones, consultas de stock.
- **Bancos / Fintech** → Consultas de saldo, bloqueo de tarjetas, soporte transaccional.

### 2. Ventas y Marketing

- **Inmobiliarias** → Captar leads, enviar catálogos de propiedades, agendar visitas.
- **Concesionarios** → Cotizaciones automáticas de vehículos, seguimiento post-venta.
- **Restaurantes** → Menú digital, reservaciones, pedidos para delivery.

### 3. Educación

- **Universidades** → Proceso de inscripción, consultas de pagos, información de carreras.
- **Academias / Institutos** → Recordatorios de clases, envío de material didáctico.

### 4. Gobierno y Servicios Públicos

- **Municipalidades** → Consultas de trámites, pagos de impuestos, denuncias ciudadanas.
- **Servicios de salud** → Campañas de vacunación, resultados de laboratorio, citas médicas.

### 5. Recursos Humanos

- **Reclutamiento** → Filtrado inicial de candidatos mediante chatbot, programación de entrevistas.
- **Comunicación interna** → Encuestas de clima laboral, avisos masivos, gestión de permisos.

---

## 🧩 Módulos del Sistema

| Módulo               | Descripción                                                              |
| -------------------- | ------------------------------------------------------------------------ |
| **Inbox Unificado**  | Todas las conversaciones en un solo lugar con asignación a agentes       |
| **Chatbot Builder**  | Constructor visual de flujos (drag & drop) con integración de IA         |
| **Contactos / CRM**  | Base de datos de clientes con historial completo de conversaciones       |
| **Campañas Masivas** | Envío de mensajes masivos con plantillas aprobadas por Meta (HSM)        |
| **Supervisión**      | Dashboard en tiempo real: tiempos de respuesta, carga por agente         |
| **Reportes**         | Métricas: conversaciones atendidas, satisfacción del cliente, conversiones |
| **Automatización**   | Respuestas automáticas, asignación inteligente, reglas de escalamiento   |
| **Integraciones**    | Webhooks y API REST para conectar con ERP, CRM y sistemas externos      |
| **Multi-empresa**    | Arquitectura multi-tenant con roles y permisos granulares                |

---

## 📡 API de WhatsApp Existente (Reutilizable)

LiveConnect aprovecha la **WhatsApp API v2** ya desarrollada, ubicada en `medical/resources/js/whatsapp/`. Esta API será extraída como microservicio independiente para LiveConnect.

### Características ya implementadas

| Característica                      | Estado | Detalle                                                        |
| ----------------------------------- | ------ | -------------------------------------------------------------- |
| **Conexión WhatsApp vía Baileys**   | ✅     | Protocolo WhatsApp Web, sin necesidad de Meta Cloud API        |
| **Multi-empresa dinámica**          | ✅     | Cada empresa tiene API key única, headers `X-API-Key` y `X-Company-Id` |
| **Envío de mensajes**               | ✅     | Texto, imágenes, documentos, audio                             |
| **Recepción de mensajes**           | ✅     | Webhook para notificar a Laravel en tiempo real                |
| **Sistema de colas (Bull + Redis)** | ✅     | Procesamiento asíncrono de mensajes masivos                    |
| **Anti-bloqueo avanzado**           | ✅     | Rate limits por usuario/empresa, horarios, anti-spam           |
| **Autenticación JWT**               | ✅     | Rutas administrativas protegidas                               |
| **WebSockets (Socket.io)**          | ✅     | Eventos en tiempo real (mensaje recibido, estado de conexión)  |
| **Gestión de sesiones QR**          | ✅     | Escaneo de QR por empresa, reconexión automática               |
| **Rate limiting**                   | ✅     | Global (100 req/min), por empresa (60 msg/min), por usuario    |
| **Logs rotativos (Winston)**        | ✅     | Logs combinados, de error y específicos de WhatsApp            |
| **Health check**                    | ✅     | Endpoint `/health` para monitoreo                              |

### Endpoints disponibles

```
GET    /health                        → Estado del servicio
GET    /api/whatsapp/status           → Estado de conexión WhatsApp
GET    /api/whatsapp/qr               → Código QR para vincular dispositivo
POST   /api/whatsapp/send             → Enviar mensaje { to, message }
GET    /api/whatsapp/messages          → Listar mensajes (paginado)
GET    /api/stats/anti-block           → Estadísticas anti-bloqueo
POST   /api/webhooks/*                → Webhooks para eventos
```

### Estructura de la API existente

```
medical/resources/js/whatsapp/
├── src/
│   ├── config/          # Configuración de DB y Redis
│   ├── controllers/     # WhatsAppController.js
│   ├── middleware/       # Auth, rate limit, validación
│   ├── models/          # Modelos Sequelize (companies, messages)
│   ├── routes/          # auth, companies, messages, sessions, stats, webhooks, whatsapp
│   ├── services/        # WhatsAppService.js, QueueService.js
│   ├── utils/           # Helpers
│   └── server.js        # Entry point Express + Socket.io
├── sessions/            # Sesiones de WhatsApp por empresa
├── storage/             # Archivos multimedia recibidos
├── migrations/          # SQL para tablas (companies, messages)
├── docker-compose.yml   # Docker ready
└── package.json         # Node.js + Baileys + Bull + Socket.io
```

### Configuración de seguridad anti-bloqueo

| Parámetro                  | Valor por defecto | Descripción                                  |
| -------------------------- | ----------------- | -------------------------------------------- |
| `ANTI_BLOCK_MESSAGE_DELAY` | 30,000 ms         | Delay entre mensajes al mismo número         |
| `MAX_PER_HOUR`             | 10 mensajes       | Límite por usuario por hora                  |
| `MAX_PER_DAY`              | 50 mensajes       | Límite por usuario por día                   |
| `BUSINESS_HOURS_START`     | 7:00 AM           | Inicio horario comercial                     |
| `BUSINESS_HOURS_END`       | 10:00 PM          | Fin horario comercial                        |
| `DAILY_COMPANY_LIMIT`      | 500 mensajes      | Límite diario por empresa                    |

### Integración con LiveConnect

LiveConnect se conectará a esta API mediante:

1. **HTTP REST**: Para enviar mensajes, consultar estados, obtener QR
2. **Webhooks**: La API notifica a LiveConnect cuando llega un mensaje nuevo
3. **Socket.io**: Eventos en tiempo real para el inbox (mensaje recibido, leído, estado de conexión)

```php
// Ejemplo de servicio Laravel para comunicarse con la API
// app/Services/WhatsAppApiService.php

class WhatsAppApiService
{
    public function sendMessage(string $to, string $message, Company $company): array
    {
        return Http::withHeaders([
            'X-API-Key'    => $company->whatsapp_api_key,
            'X-Company-Id' => $company->id,
        ])->post("{$this->baseUrl}/api/whatsapp/send", [
            'to'      => $to,
            'message' => $message,
        ])->json();
    }

    public function getStatus(Company $company): array
    {
        return Http::withHeaders([
            'X-API-Key'    => $company->whatsapp_api_key,
            'X-Company-Id' => $company->id,
        ])->get("{$this->baseUrl}/api/whatsapp/status")->json();
    }

    public function getQrCode(Company $company): array
    {
        return Http::withHeaders([
            'X-API-Key'    => $company->whatsapp_api_key,
            'X-Company-Id' => $company->id,
        ])->get("{$this->baseUrl}/api/whatsapp/qr")->json();
    }
}
```

### Lo que nos ahorra la API existente

| Tarea                                    | Tiempo estimado ahorrado |
| ---------------------------------------- | ------------------------ |
| Integración con protocolo WhatsApp       | ~3 semanas               |
| Sistema multi-empresa                    | ~2 semanas               |
| Anti-bloqueo y rate limiting             | ~1 semana                |
| Sistema de colas para mensajes masivos   | ~1 semana                |
| WebSockets para tiempo real              | ~1 semana                |
| **Total ahorrado**                       | **~8 semanas**           |

---

## 📅 Roadmap por Fases (Actualizado)

### Fase 1 — MVP (4-5 semanas) ⚡ *Acelerado gracias a la API existente*

- [ ] Extraer WhatsApp API v2 como microservicio independiente en `liveconnect/whatsapp-api/`
- [ ] Crear proyecto Laravel 11 (LiveConnect Backend)
- [ ] Servicio `WhatsAppApiService` para comunicación con la API Node.js
- [ ] Inbox unificado con asignación manual de agentes
- [ ] Módulo de contactos básico + historial de conversaciones
- [ ] Autenticación multi-tenant (empresas, agentes, supervisores)
- [ ] Recepción de webhooks desde la API de WhatsApp
- [ ] Notificaciones en tiempo real vía Socket.io / Laravel Echo
- [ ] Panel de administración básico
- [ ] Vinculación de WhatsApp por QR desde el dashboard

### Fase 2 — Automatización (6-8 semanas)

- [ ] Chatbot builder con flujos básicos (menús, preguntas, derivación)
- [ ] Respuestas rápidas y plantillas de mensajes
- [ ] Campañas masivas con segmentación de contactos (usando QueueService existente)
- [ ] Reportes básicos (volumen, tiempos de respuesta, agentes)
- [ ] Etiquetas y categorización de conversaciones

### Fase 3 — Omnicanal + IA (6-8 semanas)

- [ ] Integración con Facebook Messenger
- [ ] Integración con Instagram DM
- [ ] Integración con Telegram
- [ ] IA conversacional (GPT / Gemini) para respuestas inteligentes
- [ ] Análisis de sentimiento en conversaciones
- [ ] Sugerencias de respuesta para agentes

### Fase 4 — Escala y Monetización (4-6 semanas)

- [ ] API pública documentada para integraciones externas
- [ ] Dashboard de supervisión avanzado (métricas en tiempo real)
- [ ] Aplicación móvil para agentes (React Native)
- [ ] Sistema de facturación y planes (modelo SaaS)
- [ ] Onboarding automatizado para nuevas empresas

---

## 🛠️ Stack Tecnológico

| Capa              | Tecnología                                                    |
| ----------------- | ------------------------------------------------------------- |
| Backend           | **Laravel 11** (PHP 8.3)                                     |
| Frontend          | **React + Vite** o **Vue 3 + Inertia**                       |
| WhatsApp API      | **Node.js + Baileys** (API v2 existente, puerto 3001)        |
| Tiempo Real       | **Socket.io** (API existente) + Laravel Echo                 |
| Base de Datos     | MySQL 8 (`liveconnect` + `larawhatsapp`) + Redis             |
| Colas             | **Bull** (API Node.js) + Laravel Horizon (Backend)           |
| IA                | OpenAI API / Google Gemini                                   |
| Infraestructura   | Docker (docker-compose.yml existente), Laravel Forge o AWS   |

---

## 🗄️ Modelo de Datos (Entidades Principales)

```
┌──────────────┐    ┌──────────────┐    ┌──────────────┐
│   tenants    │    │    users     │    │   contacts   │
│──────────────│    │──────────────│    │──────────────│
│ id           │◄──┐│ id           │    │ id           │
│ name         │   ││ tenant_id    │───►│ tenant_id    │
│ plan         │   ││ name         │    │ name         │
│ whatsapp_id  │   ││ email        │    │ phone        │
│ api_token    │   ││ role         │    │ email        │
└──────────────┘   │└──────────────┘    │ metadata     │
                   │                    └──────┬───────┘
                   │                           │
                   │    ┌──────────────┐       │
                   │    │conversations │       │
                   │    │──────────────│       │
                   └───►│ id           │◄──────┘
                        │ tenant_id    │
                        │ contact_id   │
                        │ agent_id     │
                        │ channel      │
                        │ status       │
                        └──────┬───────┘
                               │
                        ┌──────▼───────┐
                        │   messages   │
                        │──────────────│
                        │ id           │
                        │ conversation │
                        │ sender_type  │
                        │ body         │
                        │ media_url    │
                        │ status       │
                        └──────────────┘
```

---

## 💰 Modelo de Negocio (SaaS)

| Plan         | Agentes | Conversaciones/mes | Precio Sugerido |
| ------------ | ------- | ------------------- | --------------- |
| **Starter**  | 2       | 500                 | $29 USD/mes     |
| **Business** | 10      | 5,000               | $99 USD/mes     |
| **Pro**      | 25      | 15,000              | $249 USD/mes    |
| **Enterprise** | Ilimitado | Ilimitado        | Personalizado   |

---

## 📌 Consideraciones Técnicas

- **Baileys (no Meta Cloud API)**: La API existente usa el protocolo WhatsApp Web vía Baileys. No requiere cuenta de Meta Business ni aprobación de plantillas HSM, pero requiere un dispositivo vinculado por QR.
- **Sesiones por empresa**: Cada empresa necesita escanear su propio QR. Las sesiones se almacenan en `sessions/` y se reconectan automáticamente.
- **Anti-bloqueo**: El sistema existente ya protege contra bloqueos de WhatsApp con rate limits, horarios y detección de spam. Respetar estos límites al integrar.
- **Dos bases de datos**: LiveConnect usará su propia DB (`liveconnect`) y la API de WhatsApp mantiene `larawhatsapp`. Sincronización de empresas entre ambas.
- **GDPR / Protección de datos**: Implementar consentimiento explícito y políticas de retención de datos.
- **Escalabilidad**: Para múltiples empresas simultáneas, cada sesión de Baileys consume ~50-100MB de RAM. Planificar infraestructura acorde.
- **Docker ready**: La API de WhatsApp ya incluye `docker-compose.yml` y `Dockerfile` para despliegue containerizado.

---

## 📎 Referencias

- [Baileys (WhatsApp Web API)](https://github.com/WhiskeySockets/Baileys)
- [Laravel Documentation](https://laravel.com/docs)
- [Socket.io Documentation](https://socket.io/docs/v4/)
- [Bull Queue](https://github.com/OptimalBits/bull)
- [Telegram Bot API](https://core.telegram.org/bots/api)

---

> **Documento generado:** Febrero 2026  
> **Proyecto:** LiveConnect  
> **Estado:** Planificación
