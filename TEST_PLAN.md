# Plan de Pruebas End-to-End - SAS Invitaciones

**Fecha**: 2025-11-20  
**Versión**: 1.0  
**Entorno**: Desarrollo / Staging / Producción

---

## 1. PRERREQUISITOS

### 1.1 Infraestructura
- [ ] PHP 8.2+ con extensiones: `pdo_mysql`, `gd`, `zip`, `json`, `mbstring`, `curl`, `openssl`, `fileinfo`, `exif`
- [ ] MySQL 8.0+ / MariaDB 10.5+
- [ ] Composer 2.x
- [ ] Apache/Nginx con mod_rewrite
- [ ] HTTPS válido (requerido para webhooks MP y cookies seguras)
- [ ] Cuenta Mercado Pago (producción o sandbox)

### 1.2 Configuración
- [ ] `composer install --optimize-autoloader` ejecutado
- [ ] `mysql -u root -p < database/schema.sql` aplicado
- [ ] Archivo `.env` en raíz con variables:
  ```env
  DB_HOST=localhost
  DB_NAME=invitaciones_saas
  DB_USER=tu_usuario
  DB_PASS=tu_password_seguro
  MP_ACCESS_TOKEN=APP_USR-xxx
  MP_PUBLIC_KEY=APP_USR-xxx
  MP_WEBHOOK_SECRET=whsec_xxx
  APP_URL=https://tudominio.com
  SESSION_LIFETIME=7200
  # MP_SANDBOX=true  # solo para testing
  ```
- [ ] Permisos `uploads/eventos/` escritura por usuario web server
- [ ] VirtualHost apuntando a `public/` como DocumentRoot
- [ ] Webhook MP configurado en panel developers: `https://tudominio.com/webhook_mercadopago.php`

### 1.3 Datos de prueba
- [ ] Usuario admin existe: `admin@sasinvitacion.com` / `admin123` (cambiar en prod)
- [ ] 6 plantillas seed cargadas (boda x2, xv_años x2, bautizo, infantil)

---

## 2. FLUJO COMPLETO DE PRUEBAS

### FASE A: FRONTPAGE Y CATÁLOGO (Prompt 1)

| ID | Caso de Prueba | Pasos | Resultado Esperado |
|----|----------------|-------|-------------------|
| A1 | Carga inicial | 1. Abrir `https://tudominio.com/` | Hero + catálogo + filtros + demo interactiva cargan sin errores JS |
| A2 | Filtros por categoría | 1. Click "Bodas" → "XV Años" → "Bautizos" → "Infantil" → "Todas" | Grid se filtra correctamente, badge activo visual |
| A3 | Ver Demo plantilla | 1. Click "Ver Demo" en cualquier card | Modal abre con mockup teléfono funcional (botones RSVP/Mapa) |
| A4 | Comprar sin login | 1. Click "Comprar" en plantilla<br>2. No estar logueado | Redirige a login con `?login=required` |
| A5 | Registro nuevo cliente | 1. Click "Registrarse"<br>2. Completar formulario válido<br>3. Submit | Usuario creado, session iniciada, redirect a `/cliente/panel.php` |
| A6 | Login existente | 1. Login con credenciales válidas | Session iniciada, redirect por rol (admin→dashboard, cliente→panel) |
| A7 | Login fallido | 1. Credenciales inválidas | Error "Email o contraseña incorrectos" |
| A8 | Compra plantilla logueado | 1. En catálogo, click "Comprar"<br>2. Se crea preferencia MP<br>3. Redirect a Checkout Pro | URL `init_point` / `sandbox_init_point` abre MP |

**✅ Criterios de pase Fase A**: Todos los casos A1-A8 pasan, sin errores 500, JS console limpio.

---

### FASE B: MERCADO PAGO + WEBHOOK (Prompt 2)

