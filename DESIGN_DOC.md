# Documento de Diseño Técnico - SAS Invitaciones

**Versión**: 2.0  
**Fecha**: 2025-11-20  
**Estado**: Producción Ready  
**Arquitectura**: MVC Ligero PHP 8.2 + MySQL 8.0

---

## 1. VISIÓN GENERAL DEL SISTEMA

### 1.1 Propósito
SaaS de invitaciones digitales interactivas para eventos sociales en México (bodas, XV años, bautizos, infantiles). Modelo **B2C2G** (Business → Client → Guest): la plataforma vende plantillas a anfitriones (clientes), quienes personalizan y comparten links únicos con sus invitados (sin auth).

### 1.2 Actores y Roles

| Rol | Autenticación | Permisos Principales |
|-----|---------------|---------------------|
| **Administrador** | Email + Pass (session) | CRUD Plantillas, Órdenes, Eventos, Webhooks logs, Suspender/Reactivar invitaciones, Métricas globales |
| **Cliente (Anfitrión)** | Email + Pass (session) | Panel 3 tabs: Editor (personalización + publicación + límite fotos), Invitados (CRUD + links + WhatsApp + check-in), Álbum (aprobar/eliminar + ZIP). Solo ve **sus** eventos (ownership) |
| **Invitado** | Token único en URL (sin login) | Vista invitación personalizada, RSVP con acompañantes + restricciones, Pase Digital QR, Subida fotos, Álbum público (solo aprobadas) |

### 1.3 Flujo Macro

```
Visitante → Frontpage (catálogo) → Login/Registro → Compra Plantilla
                                    ↓
                            Mercado Pago Checkout Pro
                                    ↓
                        Webhook MP (HMAC + Idempotencia + API Real)
                                    ↓
                    approved → Crea Orden + Evento (borrador) + Slug único
                    pending  → Orden pendiente (NO crea evento)
                    rejected → Orden rechazada
                                    ↓
                    Cliente → Panel → Editor (personaliza + publica)
                                    ↓
                    Cliente → Invitados (agrega familias + pases + genera links)
                                    ↓
                    Cliente comparte links por WhatsApp
                                    ↓
                    Invitado → Link único → Vista personalizada
                                    ↓
                    Invitado → RSVP (confirma pases + acompañantes + restricciones)
                                    ↓
                    Se genera Pase Digital QR + confirmaciones_pases
                                    ↓
                    Invitado → Sube fotos (validación + EXIF + WebP + límite)
                                    ↓
                    Cliente → Aprueba fotos en Álbum
                                    ↓
                    Día evento → Cliente → Check-in (QR + búsqueda + stats live)
                                    ↓
                    Post-evento → Cliente → Descarga ZIP álbum aprobado
```

---

## 2. ARQUITECTURA TÉCNICA

### 2.1 Stack Tecnológico

| Capa | Tecnología | Versión | Justificación |
|------|------------|---------|---------------|
| **Frontend** | HTML5 + Tailwind CSS (CDN) + Vanilla JS (ES6 Modules) + Alpine.js | 3.x | Zero build step, CDN-first, lightweight, reactive sin framework pesado |
| **Backend** | PHP Puro (sin framework) | 8.2+ | Control total, sin dependencias framework, deployment simple, performance nativo |
| **Database** | MySQL / MariaDB | 8.0 / 10.5+ | ACID, triggers, vistas, JSON columns, utf8mb4, probado en producción |
| **Pagos** | Mercado Pago SDK PHP | dx-php ^3.0 | Oficial, Checkout Pro, Webhooks v2 HMAC, sandbox/prod |
| **Imágenes** | GD Library | Bundled | Resize, EXIF orientation fix, compresión WebP 82%, sin binarios externos |
| **Archivos** | ZipArchive | Bundled | Streaming ZIP para descarga álbum sin memoria excesiva |
| **QR Codes** | qrcode.js (CDN) | 1.0.0 | Generación client-side, sin dependencia servidor |
| **Auth** | password_hash/verify + PHP Sessions | bcrypt cost 12 | Estándar PHP, session hardening, reset tokens SHA256 |

### 2.2 Estructura de Directorios

