# SAS Invitaciones - SaaS de Invitaciones Digitales

Plataforma completa para venta y gestión de invitaciones digitales interactivas para eventos (Bodas, XV Años, Bautizos, Infantiles) en México. **Listo para producción**.

## 🎯 Características Principales

### 3 Roles Diferenciados
| Rol | Descripción |
|-----|-------------|
| **Administrador** | Gestiona catálogo, órdenes, pagos, métricas, webhooks MP, suspende/reactiva invitaciones |
| **Cliente (Anfitrión)** | Compra plantilla, personaliza evento, gestiona invitados/pases, modera álbum, check-in día del evento |
| **Invitado** | Accede vía link único (sin login), ve invitación personalizada, confirma asistencia (RSVP) con acompañantes, sube fotos, pase digital con QR |

### Funcionalidades Core (Prompts 1-7 implementados)
- 🛍️ **Tienda pública** con catálogo filtrado por categoría (Prompt 1)
- 💳 **Pagos con Mercado Pago** (Checkout Pro, MXN, Webhooks HMAC + Idempotencia) (Prompt 2)
- ✏️ **Editor visual** de invitación con vista previa en vivo + estado publicación + límite fotos (Prompt 3)
- 👥 **Gestor de invitados** con pases por familia, links únicos, WhatsApp, acompañantes con restricciones (Prompt 3)
- 📍 **Mapas GPS** integrados (Google Maps)
- 📱 **Confirmación RSVP** con acompañantes y restricciones alimenticias (Prompt 4)
- 📸 **Álbum colaborativo** con aprobación, límites de almacenamiento, descarga ZIP (Prompt 4)
- 🎵 **Música de fondo** y cuenta regresiva automática
- 🎫 **Pase Digital con QR** + Check-in día del evento optimizado móvil (Prompt 6)
- 🔐 **Recuperación de contraseña** con token expirable 1h (Prompt 7)
- 💰 **Vistas de retorno MP**: éxito, pendiente (OXXO/SPEI), error con mensajes amigables (Prompt 7)
- 🔒 **Privacidad álbum**: fotos solo visibles tras aprobación del cliente (Prompt 7)
- 📊 **Admin Dashboard**: métricas, CRUD plantillas, órdenes, eventos, webhooks logs (Prompt 5)

## 🛡️ Seguridad de Producción

| Capa | Implementación |
|------|----------------|
| **Webhook MP** | Validación HMAC SHA256 (x-signature), consulta API real, idempotencia por `mp_payment_id`, logs de auditoría |
| **Pagos pendientes** | Soporte OXXO/SPEI - no activa evento hasta `approved` |
| **Slugs/Tokens** | Colisiones evitadas: slugs con sufijo numérico, tokens 64 chars (32 bytes random) |
| **Subida fotos** | Validación MIME real (`finfo`), EXIF orientation fix, resize 1920px, WebP 82%, límite por evento |
| **Auth** | `password_hash`/`verify` (bcrypt cost 12), session hardening, reset token SHA256 + expiración 1h |
| **Ownership** | Todas las queries validan `usuario_id` (WHERE ... AND usuario_id = ?) |
| **Headers** | CSP, HSTS, X-Frame-Options, X-Content-Type-Options en `.htaccess` |

## 🛠 Stack Tecnológico

| Capa | Tecnología |
|------|------------|
| **Frontend** | HTML5 + Tailwind CSS (CDN) + Vanilla JS (ES6) + Alpine.js |
| **Backend** | PHP 8.2+ (Puro, sin framework) + PDO + MVC ligero |
| **Base de Datos** | MySQL 8.0 (utf8mb4) - 8 tablas + triggers + vistas |
| **Pagos** | Mercado Pago SDK PHP (`mercadopago/dx-php` v3) |
| **Imágenes** | GD Library (resize, EXIF fix, compresión, WebP) |
| **Archivos** | ZipArchive (descarga álbum) |
| **QR Codes** | qrcode.js (CDN) |

