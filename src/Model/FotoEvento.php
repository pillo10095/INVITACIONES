<?php
/**
 * FotoEvento Model - Updated with approval states and file info
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class FotoEvento
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    /** Registrar foto subida */
    public function crear(int $eventoId, string $rutaArchivo, string $nombreOriginal, int $tamanio, string $mimeType, ?int $invitadoId = null): int|false
    {
        $stmt = $this->db->prepare(
            "INSERT INTO fotos_evento (evento_id, invitado_id, ruta_archivo, nombre_original, tamanio_bytes, mime_type, aprobada) VALUES (?, ?, ?, ?, ?, ?, 0)"
        );
        
        try {
            $stmt->execute([$eventoId, $invitadoId, $rutaArchivo, $nombreOriginal, $tamanio, $mimeType]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /** Obtener fotos de un evento (para álbum cliente) */
    public function obtenerPorEvento(int $eventoId, bool $soloAprobadas = true): array
    {
        $sql = "SELECT f.*, i.nombre_familia_invitado 
                FROM fotos_evento f
                LEFT JOIN invitados i ON f.invitado_id = i.id
                WHERE f.evento_id = ?";
        
        if ($soloAprobadas) {
            $sql .= " AND f.aprobada = 1";
        }
        
        $sql .= " ORDER BY f.fecha_subida DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$eventoId]);
        return $stmt->fetchAll();
    }

    /** Obtener fotos para vista pública (solo aprobadas) */
    public function obtenerPublicas(int $eventoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT f.*, i.nombre_familia_invitado 
             FROM fotos_evento f
             LEFT JOIN invitados i ON f.invitado_id = i.id
             WHERE f.evento_id = ? AND f.aprobada = 1
             ORDER BY f.fecha_subida DESC"
        );
        $stmt->execute([$eventoId]);
        return $stmt->fetchAll();
    }

    /** Obtener foto por ID */
    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM fotos_evento WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Aprobar/Desaprobar foto (cliente) - validar ownership */
    public function cambiarAprobacion(int $id, int $usuarioId, bool $aprobada): array
    {
        $stmt = $this->db->prepare(
            "UPDATE fotos_evento f JOIN eventos e ON f.evento_id = e.id 
             SET f.aprobada = ? WHERE f.id = ? AND e.usuario_id = ?"
        );
        $ok = $stmt->execute([$aprobada ? 1 : 0, $id, $usuarioId]);
        
        if (!$ok || $stmt->rowCount() === 0) {
            return ['success' => false, 'error' => 'Foto no encontrada o sin permisos'];
        }
        return ['success' => true];
    }

    /** Eliminar foto (cliente) - validar ownership y borrar archivo físico */
    public function eliminar(int $id, int $usuarioId): array
    {
        // Primero obtener ruta y verificar ownership
        $stmt = $this->db->prepare(
            "SELECT f.ruta_archivo FROM fotos_evento f JOIN eventos e ON f.evento_id = e.id WHERE f.id = ? AND e.usuario_id = ?"
        );
        $stmt->execute([$id, $usuarioId]);
        $foto = $stmt->fetch();
        
        if (!$foto) {
            return ['success' => false, 'error' => 'Foto no encontrada o sin permisos'];
        }
        
        // Borrar archivo físico
        if (file_exists($foto['ruta_archivo'])) {
            @unlink($foto['ruta_archivo']);
        }
        
        $stmt = $this->db->prepare(
            "DELETE f FROM fotos_evento f JOIN eventos e ON f.evento_id = e.id WHERE f.id = ? AND e.usuario_id = ?"
        );
        $ok = $stmt->execute([$id, $usuarioId]);
        
        return ['success' => $ok];
    }

    /** Contar fotos aprobadas de un evento */
    public function contarPorEvento(int $eventoId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM fotos_evento WHERE evento_id = ? AND aprobada = 1");
        $stmt->execute([$eventoId]);
        return (int)$stmt->fetchColumn();
    }
}