```
sasinvitacion/
├── public/                      # DocumentRoot (Apache/Nginx)
│   ├── index.php               # Frontpage/Tienda (Prompt 1)
│   ├── invitacion.php          # Vista invitado + QR + RSVP + Fotos (Prompts 4,6)
│   ├── crear_preferencia.php   # Endpoint AJAX MP (Prompt 2)
│   ├── webhook_mercadopago.php # Webhook HMAC + Idempotencia (Prompt 2)
│   ├── rsvp.php                # Endpoint RSVP con acompañantes (Prompt 4)
│   ├── subir_foto.php          # Endpoint upload fotos (Prompt 4)
│   ├── api_fotos.php           # API galería pública (Prompt 4)
│   ├── recuperar_password.php  # Solicitud reset (Prompt 7)
│   ├── restablecer_password.php# Formulario reset token (Prompt 7)
│   ├── pago_exito.php          # Retorno approved (Prompt 7)
│   ├── pago_pendiente.php      # Retorno pending OXXO/SPEI (Prompt 7)
│   ├── pago_error.php          # Retorno rejected mensajes amigables (Prompt 7)
│   └── assets/img/             # Previews plantillas (SVG placeholder)
├── src/                         # Código fuente (fuera de web root)
│   ├── Controller/ (7)         # Auth, Plantilla, Orden, Evento, Invitado, Foto, Confirmacion
│   ├── Model/ (7)              # Usuario, Plantilla, Orden, Evento, Invitado, FotoEvento, ConfirmacionPases, WebhookLog
│   └── Service/ (3)            # MercadoPago, Image (GD+EXIF), Zip
├── admin/
│   └── dashboard.php           # Dashboard completo + Webhooks tab (Prompt 5)
├── cliente/
│   ├── panel.php               # 3 tabs: Editor, Invitados, Álbum + Publicación + Check-in (Prompt 3)
│   └── checkin.php             # Check-in día evento con QR + búsqueda (Prompt 6)
├── config/
│   ├── db.php                  # PDO Singleton + config
│   └── mercadopago.php         # Credenciales, URLs retorno, webhook secret
├── database/
│   └── schema.sql              # DDL completo + triggers + vistas
├── uploads/eventos/            # Fotos por evento (gitignored, .htaccess protector)
├── vendor/                     # Composer dependencies
├── composer.json               # mercadopago/dx-php ^3.0, phpunit ^10
├── .htaccess                   # Seguridad + rewrites + CSP + upload protection
├── .gitignore
└── README.md
```

### 2.3 Patrones de Diseño

| Patrón | Aplicación |
|--------|------------|
| **MVC Ligero** | Controllers en `src/Controller/`, Models en `src/Model/`, Views embebidas en `.php` publics |
| **Singleton** | `Database::getInstance()` para conexión PDO única por request |
| **Service Layer** | `MercadoPagoService`, `ImageService`, `ZipService` encapsulan lógica externa/compleja |
| **Prepared Statements** | **Obligatorio** en todos los Models - cero concatenación SQL |
| **Ownership Check** | Todo Model expone métodos con `usuario_id` en WHERE (ej: `actualizar($id, $usuarioId, $datos)`) |
| **Token Unico** | `bin2hex(random_bytes(32))` = 64 chars hex, URL-safe, colisiones improbables |
| **Slug Generation** | `strtolower(preg_replace('/[^a-z0-9]+/i', '-', $titulo))` + sufijo numérico `-2`, `-3`... |
| **Idempotency Key** | `ord_{usuarioId}_{plantillaId}_{randomBytes(8)}` enviada a MP en header `Idempotency-Key` |

---

## 3. MODELO DE DATOS

### 3.1 Esquema Entidad-Relación

```
┌─────────────┐       ┌─────────────┐       ┌─────────────┐
│  usuarios   │◄──────│  ordenes    │──────►│ plantillas  │
└─────────────┘       └─────────────┘       └─────────────┘
       │                    │                    ▲
       │                    ▼                    │
       │            ┌─────────────┐              │
       │            │  eventos    │──────────────┘
       │            └─────────────┘
       │                    │
       │            ┌─────────────┐       ┌──────────────────┐
       └───────────►│ invitados   │◄──────│ confirmaciones_  │
                    └─────────────┘       │ pases            │
                          │               └──────────────────┘
                          ▼
                   ┌─────────────┐
                   │ fotos_evento│
                   └─────────────┘
```

### 3.2 Tablas Principales

| Tabla | Propósito | Claves | Índices Críticos |
|-------|-----------|--------|------------------|
| `usuarios` | Admins + Clientes | PK: `id`, UK: `email` | `idx_email`, `idx_reset_token` |
| `plantillas` | Catálogo tienda | PK: `id` | `idx_categoria_activa` |
| `ordenes` | Órdenes + Pagos MP | PK: `id`, UK: `mp_payment_id`, UK: `idempotency_key` | `idx_usuario_estado`, `idx_preference`, `idx_idempotency` |
| `eventos` | Invitaciones personalizadas | PK: `id`, UK: `slug_url` | `idx_usuario_activo`, `idx_slug`, `idx_fecha_evento` |
| `invitados` | Lista invitados + tokens + pases | PK: `id`, UK: `token_unico` | `idx_evento_estado`, `idx_token` |
| `confirmaciones_pases` | Acompañantes + check-in | PK: `id`, FK: `invitado_id` | `idx_invitado` |
| `fotos_evento` | Galería con aprobación + metadatos | PK: `id` | `idx_evento_aprobada`, `idx_invitado` |
| `webhook_logs` | Auditoría MP (7 días) | PK: `id` | `idx_recurso`, `idx_fecha`, `idx_procesado` |