## 📁 Estructura del Proyecto

```
sasinvitacion/
├── public/                 # Document Root (apuntar VH aquí)
│   ├── index.php          # Frontpage/Tienda (Prompt 1)
│   ├── invitacion.php     # Vista invitado + QR + RSVP + Fotos (Prompt 4, 6)
│   ├── crear_preferencia.php  # Endpoint AJAX MP
│   ├── webhook_mercadopago.php # Webhook HMAC + Idempotencia
│   ├── rsvp.php           # Endpoint RSVP con acompañantes
│   ├── subir_foto.php     # Endpoint subida con validaciones
│   ├── api_fotos.php      # API galería pública
│   ├── recuperar_password.php    # Solicitud reset (Prompt 7)
│   ├── restablecer_password.php  # Formulario reset token (Prompt 7)
│   ├── pago_exito.php     # Retorno approved (Prompt 7)
│   ├── pago_pendiente.php # Retorno pending OXXO/SPEI (Prompt 7)
│   ├── pago_error.php     # Retorno rejected con mensajes amigables (Prompt 7)
│   └── assets/img/        # Previews plantillas (SVG placeholder)
├── src/                   # Código fuente (fuera de document root)
│   ├── Controller/ (7)    # Auth, Plantilla, Orden, Evento, Invitado, Foto, Confirmacion
│   ├── Model/ (7)         # Usuario, Plantilla, Orden, Evento, Invitado, FotoEvento, ConfirmacionPases, WebhookLog
│   └── Service/ (3)       # MercadoPago, Image (GD+EXIF), Zip
├── admin/
│   └── dashboard.php      # Dashboard completo + Webhooks tab (Prompt 5)
├── cliente/
│   ├── panel.php          # 3 tabs: Editor, Invitados, Álbum + Publicación + Check-in (Prompt 3)
│   └── checkin.php        # Check-in día evento con QR + búsqueda (Prompt 6)
├── config/                # DB + MP config
├── database/
│   └── schema.sql         # DDL completo + triggers + vistas
├── uploads/eventos/       # Fotos por evento (gitignored, .htaccess protector)
├── composer.json          # mercadopago/dx-php ^3.0
├── .htaccess              # Seguridad + rewrites + CSP + upload protection
├── .gitignore
└── README.md
```

## ⚙️ Instalación y Configuración

### 1. Requisitos Previos
- PHP 8.2+ con extensiones: `pdo_mysql`, `gd`, `zip`, `json`, `mbstring`, `curl`, `openssl`, `fileinfo`
- MySQL 8.0+ / MariaDB 10.5+
- Composer 2.x
- Apache/Nginx con mod_rewrite
- Cuenta Mercado Pago (producción o sandbox)

### 2. Instalar
```bash
cd sasinvitacion
composer install
```

### 3. Base de Datos
```bash
mysql -u root -p < database/schema.sql
mysql -u root -p -e "USE invitaciones_saas; SHOW TABLES;"
```

### 4. Variables de Entorno (`.env` en raíz - **nunca commitear**)

```env
# Base de Datos
DB_HOST=localhost
DB_NAME=invitaciones_saas
DB_USER=tu_usuario
DB_PASS=tu_password_seguro

# Mercado Pago (https://www.mercadopago.com.mx/developers/panel)
MP_ACCESS_TOKEN=APP_USR-xxxxxxxxxxxxxxxx
MP_PUBLIC_KEY=APP_USR-xxxxxxxxxxxxxxxx
MP_WEBHOOK_SECRET=whsec_xxxxxxxxxxxxxxxx

# Aplicación
APP_URL=https://tudominio.com
SESSION_LIFETIME=7200

# Opcional: Forzar sandbox MP
# MP_SANDBOX=true

# Debug (solo desarrollo)
# APP_DEBUG=true
```