| ID | Caso de Prueba | Pasos | Resultado Esperado |
|----|----------------|-------|-------------------|
| B1 | Pago aprobado (tarjeta) | 1. En Checkout Pro, pagar con tarjeta de prueba aprobada<br>2. MP redirect a `pago_exito.php` | `pago_exito.php` muestra "Pago Aprobado", orden en BD `estado_pago=aprobado`, evento creado en `borrador` |
| B2 | Pago pendiente (OXXO/SPEI) | 1. En Checkout Pro, elegir efectivo OXXO<br>2. MP redirect a `pago_pendiente.php` | `pago_pendiente.php` muestra instrucciones, orden `estado_pago=pendiente`, **NO** se crea evento |
| B3 | Pago rechazado | 1. Tarjeta de prueba rechazada<br>2. MP redirect a `pago_error.php` | `pago_error.php` muestra mensaje amigable según `status_detail`, orden `estado_pago=rechazado` |
| B4 | Webhook HMAC válido | 1. MP envía notificación `payment.updated` → `webhook_mercadopago.php`<br>2. Verificar logs | `webhook_logs` registra entrada, `firma_valida=1`, `procesado=1` tras validar |
| B5 | Webhook HMAC inválido | 1. Enviar POST manual con firma incorrecta | `firma_valida=0`, responde 200 OK, no procesa |
| B6 | Idempotencia webhook | 1. Reenviar misma notificación `payment_id` duplicado | Log muestra "Pago ya procesado (idempotente)", no duplica evento |
| B7 | Consulta API real | 1. Webhook recibe notificación<br>2. Sistema consulta `paymentClient->get()` | Estado confirmado contra API real, no solo notificación |
| B8 | Webhook pending → approved | 1. Pago OXXO inicial (pending)<br>2. Simular webhook `approved` posterior | Orden pasa a `aprobado`, evento se crea recién ahí |

**✅ Criterios de pase Fase B**: B1-B8 pasan. Verificar en BD: `ordenes`, `eventos`, `webhook_logs` coherentes.

---

### FASE C: PANEL CLIENTE - EDITOR (Prompt 3)

| ID | Caso de Prueba | Pasos | Resultado Esperado |
|----|----------------|-------|-------------------|
| C1 | Acceso panel | 1. Login cliente → `/cliente/panel.php` | Lista sus eventos, selector si tiene múltiples |
| C2 | Editor - Guardar datos | 1. Tab "Editor"<br>2. Completar: título, fecha, lugares, maps, mensaje, extras (dress code, mesa regalos, canción, música URL, WhatsApp)<br>3. Click "Guardar Cambios" | Datos persistidos, preview live actualiza en tiempo real |
| C3 | Editor - Estados publicación | 1. Cambiar select: Borrador → Publicado → Pausado → Borrador | `estado_publicacion` actualiza, badge header cambia, vista pública respeta estado |
| C4 | Editor - Límite fotos | 1. Cambiar "Límite de fotos" a 50 / 300 / 500<br>2. Guardar | `max_fotos` actualiza, validación no permite < fotos actuales |
| C5 | Editor - Validaciones | 1. Título vacío / fecha inválida / URL maps malformada | Errores inline, no guarda |
| C6 | Vista previa live | 1. Mientras edita, panel derecho actualiza | Cambios reflejan instantáneamente (Alpine.js watchers) |

**✅ Criterios de pase Fase C**: C1-C6 pasan. Datos en `eventos.datos_extra_json` correctos.

---

### FASE D: PANEL CLIENTE - INVITADOS (Prompt 3)

| ID | Caso de Prueba | Pasos | Resultado Esperado |
|----|----------------|-------|-------------------|
| D1 | Agregar invitado | 1. Tab "Invitados"<br>2. "Familia Pérez Gómez", 4 pases<br>3. Click "Agregar Invitado" | Invitado creado, token único 64 chars, link generado |
| D2 | Link único + WhatsApp | 1. Ver link: `https://tudominio.com/invitacion.php?e={slug}&t={token}`<br>2. Click botón WhatsApp | Abre WhatsApp con link prellenado |
| D3 | Editar invitado | 1. Click editar → cambiar nombre/pases<br>2. Guardar | Actualiza, valida pases ≥ confirmados |
| D4 | Eliminar invitado | 1. Click eliminar → confirmar | Borra invitado + confirmaciones_pases (CASCADE) |
| D5 | Stats pases | 1. Ver cards: Totales / Confirmados / Pendientes / Declinados | Números coinciden con BD |
| D6 | Botón Check-in | 1. Click "Check-in" → abre `/cliente/checkin.php?evento_id=X` | Panel check-in carga lista acompañantes |