### 3.3 Triggers Automáticos

```sql
-- Contador fotos en eventos (actualiza eventos.fotos_actuales)
TRIGGER trg_fotos_after_insert AFTER INSERT ON fotos_evento
TRIGGER trg_fotos_after_delete AFTER DELETE ON fotos_evento

-- Contador pases confirmados en invitados (actualiza invitados.pases_confirmados)
TRIGGER trg_confirmacion_after_insert AFTER INSERT ON confirmaciones_pases
TRIGGER trg_confirmacion_after_delete AFTER DELETE ON confirmaciones_pases
```

### 3.4 Vistas para Reportes

```sql
-- v_eventos_stats: Eventos con stats confirmación + fotos
-- v_ordenes_detalle: Órdenes con cliente + plantilla + montos
```

---

## 4. DETALLE POR MÓDULO

### 4.1 Módulo: Frontpage / Tienda (`public/index.php`)

**Tecnologías**: Alpine.js + Tailwind CDN + Vanilla JS

**Funcionalidades**:
- Hero con mockup teléfono interactivo (botones demo RSVP/Mapa funcionales)
- Catálogo plantillas con filtros por categoría (Bodas, XV Años, Bautizos, Infantil, Todas)
- Cards con ilustraciones SVG por tema, badge precio, botones "Ver Demo" + "Comprar"
- Modal demo con preview interactiva
- Modal compra → requiere login → crea preferencia MP vía AJAX
- Trust signals, sección "Cómo funciona", beneficios, pricing transparente
- Totalmente responsive, accesible (ARIA, focus-visible, semántico)

**Endpoints**:
- `GET /` → Frontpage
- `POST /public/crear_preferencia.php` → AJAX crea preferencia MP (requiere session cliente)

---

### 4.2 Módulo: Autenticación (`src/Controller/AuthController.php`)

**Flujo Registro**:
1. Validación server-side: nombre, email único, pass ≥8 chars, confirmación, teléfono opcional
2. `password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12])`
3. Insert `usuarios` (rol='cliente')
4. `session_regenerate_id(true)` → set `$_SESSION['usuario_id']`, `['usuario_nombre']`, `['usuario_rol']`
5. Redirect `/cliente/panel.php`

**Flujo Login**:
1. `buscarPorEmail()` → `password_verify()`
2. `session_regenerate_id(true)` → set session vars
3. Redirect por rol: admin → `/admin/dashboard.php`, cliente → `/cliente/panel.php`

**Guards**:
- `requerirLogin()` → redirect `/public/index.php?login=required`
- `requerirAdmin()` → verifica rol='admin' sino redirect panel cliente
- `requerirCliente()` → verifica rol='cliente' sino redirect admin

**Logout**: `session_destroy()` + nueva session limpia

---

### 4.3 Módulo: Mercado Pago (`src/Service/MercadoPagoService.php`)

**Crear Preferencia** (`crearPreferencia`):
```php
$idempotencyKey = 'ord_' . $usuarioId . '_' . $plantillaId . '_' . bin2hex(random_bytes(8));
$requestOptions->setIdempotencyKey($idempotencyKey);
$preference = $preferenceClient->create($preferenceData, $requestOptions);
// Guarda en ordenes: mp_preference_id + idempotency_key
```

**Webhook Processing** (`procesarNotificacion`):
1. **Log inmediato**: `webhook_logs` con payload raw, `firma_valida=0`, `procesado=0`
2. **Validar HMAC SHA256** (formato MP v2: `ts=timestamp,v1=signature`):
   - Parse headers `x-signature` + `x-request-id`
   - Manifest: `id:{data.id};request-id:{header};ts:{timestamp};`
   - `hash_hmac('sha256', manifest, webhook_secret)` → `hash_equals()`
   - Timestamp ≤ 5 min
3. **Consultar API Real**: `paymentClient->get($resourceId)` - **nunca confiar solo en notificación**
4. **Solo `approved` crea evento**: `pending` (OXXO/SPEI) actualiza orden a pendiente, `rejected`/`cancelled`/`refunded` marca estado
5. **Idempotencia**: Verifica `orden.mp_payment_id === resourceId` → "ya procesado"
6. **Crear evento**: `Evento::crearDesdeOrden()` con slug único generado
7. **Marcar log procesado**: `webhook_logs.procesado=1`

**Endpoints Retorno MP** (configurados en `back_urls` + `notification_url`):
- `success` → `/public/pago_exito.php` (approved)
- `pending` → `/public/pago_pendiente.php` (OXXO/SPEI)
- `failure` → `/public/pago_error.php` (rejected + mensajes amigables por `status_detail`)

---

### 4.4 Módulo: Panel Cliente (`cliente/panel.php`)