### 5. Virtual Host Apache
```apache
<VirtualHost *:443>
    ServerName tudominio.com
    DocumentRoot /ruta/a/sasinvitacion/public
    
    <Directory /ruta/a/sasinvitacion/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    SSLEngine on
    SSLCertificateFile /etc/ssl/certs/tudominio.com.crt
    SSLCertificateKeyFile /etc/ssl/private/tudominio.com.key
    
    ErrorLog ${APACHE_LOG_DIR}/sasinvitacion_error.log
    CustomLog ${APACHE_LOG_DIR}/sasinvitacion_access.log combined
</VirtualHost>

<VirtualHost *:80>
    ServerName tudominio.com
    Redirect permanent / https://tudominio.com/
</VirtualHost>
```

**Crítico**: `DocumentRoot` debe apuntar a `public/`, no a la raíz del proyecto.

### 6. Permisos
```bash
chmod 755 uploads/
chmod 755 uploads/eventos/
# Usuario del servidor web (www-data, apache) debe escribir en uploads/eventos/
```

### 7. Webhook Mercado Pago
En panel MP Developers:
- **URL notificación**: `https://tudominio.com/webhook_mercadopago.php`
- **Eventos**: `payment` (created, updated)
- Copiar **Secret de firma** → `MP_WEBHOOK_SECRET` en `.env`

### 8. Probar Local (ngrok para webhooks)
```bash
php -S localhost:8000 -t public
ngrok http 8000
# Copiar URL https ngrok + /webhook_mercadopago.php al panel MP
```

## 🗄 Esquema de Base de Datos (8 Tablas)

| Tabla | Propósito | Claves |
|-------|-----------|--------|
| `usuarios` | Admins y Clientes (auth + reset tokens) | PK: id, UK: email |
| `plantillas` | Catálogo tienda | PK: id |
| `ordenes` | Órdenes + pagos MP | PK: id, UK: mp_payment_id, UK: idempotency_key |
| `eventos` | Invitaciones personalizadas | PK: id, UK: slug_url |
| `invitados` | Lista invitados + tokens + pases | PK: id, UK: token_unico |
| `confirmaciones_pases` | Acompañantes + check-in | PK: id, FK: invitado_id |
| `fotos_evento` | Galería con aprobación + metadatos | PK: id |
| `webhook_logs` | Auditoría MP (7 días) | PK: id |

**Triggers automáticos**: contadores `fotos_actuales` en eventos, `pases_confirmados` en invitados.

**Vistas**: `v_eventos_stats`, `v_ordenes_detalle` para reportes.

## 🚀 Flujo de Uso Completo

```
1. Visitante → Frontpage → Filtra catálogo → Click "Comprar"
2. Si no logueado → Login/Registro → Redirige a compra
3. Crear Preferencia MP (con idempotency_key) → Redirect Checkout Pro
4. Usuario paga → MP envía Webhook → Sistema valida HMAC + consulta API:
   - approved: Actualiza orden, crea evento (borrador), genera slug único
   - pending (OXXO/SPEI): Marca orden pendiente, NO crea evento
   - rejected: Marca orden rechazada
5. Cliente accede a /cliente/panel.php → 3 tabs:
   - Editor: Personaliza + Estado publicación (borrador/publicado/pausado) + Límite fotos
   - Invitados: Agrega familias, asigna pases, genera links + botón Check-in
   - Álbum: Ve fotos, aprueba/oculta, descarga ZIP, ve límite disponible
6. Cliente comparte links únicos por WhatsApp
7. Invitado abre link → Ve invitación personalizada:
   - Banner con nombre + pases
   - Cuenta regresiva + Mapas + RSVP con acompañantes + restricciones
   - Pase Digital con QR (si confirmó)
   - Sube fotos (validación MIME + EXIF + resize + WebP + límite evento)
8. Día del evento → Cliente usa /cliente/checkin.php:
   - Lista acompañantes con búsqueda tiempo real
   - Marca ingresados (check-in) + ve stats en vivo
9. Admin en /admin/dashboard.php:
   - Métricas + CRUD Plantillas + Órdenes + Eventos + Webhooks logs
```