**✅ Criterios de pase Fase D**: D1-D6 pasan. `invitados.token_unico` único, `pases_asignados` respetado.

---

### FASE E: VISTA INVITADO + RSVP (Prompt 4)

| ID | Caso de Prueba | Pasos | Resultado Esperado |
|----|----------------|-------|-------------------|
| E1 | Acceso con token válido | 1. Abrir link único invitado | Banner personalizado: "Invitación exclusiva para: Familia Pérez Gómez - 4 pases" |
| E2 | Acceso sin token (vista general) | 1. Abrir `/invitacion.php?e={slug}` (sin `&t=`) | Vista general sin banner personalizado, RSVP no disponible |
| E3 | Cuenta regresiva | 1. Verificar cuenta regresiva en portada | Días/Horas/Min/Seg actualizan cada segundo |
| E4 | Mapas GPS | 1. Click "Ceremonia" / "Recepción" | Abre Google Maps en nueva pestaña con URL correcta |
| E5 | RSVP - Confirmar 1 pase (titular) | 1. Click "Confirmar Asistencia"<br>2. Seleccionar 1 pase<br>3. Mensaje opcional<br>4. Enviar | `estado_rsvp=confirmado`, `pases_confirmados=1`, 1 acompañante auto-creado (titular) |
| E6 | RSVP - Confirmar múltiples pases + acompañantes | 1. Seleccionar 3 pases<br>2. Llenar 2 acompañantes + restricciones alimenticias<br>3. Enviar | `pases_confirmados=3`, 3 filas en `confirmaciones_pases` (titular + 2 acompañantes) |
| E7 | RSVP - Validación acompañantes | 1. Seleccionar 3 pases pero ingresar 1 solo acompañante | Error: "Debes ingresar exactamente 2 acompañantes (total 3 pases)" |
| E8 | RSVP - Declinar | 1. Click "No podré asistir" → confirmar | `estado_rsvp=declinado`, acompañantes limpiados |
| E9 | RSVP - Doble envío | 1. Confirmar → recargar → intentar confirmar de nuevo | Error: "Ya has respondido a esta invitación" |
| E10 | Pase Digital QR | 1. Tras confirmar, sección "Tu Pase Digital"<br>2. QR generado con `checkin_url` | QR visible, data incluye familia, pases, acompañantes, restricciones |
| E11 | Subida fotos | 1. Click "Subir Fotos" → seleccionar 3 imágenes (JPG/PNG/WEBP)<br>2. Ver progreso upload | Procesa: MIME real + EXIF fix + resize 1920px + WebP 82% → `fotos_evento` con `aprobada=0` |
| E12 | Validación subida fotos | 1. Subir archivo >10MB / .php / .exe / corrupto | Error amigable, no sube |
| E13 | Límite fotos evento | 1. Subir hasta `max_fotos`<br>2. Intentar una más | Error: "Límite de X fotos alcanzado" |
| E14 | Álbum colaborativo | 1. Ver galería (solo fotos `aprobada=1`)<br>2. Como cliente, aprobar fotos en panel | Fotos aprobadas aparecen en vista invitado |

**✅ Criterios de pase Fase E**: E1-E14 pasan. Token 64 chars, QR funcional, EXIF corregido (foto iPhone rota se ve bien).

---

### FASE F: ÁLBUM + CHECK-IN (Prompts 4, 6)