**Arquitectura**: Single-page con 3 tabs (Alpine.js `x-show`)

#### Tab 1: Editor de Invitación
- **Campos**: Título, Fecha/hora, Lugar ceremonia + Google Maps URL, Lugar recepción + Maps, Mensaje bienvenida
- **Extras JSON**: Dress code, Mesa regalos, Canción, URL Música (MP3/stream), WhatsApp contacto
- **Configuración**: Estado publicación (Borrador/Publicado/Pausado), Límite fotos (10-500, default 150)
- **Validaciones**: `max_fotos ≥ fotos_actuales`, URLs válidas, fecha formato `YYYY-MM-DD HH:MM`
- **Preview Live**: Panel derecho actualiza en tiempo real via Alpine `$watch` en cada campo
- **Persistencia**: `EventoController::actualizar()` → `Evento::actualizar()` con ownership check

#### Tab 2: Gestor de Invitados y Pases
- **Agregar**: Nombre familia + pases (1-20) → `InvitadoController::crear()` → genera `token_unico` 64 chars
- **Link único**: `https://dominio.com/invitacion.php?e={slug}&t={token}`
- **Botón WhatsApp**: `https://wa.me/?text={url_encoded_link}`
- **Tabla**: Invitado, Pases, Estado RSVP (badge), Check-in (link), Acciones (Editar/Eliminar)
- **Editar inline**: Alpine.js `x-data` por fila, valida `pases_asignados ≥ pases_confirmados`
- **Stats cards**: Total invitados, Pases totales, Familias confirmadas, Pases usados/pendientes

#### Tab 3: Álbum de Fotos
- **Lista**: Todas las fotos (aprobadas + pendientes) con badge estado
- **Aprobar/Desaprobar**: `FotoController::cambiarAprobacion()` → toggle `aprobada` (0/1)
- **Eliminar**: Borra archivo físico + registro BD
- **Descargar ZIP**: `ZipService::descargarAlbum()` → streaming `php://output`, solo fotos `aprobada=1`
- **Límite visible**: Cards muestran `X / Y disponibles`

**Navegación evento**: Selector dropdown si cliente tiene múltiples eventos (`misEventos()`)

---

### 4.5 Módulo: Vista Invitado (`public/invitacion.php`)

**Acceso**: `GET /invitacion.php?e={slug}&t={token}` (token opcional)

**Estados**:
| Token | Estado RSVP | Vista |
|-------|-------------|-------|
| Válido | Pendiente | Banner personalizado + RSVP form + Álbum + Pase QR (tras confirmar) |
| Válido | Confirmado | Banner + "✓ Confirmado" + Pase QR + Álbum + RSVP readonly |
| Válido | Declinado | Banner + "✗ No asistirá" + Álbum (sin RSVP ni QR) |
| Sin token / Inválido | - | Vista general (sin banner, sin RSVP, solo info evento + Álbum público) |

**Componentes**:
1. **Header personalizado** (si token): Nombre familia + pases asignados + badge estado RSVP
2. **Portada**: Título evento, fecha, cuenta regresiva (JS 1s update), mensaje bienvenida, botones Mapas + WhatsApp
3. **Detalles**: Ceremonia/Recepción con direcciones + links Maps
4. **Datos Extra**: Dress code, Mesa regalos, Canción (iconos dinámicos)
5. **Pase Digital QR** (si confirmado): QR generado con `qrcode.js` client-side, data: token, familia, pases, acompañantes, restricciones, `checkin_url`
6. **RSVP con Acompañantes** (si pendiente):
   - Select pases (1..pases_asignados)
   - Campos dinámicos para acompañantes (nombre + restricción alimenticia opcional)
   - Validación: `count(acompanantes) === pases - 1`
   - Botones: "Confirmar Asistencia" / "No podré asistir"
   - AJAX → `POST /public/rsvp.php`
7. **Álbum Colaborativo**:
   - Galería fotos `aprobada=1` (lazy load, aspect-square, hover zoom)
   - Upload: `<input type="file" multiple accept="image/*" capture="environment">`
   - Progress bar XMLHttpRequest, validación cliente + servidor
   - Límite respetado (`verificarLimiteFotos`)

**Música de fondo**: `<audio loop>` + botón toggle floating (si `datos_extra.musica_url`)

**Temas dinámicos**: CSS custom properties por `carpeta_tema` (boda_elegante, boda_floral, xv_brillo, xv_princesa, bautizo_angel, infantil_safari)

---

### 4.6 Módulo: RSVP Endpoint (`public/rsvp.php`)

**POST** `/public/rsvp.php` con `e={slug}&t={token}`

**Body**: `pases`, `mensaje`, `acompanantes` (JSON array), `accion=confirmar|declinar`

