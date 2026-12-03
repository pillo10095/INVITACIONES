<?php
/**
 * Invitado Model - Updated with pass confirmations integration
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class Invitado
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    /** Generar token único de 64 caracteres (32 bytes hex) */
    private function generarToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /** Agregar invitado/familia */
    public function crear(int $eventoId, string $nombreFamilia, int $pasesAsignados = 1): array|false
    {
        $token = $this->generarToken();
        
        $intentos = 0;
        while ($this->tokenExiste($token) && $intentos < 5) {
            $token = $this->generarToken();
            $intentos++;
        }
        
        $stmt = $this->db->prepare(
            "INSERT INTO invitados (evento_id, token_unico, nombre_familia_invitado, pases_asignados) 
             VALUES (?, ?, ?, ?)"
        );
        
        try {
            $stmt->execute([$eventoId, $token, $nombreFamilia, $pasesAsignados]);
            $id = (int)$this->db->lastInsertId();
            return ['id' => $id, 'token_unico' => $token];
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /** Obtener invitado por token (vista pública) */
    public function obtenerPorToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT i.*, e.slug_url, e.titulo_evento, e.fecha_evento, e.lugar_ceremonia, e.link_maps_ceremonia,
                    e.lugar_recepcion, e.link_maps_recepcion, e.mensaje_bienvenida, e.datos_extra_json,
                    e.estado_publicacion, e.max_fotos, e.fotos_actuales,
                    p.carpeta_tema, p.categoria
             FROM invitados i
             JOIN eventos e ON i.evento_id = e.id
             JOIN plantillas p ON e.plantilla_id = p.id
             WHERE i.token_unico = ? AND e.activo = 1 AND e.estado_publicacion = 'publicado'"
        );
        $stmt->execute([$token]);
        $invitado = $stmt->fetch();
        
        if ($invitado) {
            $invitado['datos_extra'] = $invitado['datos_extra_json'] ? json_decode($invitado['datos_extra_json'], true) ?? [] : [];
            // Obtener acompañantes confirmados
            $invitado['acompanantes'] = $this->obtenerAcompanantes($invitado['id']);
        }
        
        return $invitado ?: null;
    }

    /** Obtener acompañantes confirmados de un invitado */
    public function obtenerAcompanantes(int $invitadoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM confirmaciones_pases WHERE invitado_id = ? ORDER BY id"
        );
        $stmt->execute([$invitadoId]);
        return $stmt->fetchAll();
    }

    /** Obtener invitados de un evento (panel cliente) */
    public function obtenerPorEvento(int $eventoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM invitados WHERE evento_id = ? ORDER BY nombre_familia_invitado"
        );
        $stmt->execute([$eventoId]);
        return $stmt->fetchAll();
    }

    /** Obtener invitado por ID con ownership check */
    public function obtenerPorId(int $id, int $usuarioId = 0): ?array
    {
        $sql = "SELECT i.*, e.usuario_id as owner_id FROM invitados i JOIN eventos e ON i.evento_id = e.id WHERE i.id = ?";
        $params = [$id];
        
        if ($usuarioId > 0) {
            $sql .= " AND e.usuario_id = ?";
            $params[] = $usuarioId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    /** Actualizar invitado (validar ownership) */
    public function actualizar(int $id, int $usuarioId, array $datos): array
    {
        $campos = [];
        $valores = [];
        
        $permitidos = ['nombre_familia_invitado', 'pases_asignados'];
        foreach ($permitidos as $campo) {
            if (isset($datos[$campo])) {
                $campos[] = "$campo = ?";
                $valores[] = $datos[$campo];
            }
        }
        
        if (empty($campos)) return ['success' => false, 'errores' => ['general' => 'Sin cambios']];
        
        // Validar pases_asignados no sea menor a confirmados
        if (isset($datos['pases_asignados'])) {
            $stmt = $this->db->prepare("SELECT pases_confirmados FROM invitados WHERE id = ?");
            $stmt->execute([$id]);
            $actual = $stmt->fetch();
            if ($actual && $datos['pases_asignados'] < $actual['pases_confirmados']) {
                return ['success' => false, 'errores' => ['pases' => "No puede ser menor a {$actual['pases_confirmados']} pases ya confirmados"]];
            }
        }
        
        $valores[] = $id;
        $valores[] = $usuarioId;
        $sql = "UPDATE invitados i JOIN eventos e ON i.evento_id = e.id SET " . implode(', ', $campos) . " WHERE i.id = ? AND e.usuario_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute($valores);
        
        if (!$ok || $stmt->rowCount() === 0) {
            return ['success' => false, 'errores' => ['general' => 'Invitado no encontrado o sin permisos']];
        }
        return ['success' => true];
    }

    /** Eliminar invitado (validar ownership) */
    public function eliminar(int $id, int $usuarioId): array
    {
        $stmt = $this->db->prepare(
            "DELETE i FROM invitados i JOIN eventos e ON i.evento_id = e.id WHERE i.id = ? AND e.usuario_id = ?"
        );
        $ok = $stmt->execute([$id, $usuarioId]);
        
        if (!$ok || $stmt->rowCount() === 0) {
            return ['success' => false, 'errores' => ['general' => 'Invitado no encontrado o sin permisos']];
        }
        return ['success' => true];
    }

    /** Confirmar asistencia (RSVP) - desde vista pública */
    public function confirmarAsistencia(string $token, int $pasesConfirmados, string $mensaje = '', array $acompanantes = []): array
    {
        $invitado = $this->obtenerPorToken($token);
        if (!$invitado) {
            return ['success' => false, 'error' => 'Invitación no válida'];
        }

        if ($pasesConfirmados < 1 || $pasesConfirmados > $invitado['pases_asignados']) {
            return ['success' => false, 'error' => 'Número de pases inválido'];
        }

        // Iniciar transacción
        $this->db->beginTransaction();
        
        try {
            // Actualizar invitado
            $stmt = $this->db->prepare(
                "UPDATE invitados 
                 SET pases_confirmados = ?, estado_rsvp = 'confirmado', mensaje_invitado = ?, fecha_confirmacion = NOW()
                 WHERE token_unico = ?"
            );
            $stmt->execute([$pasesConfirmados, $mensaje, $token]);
            
            // Limpiar acompañantes anteriores y crear nuevos
            $stmt = $this->db->prepare("DELETE FROM confirmaciones_pases WHERE invitado_id = ?");
            $stmt->execute([$invitado['id']]);
            
            foreach ($acompanantes as $acompanante) {
                if (!empty(trim($acompanante['nombre'] ?? ''))) {
                    $stmt = $this->db->prepare(
                        "INSERT INTO confirmaciones_pases (invitado_id, nombre_asistente, restriccion_alimenticia) VALUES (?, ?, ?)"
                    );
                    $stmt->execute([
                        $invitado['id'],
                        trim($acompanante['nombre']),
                        trim($acompanante['restriccion'] ?? '')
                    ]);
                }
            }
            
            // Si no hay acompañantes, crear uno con el nombre de la familia
            if (empty($acompanantes)) {
                $stmt = $this->db->prepare(
                    "INSERT INTO confirmaciones_pases (invitado_id, nombre_asistente) VALUES (?, ?)"
                );
                $stmt->execute([$invitado['id'], $invitado['nombre_familia_invitado']]);
            }
            
            $this->db->commit();
            return ['success' => true];
            
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Declinar invitación */
    public function declinar(string $token, string $mensaje = ''): array
    {
        $invitado = $this->obtenerPorToken($token);
        if (!$invitado) {
            return ['success' => false, 'error' => 'Invitación no válida'];
        }

        $stmt = $this->db->prepare(
            "UPDATE invitados 
             SET estado_rsvp = 'declinado', mensaje_invitado = ?, fecha_confirmacion = NOW()
             WHERE token_unico = ?"
        );
        $ok = $stmt->execute([$mensaje, $token]);
        
        // Limpiar acompañantes
        if ($ok) {
            $stmt = $this->db->prepare("DELETE FROM confirmaciones_pases WHERE invitado_id = ?");
            $stmt->execute([$invitado['id']]);
        }
        
        return ['success' => $ok];
    }

    /** Verificar si token existe */
    private function tokenExiste(string $token): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM invitados WHERE token_unico = ? LIMIT 1");
        $stmt->execute([$token]);
        return (bool)$stmt->fetch();
    }

    /** Estadísticas de confirmaciones para un evento */
    public function estadisticasEvento(int $eventoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT 
                COUNT(*) as total_invitados,
                SUM(pases_asignados) as total_pases,
                SUM(pases_confirmados) as pases_confirmados,
                SUM(CASE WHEN estado_rsvp = 'confirmado' THEN 1 ELSE 0 END) as confirmados,
                SUM(CASE WHEN estado_rsvp = 'declinado' THEN 1 ELSE 0 END) as declinados,
                SUM(CASE WHEN estado_rsvp = 'pendiente' THEN 1 ELSE 0 END) as pendientes
             FROM invitados WHERE evento_id = ?"
        );
        $stmt->execute([$eventoId]);
        $stats = $stmt->fetch() ?? [
            'total_invitados' => 0, 'total_pases' => 0,
            'pases_confirmados' => 0, 'confirmados' => 0,
            'declinados' => 0, 'pendientes' => 0
        ];
        $stats['pases_pendientes'] = $stats['total_pases'] - $stats['pases_confirmados'];
        return $stats;
    }
}