| ID | Caso de Prueba | Pasos | Resultado Esperado |
|----|----------------|-------|-------------------|
| F1 | Panel cliente - Álbum | 1. Tab "Álbum"<br>2. Ver fotos pendientes/aprobadas<br>3. Click aprobar/desaprobar<br>4. Click descargar ZIP | ZIP contiene solo fotos aprobadas, nombres: `Familia_Perez_1.webp` |
| F2 | ZIP streaming | 1. Álbum grande (50+ fotos)<br>2. Descargar ZIP | Descarga inicia sin timeout, memoria controlada |
| F3 | Check-in - Lista completa | 1. `/cliente/checkin.php?evento_id=X`<br>2. Ver todos acompañantes con familia, restricciones | Cards muestran: nombre, familia, badge Pendiente/Ingresado, restricción si tiene |
| F4 | Check-in - Búsqueda tiempo real | 1. Escribir "Pérez" / "Juan" / "vegano" | Filtra lista en <300ms debounce |
| F5 | Check-in - Marcar ingreso | 1. Click checkbox acompañante pendiente | Optimistic UI: badge → "Ingresado" verde, stats actualizan, POST `/cliente/checkin.php` `marcar_asistencia` |
| F6 | Check-in - Desmarcar | 1. Click checkbox ya ingresado | Revierte a "Pendiente", stats actualizan |
| F7 | Check-in - Stats live | 1. Ver header: Confirmados / Ingresados / Pendientes | Números coinciden con acciones |
| F8 | Check-in - Mobile UX | 1. Probar en móvil (Chrome DevTools device toolbar)<br>2. Touch targets ≥44px, scroll suave | Usable sin zoom horizontal |

**✅ Criterios de pase Fase F**: F1-F8 pasan. ZIP sin archivos faltantes, check-in instantáneo.

---

### FASE G: ADMIN DASHBOARD (Prompt 5)

| ID | Caso de Prueba | Pasos | Resultado Esperado |
|----|----------------|-------|-------------------|
| G1 | Acceso admin | 1. Login admin → `/admin/dashboard.php` | Métricas cards: Clientes, Ventas, Ingresos, Eventos Activos, Órdenes Pendientes, Webhooks 7d |
| G2 | Tab Plantillas - CRUD | 1. Ver tabla con preview, nombre, categoría, precio, estado<br>2. Click editar → modificar → guardar<br>3. Click nuevo → crear plantilla<br>4. Click desactivar/activar | Cambios persisten, validaciones precio/categoría/carpeta tema |
| G3 | Tab Órdenes | 1. Ver: ID, Cliente, Plantilla, Monto, Estado, Fecha, MP Payment ID, Idempotency Key | Datos correctos, estados con badges colores |
| G4 | Tab Eventos | 1. Ver: Evento, Cliente, Fecha, Plantilla, Pago, Publicación, Estado, Fotos (actual/max)<br>2. Click Suspender/Reactivar | `activo` toggle funciona, valida ownership |
| G5 | Tab Ventas | 1. Ver por categoría + últimos 30 días | Gráficos/tablas con datos reales |
| G6 | Tab Webhooks MP | 1. Ver: Fecha, Tipo Evento, Recurso ID, Firma ✓/✗, Procesado, Error<br>2. Click "Reprocesar" en no procesado | Logs 7 días, firma validada, reproceso marca para revisión manual |
| G7 | Seguridad admin | 1. Intentar acceder `/admin/dashboard.php` como cliente | Redirect a panel cliente con error |

**✅ Criterios de pase Fase G**: G1-G7 pasan. Solo admin ve dashboard.

---

### FASE H: RECUPERACIÓN CONTRASEÑA (Prompt 7)

| ID | Caso de Prueba | Pasos | Resultado Esperado |
|----|----------------|-------|-------------------|
| H1 | Solicitar reset | 1. `/public/recuperar_password.php`<br>2. Email existente<br>3. Submit | Mensaje genérico "Si el email existe...", log muestra URL reset con token |
| H2 | Token válido (1h) | 1. Abrir link del log: `/public/restablecer_password.php?token=...`<br>2. Nueva pass 8+ chars + confirmar<br>3. Submit | Pass actualizada, token invalidado (`reset_token_hash=NULL`), redirect login |
| H3 | Token expirado (>1h) | 1. Esperar 1h+ o manipular BD `reset_token_expires`<br>2. Abrir link | Error "Enlace inválido o expirado", link a solicitar nuevo |
| H4 | Token inválido | 1. Token aleatorio | Mismo error genérico (no revela si usuario existe) |
| H5 | Pass corta / mismatch | 1. <8 chars / pass ≠ confirm | Error inline correspondiente |