**Validaciones**:
- Token válido + evento coincide (`slug` match)
- `estado_rsvp === 'pendiente'`
- `1 ≤ pases ≤ pases_asignados`
- `count(acompanantes_validos) === max(0, pases - 1)`
- Nombres acompañantes no vacíos

**Transacción BD**:
1. `invitados`: `pases_confirmados`, `estado_rsvp`, `mensaje_invitado`, `fecha_confirmacion`
2. `confirmaciones_pases`: DELETE previos + INSERT nuevos (titular + acompañantes)
3. Triggers actualizan `invitados.pases_confirmados` automáticamente

---

### 4.7 Módulo: Subida Fotos (`public/subir_foto.php` + `src/Service/ImageService.php`)

**Flujo**:
1. Recibe `POST` multipart con `fotos[]`, `e={slug}`, opcional `t={token}`
2. Valida evento público + token opcional → `invitado_id`
3. **ImageService::validarArchivo()**:
   - `$_FILES['error'] === UPLOAD_ERR_OK`
   - `size ≤ 10MB`
   - Extensión permitida: jpg, jpeg, png, webp
4. **ImageService::procesar()**:
   - `finfo_file()` → MIME real (no confiar en `$_FILES['type']`)
   - `getimagesize()` → detecta corruptos
   - `imagecreatefrom{jpeg|png|webp}()`
   - **EXIF Orientation Fix** (crítico iPhone): `exif_read_data()` → rotate/flip según 8 orientaciones
   - Resize manteniendo aspect ratio ≤ 1920px
   - `imagewebp($quality=82)` → WebP
   - Nombre único: `{original}_{randomBytes(4)}.webp`
5. Guarda en `/uploads/eventos/{evento_id}/` con `.htaccess` protector
6. Registra en `fotos_evento` con `aprobada=0` (pendiente revisión cliente)
7. Trigger actualiza `eventos.fotos_actuales++`

**Seguridad**:
- MIME whitelist + GD re-encode (stripa código malicioso/EXIF)
- `.htaccess` en cada carpeta evento: `Require all denied` + `<FilesMatch "\.(webp|jpg|jpeg|png|gif)$"> Require all granted`
- Límite por evento configurable (`max_fotos`)

---

### 4.8 Módulo: Check-in (`cliente/checkin.php`)

**Acceso**: `/cliente/checkin.php?evento_id={id}` (requiere session cliente + ownership)

**Funcionalidades**:
- **Header fijo**: Título evento + stats bar (Confirmados / Ingresados / Pendientes)
- **Búsqueda tiempo real**: Debounce 300ms → AJAX `buscar` → filtra por nombre asistente O familia O restricción
- **Lista acompañantes**: Cards touch-friendly (checkbox 48x48px)
  - Nombre asistente + familia + restricción alimenticia (badge dorado)
  - Estado: Pendiente (borde dorado) / Ingresado (fondo verde + check blanco)
  - Timestamp ingreso si ya marcó
- **Optimistic UI**: Click → toggle local inmediato → POST `marcar_asistencia`/`desmarcar_asistencia` → rollback si error
- **Stats live**: Header actualiza contadores en tiempo real
- **Mobile-first**: `user-scalable=no`, theme-color, tap targets ≥44px, scroll suave

**Endpoints AJAX** (mismo archivo, POST `accion`):
- `marcar_asistencia` → `ConfirmacionPases::marcarAsistencia()` (`asistio=1, fecha_checkin=NOW()`)
- `desmarcar_asistencia` → `asistio=0, fecha_checkin=NULL`
- `buscar` → `ConfirmacionPases::buscarPorNombre()` (LIKE %termino%)

---

### 4.9 Módulo: Admin Dashboard (`admin/dashboard.php`)

**Tabs**:
1. **Plantillas**: Tabla con preview, nombre, categoría, precio, estado (Activa/Inactiva), acciones Editar/Toggle. Modal Nuevo/Editar con validaciones.
2. **Órdenes**: ID, Cliente, Plantilla, Monto, Estado (badge colores), Fecha, MP Payment ID, Idempotency Key (truncado).
3. **Eventos**: Evento, Cliente, Fecha, Plantilla, Pago, Publicación (badge), Estado Activo/Suspendido (toggle POST), Fotos (actual/max), Acciones.
4. **Ventas**: Stats por categoría + últimos 30 días (tablas).
5. **Webhooks MP**: Logs 7 días con: Fecha, Tipo Evento, Recurso ID, Firma ✓/✗, Procesado, Error, Acción "Reprocesar" (marca para revisión manual).

**Seguridad**: `AuthController::requerirAdmin()` en top. Ownership no aplica (admin ve todo).

---

### 4.10 Módulo: Recuperación Contraseña (`public/recuperar_password.php` + `public/restablecer_password.php`)

