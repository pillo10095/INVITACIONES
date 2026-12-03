<?php
/**
 * Evento Model - Updated with publication states and storage limits
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class Evento
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    /** Crear evento inicial tras pago aprobado */
    public function crearDesdeOrden(int $ordenId, int $usuarioId, int $plantillaId, string $slugUrl): int|false
    {
        $stmt = $this->db->prepare("SELECT nombre FROM plantillas WHERE id = ?");
        $stmt->execute([$plantillaId]);
        $plantilla = $stmt->fetch();
        $tituloDefecto = $plantilla['nombre'] ?? 'Mi Evento';
        
        $stmt = $this->db->prepare(
            "INSERT INTO eventos (orden_id, usuario_id, plantilla_id, slug_url, titulo_evento, fecha_evento, datos_extra_json, estado_publicacion, max_fotos) 
             VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY), '{}', 'borrador', 150)"
        );
        
        try {
            $stmt->execute([$ordenId, $usuarioId, $plantillaId, $slugUrl, $tituloDefecto]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') return false;
            throw $e;
        }
    }

    /** Obtener evento por ID (con plantilla y owner) */
    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT e.*, p.nombre as plantilla_nombre, p.carpeta_tema, p.categoria
             FROM eventos e
             JOIN plantillas p ON e.plantilla_id = p.id
             WHERE e.id = ?"
        );
        $stmt->execute([$id]);
        $evento = $stmt->fetch();
        
        if ($evento) {
            $evento['datos_extra'] = $evento['datos_extra_json'] ? json_decode($evento['datos_extra_json'], true) ?? [] : [];
            // Calcular stats de pases
            $evento['stats_pases'] = $this->calcularStatsPases($id);
        }
        return $evento ?: null;
    }

    /** Obtener evento por slug (vista pública) - solo si publicado y activo */
    public function obtenerPorSlug(string $slug): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT e.*, p.nombre as plantilla_nombre, p.carpeta_tema, p.categoria
             FROM eventos e
             JOIN plantillas p ON e.plantilla_id = p.id
             WHERE e.slug_url = ? AND e.activo = 1 AND e.estado_publicacion = 'publicado'"
        );
        $stmt->execute([$slug]);
        $evento = $stmt->fetch();
        
        if ($evento) {
            $evento['datos_extra'] = $evento['datos_extra_json'] ? json_decode($evento['datos_extra_json'], true) ?? [] : [];
        }
        return $evento ?: null;
    }

    /** Obtener eventos de un usuario (panel cliente) */
    public function obtenerPorUsuario(int $usuarioId): array
    {
        $stmt = $this->db->prepare(
            "SELECT e.*, p.nombre as plantilla_nombre, p.imagen_preview, o.estado_pago,
                    e.estado_publicacion, e.max_fotos, e.fotos_actuales
             FROM eventos e
             JOIN plantillas p ON e.plantilla_id = p.id
             JOIN ordenes o ON e.orden_id = o.id
             WHERE e.usuario_id = ?
             ORDER BY e.fecha_evento DESC"
        );
        $stmt->execute([$usuarioId]);
        return $stmt->fetchAll();
    }

    /** Actualizar datos del evento (editor) - validar ownership */
    public function actualizar(int $id, int $usuarioId, array $datos): array
    {
        $campos = [];
        $valores = [];
        
        $permitidos = [
            'titulo_evento', 'fecha_evento', 'lugar_ceremonia', 'link_maps_ceremonia',
            'lugar_recepcion', 'link_maps_recepcion', 'mensaje_bienvenida', 
            'datos_extra_json', 'estado_publicacion', 'max_fotos'
        ];
        
        foreach ($permitidos as $campo) {
            if (isset($datos[$campo])) {
                $campos[] = "$campo = ?";
                $valores[] = $datos[$campo];
            }
        }
        
        if (empty($campos)) return ['success' => false, 'errores' => ['general' => 'Sin cambios']];
        
        // Validar max_fotos no sea menor a fotos_actuales
        if (isset($datos['max_fotos'])) {
            $stmt = $this->db->prepare("SELECT fotos_actuales FROM eventos WHERE id = ?");
            $stmt->execute([$id]);
            $actual = $stmt->fetch();
            if ($actual && $datos['max_fotos'] < $actual['fotos_actuales']) {
                return ['success' => false, 'errores' => ['max_fotos' => "No puede ser menor a {$actual['fotos_actuales']} fotos actuales"]];
            }
        }
        
        $valores[] = $id;
        $valores[] = $usuarioId; // Ownership check
        $sql = "UPDATE eventos SET " . implode(', ', $campos) . " WHERE id = ? AND usuario_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute($valores);
        
        if (!$ok || $stmt->rowCount() === 0) {
            return ['success' => false, 'errores' => ['general' => 'Evento no encontrado o sin permisos']];
        }
        return ['success' => true];
    }

    /** Generar slug único basado en título */
    public function generarSlugUnico(string $titulo): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $titulo), '-'));
        $base = substr($base, 0, 120);
        
        $slug = $base;
        $contador = 1;
        
        while ($this->slugExiste($slug)) {
            $slug = $base . '-' . $contador;
            $contador++;
        }
        
        return $slug;
    }

    /** Verificar si slug existe */
    public function slugExiste(string $slug): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM eventos WHERE slug_url = ? LIMIT 1");
        $stmt->execute([$slug]);
        return (bool)$stmt->fetch();
    }

    /** Cambiar estado activo/suspendido (admin) */
    public function cambiarEstado(int $id, bool $activo): array
    {
        $stmt = $this->db->prepare("UPDATE eventos SET activo = ? WHERE id = ?");
        $ok = $stmt->execute([$activo ? 1 : 0, $id]);
        return ['success' => $ok];
    }

    /** Cambiar estado publicación (cliente) */
    public function cambiarPublicacion(int $id, int $usuarioId, string $estado): array
    {
        $estadosValidos = ['borrador', 'publicado', 'pausado'];
        if (!in_array($estado, $estadosValidos)) {
            return ['success' => false, 'errores' => ['estado' => 'Estado inválido']];
        }
        
        $stmt = $this->db->prepare("UPDATE eventos SET estado_publicacion = ? WHERE id = ? AND usuario_id = ?");
        $ok = $stmt->execute([$estado, $id, $usuarioId]);
        
        if (!$ok || $stmt->rowCount() === 0) {
            return ['success' => false, 'errores' => ['general' => 'Evento no encontrado']];
        }
        return ['success' => true];
    }

    /** Obtener stats de pases para un evento */
    public function calcularStatsPases(int $eventoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT 
                COUNT(*) as total_invitados,
                SUM(pases_asignados) as total_pases,
                SUM(pases_confirmados) as pases_confirmados,
                SUM(CASE WHEN estado_rsvp = 'confirmado' THEN 1 ELSE 0 END) as familias_confirmadas,
                SUM(CASE WHEN estado_rsvp = 'declinado' THEN 1 ELSE 0 END) as familias_declinadas,
                SUM(CASE WHEN estado_rsvp = 'pendiente' THEN 1 ELSE 0 END) as familias_pendientes
             FROM invitados WHERE evento_id = ?"
        );
        $stmt->execute([$eventoId]);
        $stats = $stmt->fetch() ?? [];
        $stats['pases_pendientes'] = ($stats['total_pases'] ?? 0) - ($stats['pases_confirmados'] ?? 0);
        return $stats;
    }

    // --- Admin ---

    public function listarTodos(int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->db->prepare(
            "SELECT e.*, p.nombre as plantilla_nombre, u.nombre as usuario_nombre, u.email as usuario_email, o.estado_pago
             FROM eventos e
             JOIN plantillas p ON e.plantilla_id = p.id
             JOIN usuarios u ON e.usuario_id = u.id
             JOIN ordenes o ON e.orden_id = o.id
             ORDER BY e.fecha_evento DESC LIMIT ? OFFSET ?"
        );
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    public function contar(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM eventos");
        return (int)$stmt->fetchColumn();
    }

    /** Verificar límite de fotos antes de subir */
    public function verificarLimiteFotos(int $eventoId): array
    {
        $stmt = $this->db->prepare("SELECT max_fotos, fotos_actuales, estado_publicacion, activo FROM eventos WHERE id = ?");
        $stmt->execute([$eventoId]);
        $evento = $stmt->fetch();
        
        if (!$evento) return ['ok' => false, 'error' => 'Evento no encontrado'];
        if (!$evento['activo']) return ['ok' => false, 'error' => 'Evento suspendido'];
        if ($evento['estado_publicacion'] === 'pausado') return ['ok' => false, 'error' => 'Evento pausado'];
        if ($evento['fotos_actuales'] >= $evento['max_fotos']) {
            return ['ok' => false, 'error' => "Límite de {$evento['max_fotos']} fotos alcanzado"];
        }
        return ['ok' => true, 'disponibles' => $evento['max_fotos'] - $evento['fotos_actuales']];
    }
}