**✅ Criterios de pase Fase H**: H1-H5 pasan. Bcrypt cost 12, tokens SHA256.

---

### FASE I: SEGURIDAD TRANSVERSAL

| ID | Caso de Prueba | Pasos | Resultado Esperado |
|----|----------------|-------|-------------------|
| I1 | Ownership validation | 1. Como cliente A, intentar editar evento de cliente B (cambiar `evento_id` en URL/POST) | Error "Evento no encontrado o sin permisos", rowCount=0 |
| I2 | SQL Injection | 1. En inputs: `' OR 1=1--`, `'; DROP TABLE usuarios;--` | Tratados como strings literales (prepared statements) |
| I3 | XSS en inputs | 1. `<script>alert(1)</script>` en nombre invitado / mensaje RSVP | Escapado con `htmlspecialchars` en salida |
| I4 | Subida maliciosa | 1. `shell.php.jpg` con contenido PHP<br>2. `.htaccess` en uploads | GD re-encode → WebP (stripa EXIF/código), .htaccess bloquea ejecución PHP |
| I5 | Session fixation | 1. Login → verificar `session_regenerate_id(true)` | Session ID cambia tras login |
| I6 | Headers seguridad | 1. `curl -I https://tudominio.com/` | CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy presentes |
| I7 | HTTPS enforzado | 1. Acceder por HTTP | Redirect 301 a HTTPS (configurado en VirtualHost) |
| I8 | Cookies seguras | 1. Verificar `Set-Cookie` headers | `HttpOnly; Secure; SameSite=Lax` (o Strict) |

**✅ Criterios de pase Fase I**: I1-I8 pasan. Sin vulnerabilidades OWASP Top 10 básicas.

---

## 3. MATRIZ DE TRAZABILIDAD PROMPTS ↔ TESTS

| Prompt | Funcionalidad | Tests Relacionados |
|--------|---------------|-------------------|
| 1 | Frontpage/Tienda | A1-A8 |
| 2 | Backend/Auth/MP/Webhooks | B1-B8, C1 (login), G1-G7 (admin) |
| 3 | Panel Cliente (Editor/Invitados) | C1-C6, D1-D6 |
| 4 | Vista Invitado/RSVP/Álbum/Fotos | E1-E14, F1-F2 |
| 5 | Admin Dashboard | G1-G7 |
| 6 | Pase Digital QR + Check-in | E10, F3-F8 |
| 7 | Recuperación Pass + Vistas MP | H1-H5, B2-B3 |

---

## 4. REPORTE DE EJECUCIÓN

### 4.1 Plantilla de Reporte

```markdown
# Reporte de Pruebas - SAS Invitaciones
**Fecha**: YYYY-MM-DD
**Entorno**: Desarrollo / Staging / Producción
**Ejecutor**: [Nombre]
**Versión deploy**: [Git commit / tag]

## Resumen
- Total casos: 63
- Pasados: [X]
- Fallados: [Y]
- Bloqueados: [Z]
- No aplicables: [N]

## Detalle por Fase
| Fase | Total | Pass | Fail | Block | Notas |
|------|-------|------|------|-------|-------|
| A - Frontpage | 8 |  |  |  |  |
| B - MP/Webhook | 8 |  |  |  |  |
| C - Editor | 6 |  |  |  |  |
| D - Invitados | 6 |  |  |  |  |
| E - Invitado/RSVP | 14 |  |  |  |  |
| F - Álbum/Check-in | 8 |  |  |  |  |
| G - Admin | 7 |  |  |  |  |
| H - Reset Pass | 5 |  |  |  |  |
| I - Seguridad | 8 |  |  |  |  |

## Defectos Encontrados
| ID | Fase | Severidad | Descripción | Pasos Repro | Estado |
|----|------|-----------|-------------|-------------|--------|
| DEF-001 |  |  |  |  | Open/Fixed/Verified |

## Evidencias
- Screenshots: [carpeta/links]
- Logs BD: [queries relevantes]
- Logs MP: [webhook_logs IDs]
```

---