**Flujo**:
1. `recuperar_password.php`: Email → si existe, genera `tokenPlano = bin2hex(random_bytes(32))`, `tokenHash = hash('sha256', tokenPlano)`, `expires = NOW() + 1h` → guarda en `usuarios.reset_token_hash/expires` → **logea URL reset** (en prod: email real)
2. `restablecer_password.php?token={tokenPlano}`: Valida `reset_token_hash = SHA256(token) AND expires > NOW()` → form nueva pass ≥8 chars + confirm → `password_hash(cost=12)` → actualiza + **invalida token** (`NULL`) → redirect login

**Seguridad**: Mensaje genérico siempre ("Si el email existe..."), tokens SHA256 no reversibles, expiración 1h, single-use.

---

### 4.11 Módulo: Servicio Imágenes (`src/Service/ImageService.php`)

```php
const MAX_WIDTH = 1920;
const MAX_HEIGHT = 1920;
const QUALITY = 82;           // WebP
const MAX_FILE_SIZE = 10MB;
const ALLOWED_MIMES = ['image/jpeg','image/png','image/webp'];
```

**Procesamiento**:
1. `finfo_file()` → MIME real
2. `getimagesize()` → valida integridad
3. `imagecreatefrom*()` → GD resource
4. **EXIF Fix** (solo JPEG): `exif_read_data()` → 8 casos orientación → `imagecopyresampled` con transformaciones
5. Resize: `min(MAX_WIDTH/w, MAX_HEIGHT/h)` → `imagecreatetruecolor` + `imagecopyresampled`
5. Preserva transparencia PNG/WebP (`imagealphablending` + `imagesavealpha`)
6. `imagewebp($quality=82)` → archivo final
7. `.htaccess` auto-creado en carpeta evento

---

### 4.12 Módulo: ZIP Service (`src/Service/ZipService.php`)

**Streaming ZIP** (memoria constante):
```php
$zip->open('php://output', ZipArchive::CREATE | ZipArchive::OVERWRITE);
foreach ($fotos as $foto) {
    $zip->addFile($ruta_fisica, "{$familia}_{$id}.webp");
}
$zip->close();
exit;
```

**Nombres en ZIP**: `Familia_Perez_1.webp` (sanitizado + ID único)

**Fallback temporal**: `crearZipTemporal()` para álbumes muy grandes → archivo en `sys_get_temp_dir()` → descarga posterior.

---

## 5. SEGURIDAD - DEFENSA EN PROFUNDIDAD

| Capa | Implementación |
|------|----------------|
| **Autenticación** | `password_hash` bcrypt cost 12, session hardening (`session_regenerate_id`, `httponly`, `secure`, `samesite`), reset tokens SHA256 + 1h expiry |
| **Autorización** | Ownership check en **todos** Models: `WHERE ... AND usuario_id = ?` / `JOIN eventos e ON ... AND e.usuario_id = ?` |
| **Inyección SQL** | **Solo Prepared Statements** (PDO::ATTR_EMULATE_PREPARES=false) - cero concatenación |
| **XSS** | `htmlspecialchars()` en toda salida, `ENT_QUOTES` en atributos, CSP header restrictivo |
| **CSRF** | Tokens en formularios admin/cliente (pendiente implementar en todos) |
| **Subida Archivos** | MIME real (`finfo`), GD re-encode (stripa EXIF/código), extensión whitelist, tamaño 10MB, `.htaccess` ejecución PHP bloqueada, nombres aleatorios WebP |
| **Headers HTTP** | `.htaccess`: CSP, HSTS, X-Frame-Options=SAMEORIGIN, X-Content-Type-Options=nosniff, Referrer-Policy, Permissions-Policy |
| **HTTPS** | Obligatorio en producción (VirtualHost redirect 80→443), `session.cookie_secure=1` |
| **Webhook MP** | HMAC SHA256 validation (x-signature v2), timestamp ≤5min, consulta API real, idempotencia por `mp_payment_id`, logs auditoría 7 días |
| **Rate Limiting** | Pendiente (recomendado: nginx `limit_req_zone` en endpoints públicos) |

---

## 6. CONFIGURACIÓN DE PRODUCCIÓN

### 6.1 Variables de Entorno (`.env` - **nunca commitear**)

```env
# Base de Datos
DB_HOST=localhost
DB_NAME=invitaciones_saas
DB_USER=usuario_prod
DB_PASS=password_seguro_256_bits

# Mercado Pago (Producción)
MP_ACCESS_TOKEN=APP_USR-xxxxxxxxxxxxxxxx
MP_PUBLIC_KEY=APP_USR-xxxxxxxxxxxxxxxx
MP_WEBHOOK_SECRET=whsec_xxxxxxxxxxxxxxxx

# Aplicación
APP_URL=https://tudominio.com
SESSION_LIFETIME=7200

# Debug (SOLO desarrollo)
# APP_DEBUG=true
# MP_SANDBOX=true
```

### 6.2 VirtualHost Apache (SSL)

