-- sasinvitacion Database Schema v2.0 - Production Ready
-- Run: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS invitaciones_saas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE invitaciones_saas;

-- ============================================
-- 1. USUARIOS (Admins y Clientes)
-- ============================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    telefono VARCHAR(20),
    rol ENUM('admin', 'cliente') DEFAULT 'cliente',
    -- Recuperación de contraseña
    reset_token_hash VARCHAR(255) NULL,
    reset_token_expires DATETIME NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_reset_token (reset_token_hash)
) ENGINE=InnoDB;

-- ============================================
-- 2. CATÁLOGO DE PLANTILLAS (Tienda)
-- ============================================
CREATE TABLE IF NOT EXISTS plantillas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    categoria ENUM('boda', 'xv_anos', 'bautizo', 'infantil', 'otro') NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10, 2) NOT NULL,
    imagen_preview VARCHAR(255) NOT NULL,
    carpeta_tema VARCHAR(100) NOT NULL,
    activa TINYINT(1) DEFAULT 1,
    INDEX idx_categoria_activa (categoria, activa)
) ENGINE=InnoDB;

-- ============================================
-- 3. ÓRDENES Y PAGOS (Mercado Pago) - CON IDEMPOTENCIA
-- ============================================
CREATE TABLE IF NOT EXISTS ordenes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    plantilla_id INT NOT NULL,
    mp_preference_id VARCHAR(255),
    mp_payment_id VARCHAR(255) NULL,
    idempotency_key VARCHAR(100) NULL,           -- Para idempotencia en webhooks
    monto DECIMAL(10, 2) NOT NULL,
    estado_pago ENUM('pendiente', 'aprobado', 'rechazado', 'cancelado', 'refunded') DEFAULT 'pendiente',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (plantilla_id) REFERENCES plantillas(id),
    UNIQUE KEY uk_mp_payment_id (mp_payment_id),
    INDEX idx_usuario_estado (usuario_id, estado_pago),
    INDEX idx_preference (mp_preference_id),
    INDEX idx_idempotency (idempotency_key)
) ENGINE=InnoDB;

-- ============================================
-- 4. EVENTOS / INVITACIONES PERSONALIZADAS
-- ============================================
CREATE TABLE IF NOT EXISTS eventos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    orden_id INT NOT NULL,
    usuario_id INT NOT NULL,
    plantilla_id INT NOT NULL,
    slug_url VARCHAR(150) UNIQUE NOT NULL,
    titulo_evento VARCHAR(150) NOT NULL,
    fecha_evento DATETIME NOT NULL,
    lugar_ceremonia VARCHAR(255),
    link_maps_ceremonia TEXT,
    lugar_recepcion VARCHAR(255),
    link_maps_recepcion TEXT,
    mensaje_bienvenida TEXT,
    datos_extra_json JSON,                        -- colores, canción, mesa regalos, dress code, etc.
    -- Control de publicación y almacenamiento
    estado_publicacion ENUM('borrador', 'publicado', 'pausado') DEFAULT 'borrador',
    max_fotos INT NOT NULL DEFAULT 150,           -- Límite almacenamiento por evento
    fotos_actuales INT NOT NULL DEFAULT 0,        -- Contador actualizado por triggers/app
    activo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (orden_id) REFERENCES ordenes(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (plantilla_id) REFERENCES plantillas(id),
    INDEX idx_usuario_activo (usuario_id, activo),
    INDEX idx_slug (slug_url),
    INDEX idx_fecha_evento (fecha_evento)
) ENGINE=InnoDB;

-- ============================================
-- 5. INVITADOS Y PASES PERSONALIZADOS
-- ============================================
CREATE TABLE IF NOT EXISTS invitados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    token_unico VARCHAR(64) UNIQUE NOT NULL,      -- 64 chars hex (32 bytes)
    nombre_familia_invitado VARCHAR(150) NOT NULL,
    pases_asignados INT NOT NULL DEFAULT 1,
    pases_confirmados INT DEFAULT 0,
    estado_rsvp ENUM('pendiente', 'confirmado', 'declinado') DEFAULT 'pendiente',
    mensaje_invitado TEXT,
    fecha_confirmacion DATETIME NULL,
    FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE,
    INDEX idx_evento_estado (evento_id, estado_rsvp),
    INDEX idx_token (token_unico)
) ENGINE=InnoDB;