## 5. COMANDOS ÚTILES PARA TESTING

```bash
# Ver logs PHP en tiempo real
tail -f /var/log/php_errors.log

# Ver webhooks recibidos
mysql -u root -p -e "USE invitaciones_saas; SELECT id, evento_tipo, recurso_id, firma_valida, procesado, error_mensaje, fecha_recibido FROM webhook_logs ORDER BY id DESC LIMIT 20;"

# Ver órdenes y estados
mysql -u root -p -e "USE invitaciones_saas; SELECT id, usuario_id, plantilla_id, estado_pago, mp_payment_id, idempotency_key FROM ordenes ORDER BY id DESC LIMIT 10;"

# Ver eventos creados
mysql -u root -p -e "USE invitaciones_saas; SELECT id, slug_url, titulo_evento, estado_publicacion, activo, max_fotos, fotos_actuales FROM eventos ORDER BY id DESC LIMIT 10;"

# Ver invitados y tokens
mysql -u root -p -e "USE invitaciones_saas; SELECT id, evento_id, token_unico, nombre_familia_invitado, pases_asignados, pases_confirmados, estado_rsvp FROM invitados ORDER BY id DESC LIMIT 20;"

# Ver confirmaciones (acompañantes + check-in)
mysql -u root -p -e "USE invitaciones_saas; SELECT cp.*, i.nombre_familia_invitado FROM confirmaciones_pases cp JOIN invitados i ON cp.invitado_id = i.id ORDER BY cp.id DESC LIMIT 30;"

# Ver fotos subidas
mysql -u root -p -e "USE invitaciones_saas; SELECT id, evento_id, ruta_archivo, aprobada, tamanio_bytes, mime_type FROM fotos_evento ORDER BY id DESC LIMIT 20;"

# Simular webhook MP local (ngrok)
ngrok http 8000
# Copiar URL https + /webhook_mercadopago.php a panel MP Developers

# Probar webhook manualmente (curl)
curl -X POST https://tudominio.com/webhook_mercadopago.php \
  -H "Content-Type: application/json" \
  -H "X-Signature: ts=1234567890,v1=invalid" \
  -H "X-Request-ID: test-123" \
  -d '{"topic":"payment","id":"123456789","type":"payment.updated"}'

# Limpiar uploads de prueba
find uploads/eventos -type f -name "*.webp" -mtime +1 -delete
```

---

## 6. CRITERIOS DE ACEPTACIÓN GLOBAL (GO/NO-GO)

### 🟢 GO - Deploy a Producción
- [ ] Todas las fases A-I: **100% Pass**
- [ ] 0 defectos Severidad Crítica/Alta abiertos
- [ ] Webhook MP en producción con secret real configurado
- [ ] HTTPS válido + HSTS preload list (opcional pero recomendado)
- [ ] Backups BD automatizados verificados
- [ ] Monitoreo logs + alertas configurado

### 🟡 CONDICIONAL - Deploy con Plan de Acción
- [ ] Defectos Menores documentados con fix en <48h
- [ ] Performance: carga frontpage <3s, RSVP <2s, upload foto <5s (10MB)
- [ ] Stress test: 50 usuarios concurrentes sin errores 500

### 🔴 NO-GO - No Deploy
- [ ] Cualquier defecto Crítico/Alta sin fix
- [ ] Webhook MP no valida HMAC en producción
- [ ] Ownership bypassable en cualquier endpoint
- [ ] Fuga de datos entre clientes (evento A ve datos evento B)

---

## 7. CHECKLIST POST-DEPLOY (DÍA 0)

- [ ] Verificar webhook MP recibe notificaciones reales (hacer compra test $1 MXN)
- [ ] Confirmar emails transaccionales llegan (si se integra mailer)
- [ ] Verificar SSL Labs A+ rating
- [ ] Confirmar `APP_URL` correcto en `.env` y panel MP
- [ ] Cambiar pass admin por defecto
- [ ] Configurar log rotation `/var/log/php_errors.log`
- [ ] Documentar credenciales MP prod en vault/1Password
- [ ] Comunicar URLs a stakeholders: tienda, panel cliente, admin