```apache
<VirtualHost *:443>
    ServerName tudominio.com
    DocumentRoot /ruta/sasinvitacion/public
    
    <Directory /ruta/sasinvitacion/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    SSLEngine on
    SSLCertificateFile /etc/ssl/certs/tudominio.com.crt
    SSLCertificateKeyFile /etc/ssl/private/tudominio.com.key
    
    # HSTS (descomentar tras verificar)
    # Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains; preload"
    
    ErrorLog ${APACHE_LOG_DIR}/sasinvitacion_error.log
    CustomLog ${APACHE_LOG_DIR}/sasinvitacion_access.log combined
</VirtualHost>

<VirtualHost *:80>
    ServerName tudominio.com
    Redirect permanent / https://tudominio.com/
</VirtualHost>
```

### 6.3 PHP.ini Recomendado

```ini
upload_max_filesize = 10M
post_max_size = 12M
max_execution_time = 60
max_input_time = 60
memory_limit = 256M
display_errors = Off
log_errors = On
error_log = /var/log/php_errors.log
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1
session.gc_maxlifetime = 7200
date.timezone = America/Mexico_City
```

### 6.4 Permisos Filesystem

```bash
chown -R www-data:www-data /ruta/sasinvitacion/uploads/
chmod 755 /ruta/sasinvitacion/uploads/
chmod 755 /ruta/sasinvitacion/uploads/eventos/
# Usuario web server debe escribir en uploads/eventos/
```

---

## 7. MONITOREO Y OBSERVABILIDAD

### 7.1 Logs Críticos

| Log | Ubicación | Qué Buscar |
|-----|-----------|------------|
| PHP Errors | `/var/log/php_errors.log` | Exceptions, warnings, memory limits |
| Apache Access | `/var/log/apache2/sasinvitacion_access.log` | 4xx/5xx, latencia, IPs sospechosas |
| Apache Error | `/var/log/apache2/sasinvitacion_error.log` | Config errors, SSL |
| Webhook MP | BD `webhook_logs` | `firma_valida=0`, `procesado=0`, `error_mensaje` |
| MP API | `error_log()` en `MercadoPagoService` | Fallos preferencia/pago/consulta |

### 7.2 Métricas Clave (Admin Dashboard)

- Ventas aprobadas / día / mes
- Ingresos totales MXN
- Conversión: Visitas → Compras → Pagos aprobados
- Eventos activos / publicados / pausados
- Fotos subidas / aprobadas / límite por evento
- Check-ins día del evento (real-time)
- Webhooks: % firmas válidas, tiempo procesamiento

### 7.3 Alertas Recomendadas

- Webhook `firma_valida=0` > 5/min → posible ataque / config error
- `webhook_logs.procesado=0` > 100 acumulados → revisar manual
- `eventos.fotos_actuales >= max_fotos` → cliente near limit
- PHP `memory_limit` / `max_execution_time` hits
- MySQL `max_connections` / slow queries

---

## 8. ESCALABILIDAD Y LIMITACIONES ACTUALES

### 8.1 Fortalezas Arquitectónicas
- **Stateless frontend**: CDN para assets, sin build step
- **BD normalizada**: Índices compuestos, triggers contadores, vistas reportes
- **Idempotencia MP**: Cero duplicados ante reintentos webhook
- **Streaming ZIP**: Descarga álbumes grandes sin OOM
- **Ownership en BD**: Seguridad a nivel dato, no solo app

### 8.2 Cuellos de Botella Conocidos

| Área | Límite Actual | Mitigación Futura |
|------|---------------|-------------------|
| **Subida fotos** | 10MB/file, sync PHP | Chunked upload / worker queue / S3 |
| **ZIP descarga** | `memory_limit` / `max_execution_time` | `ZipService::crearZipTemporal()` + async job |
| **Webhook MP** | Single-threaded PHP-FPM | Queue worker (Redis/RabbitMQ) + idempotency key |
| **Session storage** | File-based (default) | Redis session handler para multi-server |
| **Imágenes** | GD CPU-bound | Thumbor / imgix / Cloudinary para transformaciones |
| **BD conexiones** | `max_connections` default 151 | Pool (PdoPool) / read replicas |

### 8.3 Roadmap Técnico Sugerido

| Prioridad | Item | Esfuerzo |
|-----------|------|----------|
| **Alta** | Redis sessions + cache plantillas catálogo | Medio |
| **Alta** | Rate limiting nginx (login, RSVP, upload, webhook) | Bajo |
| **Media** | Email transaccionales (PHPMailer/SendGrid) para reset pass + confirmaciones | Medio |
| **Media** | Cola async webhooks MP (RabbitMQ/Redis) + worker | Alto |
| **Media** | S3/Cloudflare R2 para uploads + CDN imágenes | Medio |
| **Baja** | PWA (service worker + manifest) para instalable | Medio |
| **Baja** | Tests automatizados (PHPUnit + Playwright E2E) | Alto |
| **Baja** | Multi-idioma (i18n) + multi-moneda | Alto |