-- ============================================
-- 6. CONFIRMACIONES DE PASES (Desglose por acompañante) - NUEVO
-- ============================================
CREATE TABLE IF NOT EXISTS confirmaciones_pases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invitado_id INT NOT NULL,
    nombre_asistente VARCHAR(150) NOT NULL,
    restriccion_alimenticia VARCHAR(150) NULL,    -- vegano, sin gluten, alergias, etc.
    asistio TINYINT(1) DEFAULT 0,                 -- Check-in día del evento
    fecha_checkin DATETIME NULL,
    FOREIGN KEY (invitado_id) REFERENCES invitados(id) ON DELETE CASCADE,
    INDEX idx_invitado (invitado_id)
) ENGINE=InnoDB;

-- ============================================
-- 7. GALERÍA DE FOTOS SUBIDA POR INVITADOS
-- ============================================
CREATE TABLE IF NOT EXISTS fotos_evento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    invitado_id INT NULL,                         -- Quién la subió (NULL si sin token)
    ruta_archivo VARCHAR(255) NOT NULL,
    nombre_original VARCHAR(255) NULL,
    tamanio_bytes INT NOT NULL,
    mime_type VARCHAR(50) NOT NULL,
    comentario VARCHAR(255),
    aprobada TINYINT(1) DEFAULT 0,                -- 0=pendiente revisión, 1=aprobada pública
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE,
    FOREIGN KEY (invitado_id) REFERENCES invitados(id) ON DELETE SET NULL,
    INDEX idx_evento_aprobada (evento_id, aprobada),
    INDEX idx_invitado (invitado_id)
) ENGINE=InnoDB;

-- ============================================
-- 8. LOGS DE WEBHOOKS MERCADO PAGO (Auditoría) - NUEVO
-- ============================================
CREATE TABLE IF NOT EXISTS webhook_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_tipo VARCHAR(80),                      -- payment.created, payment.updated, etc.
    recurso_id VARCHAR(100),                      -- ID del payment/preference
    firma_valida TINYINT(1) DEFAULT 0,
    payload_json LONGTEXT,
    procesado TINYINT(1) DEFAULT 0,
    error_mensaje TEXT NULL,
    fecha_recibido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recurso (recurso_id),
    INDEX idx_fecha (fecha_recibido),
    INDEX idx_procesado (procesado)
) ENGINE=InnoDB;

-- ============================================
-- DATOS SEMILLA
-- ============================================