## 🎨 Personalización de Plantillas

Las plantillas se definen en `plantillas.carpeta_tema`. Para agregar nueva:
1. Admin → Dashboard → Plantillas → Nueva
2. Completar: nombre, categoría, precio, imagen preview, carpeta tema
3. Crear archivos tema en `public/assets/themes/tu_tema/` (pendiente implementación completa)

## 🧪 Testing Checklist Producción

- [ ] Frontpage carga, filtros JS funcionan, mockup interactivo
- [ ] Registro → Login → Redirect por rol (admin/cliente)
- [ ] Compra → MP Checkout → Webhook HMAC válido → Orden aprobada → Evento creado (borrador)
- [ ] Pago OXXO → Pendiente → Vista pago_pendiente explica 24-48h
- [ ] Panel cliente: Editor guarda, preview live, publicación funciona
- [ ] Invitados CRUD + links + botón Check-in + WhatsApp
- [ ] RSVP con acompañantes + restricciones → QR generado
- [ ] Vista invitado: Token válido → Banner + Cuenta regresiva + RSVP + Subida foto (EXIF fix)
- [ ] Álbum: Límite evento respetado, aprobación funciona, ZIP descarga
- [ ] Check-in día evento: Búsqueda + marca ingreso + stats live
- [ ] Admin: Webhooks tab muestra firma válida/inválida + reprocesar
- [ ] Recuperar contraseña: Token 1h → restablecer → login
- [ ] Seguridad: Ownership validado en todas las operaciones

## 📝 Comandos Útiles

```bash
# Instalar/actualizar dependencias
composer install --optimize-autoloader

# Ver logs PHP
tail -f /var/log/php_errors.log

# Ver logs Apache
tail -f /var/log/apache2/sasinvitacion_error.log

# Backup BD
mysqldump -u root -p invitaciones_saas > backup_$(date +%Y%m%d).sql

# Limpiar uploads antiguos (> 1 año)
find uploads/eventos -type f -mtime +365 -delete

# Ver webhooks no procesados
mysql -u root -p -e "USE invitaciones_saas; SELECT * FROM webhook_logs WHERE procesado = 0;"
```

## 🐛 Troubleshooting Común

| Problema | Solución |
|----------|----------|
| Webhook MP no llega | Verificar ngrok/URL pública, firewall, logs MP, `MP_WEBHOOK_SECRET` correcto |
| Error 500 subida foto | Verificar `upload_max_filesize`/`post_max_size` ≥ 10M, permisos `uploads/eventos/`, GD + fileinfo instalados |
| Session no persiste | Verificar `session.cookie_secure=1` (requiere HTTPS), dominio correcto, `session.use_strict_mode=1` |
| Slug duplicado | Sistema genera sufijo automático (`boda-ana-luis-2`), verificar `Evento::generarSlugUnico()` |
| MP sandbox vs prod | Credenciales correctas por entorno, `MP_SANDBOX=true` en `.env` para testing |
| QR no genera | Verificar qrcode.js carga (CDN), HTTPS requerido para `checkin_url` |
| Fotos no rotan (iPhone) | `ImageService::corregirOrientacionExif()` usa `exif_read_data()` - requiere extension `exif` |

## 📄 Licencia

MIT License.

## 🤝 Contribuir

1. Fork del proyecto
2. Crear rama feature (`git checkout -b feature/nueva-funcionalidad`)
3. Commit cambios (`git commit -am 'Agrega nueva funcionalidad'`)
4. Push a la rama (`git push origin feature/nueva-funcionalidad`)
5. Crear Pull Request

## 📞 Soporte

- **Email**: soporte@sasinvitacion.com
- **WhatsApp**: +52 1 XXXX XXXX XX
- **Issues**: GitHub Issues del repositorio

---

**Desarrollado con ❤️ para eventos inolvidables en México** 🇲🇽