---

## 9. CHECKLIST DEPLOY PRODUCCIÓN

### Pre-Deploy
- [ ] `composer install --optimize-autoloader --no-dev`
- [ ] `mysql -u root -p < database/schema.sql` (solo primera vez)
- [ ] `.env` producción configurado (credenciales MP prod, DB prod, APP_URL https)
- [ ] `MP_SANDBOX` **eliminado o false**
- [ ] SSL cert válido + HSTS header (tras verificación)
- [ ] VirtualHost → `DocumentRoot /public`
- [ ] Permisos `uploads/eventos/` escritura www-data
- [ ] Webhook MP panel developers → `https://dominio.com/webhook_mercadopago.php` + eventos `payment`
- [ ] `MP_WEBHOOK_SECRET` copiado de panel MP a `.env`
- [ ] Admin pass default cambiado (`admin@sasinvitacion.com` / `admin123` → seguro)
- [ ] `.gitignore` incluye `.env`, `uploads/`, `vendor/`, `*.log`

### Post-Deploy (Día 0)
- [ ] Compra test $1 MXN tarjeta real → verifica flujo completo
- [ ] Webhook MP recibido → `webhook_logs` firma válida + procesado
- [ ] Evento creado en borrador → cliente accede panel → edita → publica
- [ ] Invitado RSVP → QR generado → check-in funciona
- [ ] Subida foto → EXIF fix verificado (iPhone) → aprobación → visible
- [ ] Descarga ZIP → archivo íntegro
- [ ] SSL Labs test → A+ rating
- [ ] Log rotation configurado (`logrotate` php_errors.log)
- [ ] Backups BD automatizados (diarios + point-in-time)
- [ ] Monitoreo alertas activo (webhooks, errors, disk space)

---

## 10. REFERENCIAS RÁPIDAS

### 10.1 Endpoints Públicos

| Método | Ruta | Descripción | Auth |
|--------|------|-------------|------|
| GET | `/` | Frontpage/Tienda | No |
| GET | `/invitacion.php?e={slug}&t={token}` | Vista invitado | Token |
| POST | `/public/crear_preferencia.php` | AJAX crea preferencia MP | Session cliente |
| POST | `/public/webhook_mercadopago.php` | Webhook MP | Público (HMAC) |
| POST | `/public/rsvp.php` | RSVP con acompañantes | Token |
| POST | `/public/subir_foto.php` | Upload fotos invitado | Token (opcional) |
| GET | `/public/api_fotos.php?e={slug}` | API galería pública | No |
| GET/POST | `/public/recuperar_password.php` | Solicita reset | No |
| GET/POST | `/public/restablecer_password.php?token=` | Form reset | Token |
| GET | `/public/pago_exito.php` | Retorno approved | No |
| GET | `/public/pago_pendiente.php` | Retorno pending | No |
| GET | `/public/pago_error.php` | Retorno rejected | No |

### 10.2 Endpoints Protegidos

| Ruta | Rol | Descripción |
|------|-----|-------------|
| `/cliente/panel.php` | Cliente | Panel 3 tabs |
| `/cliente/checkin.php?evento_id=` | Cliente | Check-in día evento |
| `/admin/dashboard.php` | Admin | Dashboard completo |

### 10.3 Comandos Útiles

```bash
# Deploy rápido
cd /ruta/sasinvitacion && git pull && composer install --optimize-autoloader --no-dev

# Ver logs en vivo
tail -f /var/log/php_errors.log

# Backup BD
mysqldump -u root -p invitaciones_saas > backup_$(date +%Y%m%d_%H%M).sql

# Limpiar uploads antiguos (>1 año)
find uploads/eventos -type f -mtime +365 -delete

# Ver webhooks pendientes
mysql -u root -p -e "USE invitaciones_saas; SELECT * FROM webhook_logs WHERE procesado = 0 ORDER BY fecha_recibido;"

# Stats rápidos
mysql -u root -p -e "USE invitaciones_saas; SELECT * FROM v_eventos_stats ORDER BY fecha_evento DESC LIMIT 10;"
mysql -u root -p -e "USE invitaciones_saas; SELECT * FROM v_ordenes_detalle ORDER BY fecha_creacion DESC LIMIT 10;"
```

---

## 11. CONTACTO Y SOPORTE

- **Desarrollo**: [Equipo SAS Invitaciones]
- **Email**: soporte@sasinvitacion.com
- **WhatsApp**: +52 1 XXXX XXXX XX
- **Repositorio**: GitHub (privado)
- **Documentación API MP**: https://www.mercadopago.com.mx/developers/es/reference

---

**Fin del Documento de Diseño**  
*Generado automáticamente desde código base v2.0 - 2025-11-20*