-- Admin por defecto (password: admin123 - CAMBIAR EN PRODUCCIÓN)
INSERT IGNORE INTO usuarios (nombre, email, password_hash, rol) VALUES 
('Administrador', 'admin@sasinvitacion.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Plantillas de ejemplo
INSERT IGNORE INTO plantillas (nombre, categoria, descripcion, precio, imagen_preview, carpeta_tema) VALUES
('Elegancia Clásica', 'boda', 'Diseño atemporal con tipografía serif y detalles dorados', 1299.00, 'preview_boda_clasica.jpg', 'tema_boda_elegante'),
('Flores de Primavera', 'boda', 'Romántica con ilustraciones botánicas en acuarela', 1199.00, 'preview_boda_floral.jpg', 'tema_boda_floral'),
('XV Años Brillo', 'xv_anos', 'Moderno con efectos de luz y cuenta regresiva interactiva', 1499.00, 'preview_xv_brillo.jpg', 'tema_xv_brillo'),
('Dulce Princesa', 'xv_anos', 'Tonos pastel, coronas y animaciones suaves', 1399.00, 'preview_xv_princesa.jpg', 'tema_xv_princesa'),
('Ángel Guardián', 'bautizo', 'Diseño celestial con paleta celeste y blanca', 999.00, 'preview_bautizo_angel.jpg', 'tema_bautizo_angel'),
('Safari Infantil', 'infantil', 'Animales divertidos y colores vibrantes para niños', 899.00, 'preview_infantil_safari.jpg', 'tema_infantil_safari'),
('Invitación Clásica', 'boda', 'Editorial clásica con monograma, cuenta regresiva y RSVP interactivo', 1599.00, 'preview_boda_editorial.jpg', 'tema_boda_editorial'),
('XV Años Clásica', 'xv_anos', 'Editorial luminosa con monograma XV, cuenta regresiva y RSVP interactivo', 1599.00, 'preview_xv_clasica.jpg', 'tema_xv_clasica');

-- ============================================
-- TRIGGERS PARA CONTADORES AUTOMÁTICOS
-- ============================================

DELIMITER $$

-- Actualizar contador de fotos en eventos al insertar
CREATE TRIGGER IF NOT EXISTS trg_fotos_after_insert
AFTER INSERT ON fotos_evento
FOR EACH ROW
BEGIN
    UPDATE eventos SET fotos_actuales = fotos_actuales + 1 WHERE id = NEW.evento_id;
END$$

-- Actualizar contador de fotos en eventos al eliminar
CREATE TRIGGER IF NOT EXISTS trg_fotos_after_delete
AFTER DELETE ON fotos_evento
FOR EACH ROW
BEGIN
    UPDATE eventos SET fotos_actuales = fotos_actuales - 1 WHERE id = OLD.evento_id;
END$$

-- Actualizar pases_confirmados en invitados al insertar confirmación
CREATE TRIGGER IF NOT EXISTS trg_confirmacion_after_insert
AFTER INSERT ON confirmaciones_pases
FOR EACH ROW
BEGIN
    UPDATE invitados 
    SET pases_confirmados = (
        SELECT COUNT(*) FROM confirmaciones_pases WHERE invitado_id = NEW.invitado_id
    )
    WHERE id = NEW.invitado_id;
END$$

-- Actualizar pases_confirmados en invitados al eliminar confirmación
CREATE TRIGGER IF NOT EXISTS trg_confirmacion_after_delete
AFTER DELETE ON confirmaciones_pases
FOR EACH ROW
BEGIN
    UPDATE invitados 
    SET pases_confirmados = (
        SELECT COUNT(*) FROM confirmaciones_pases WHERE invitado_id = OLD.invitado_id
    )
    WHERE id = OLD.invitado_id;
END$$

DELIMITER ;

-- ============================================
-- VISTAS ÚTILES PARA REPORTES
-- ============================================

-- Vista: Eventos con stats de confirmación
CREATE OR REPLACE VIEW v_eventos_stats AS
SELECT 
    e.id, e.titulo_evento, e.slug_url, e.fecha_evento, e.estado_publicacion, e.max_fotos, e.fotos_actuales,
    u.nombre AS cliente_nombre, u.email AS cliente_email,
    p.nombre AS plantilla_nombre, p.categoria,
    COUNT(DISTINCT i.id) AS total_invitados,
    SUM(i.pases_asignados) AS total_pases_asignados,
    SUM(i.pases_confirmados) AS total_pases_confirmados,
    SUM(CASE WHEN i.estado_rsvp = 'confirmado' THEN 1 ELSE 0 END) AS familias_confirmadas,
    SUM(CASE WHEN i.estado_rsvp = 'declinado' THEN 1 ELSE 0 END) AS familias_declinadas,
    SUM(CASE WHEN i.estado_rsvp = 'pendiente' THEN 1 ELSE 0 END) AS familias_pendientes,
    COUNT(DISTINCT f.id) AS total_fotos_subidas,
    SUM(CASE WHEN f.aprobada = 1 THEN 1 ELSE 0 END) AS fotos_aprobadas
FROM eventos e
JOIN usuarios u ON e.usuario_id = u.id
JOIN plantillas p ON e.plantilla_id = p.id
LEFT JOIN invitados i ON e.id = i.evento_id
LEFT JOIN fotos_evento f ON e.id = f.evento_id
GROUP BY e.id;

-- Vista: Órdenes con detalles completos
CREATE OR REPLACE VIEW v_ordenes_detalle AS
SELECT 
    o.*, u.nombre AS cliente_nombre, u.email AS cliente_email,
    p.nombre AS plantilla_nombre, p.categoria, p.precio AS plantilla_precio
FROM ordenes o
JOIN usuarios u ON o.usuario_id = u.id
JOIN plantillas p ON o.plantilla_id = p.id;