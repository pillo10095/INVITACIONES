<?php
/**
 * ConfirmacionPases Model - Desglose de acompañantes por invitado
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class ConfirmacionPases
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    /** Agregar acompañante a una confirmación */
    public function crear(int $invitadoId, string $nombreAsistente, string $restriccionAlimenticia = ''): int|false
    {
        // Verificar que no exceda pases_asignados
        $stmt = $this->db->prepare(
            "SELECT pases_asignados, pases_confirmados FROM invitados WHERE id = ?"
        );
        $stmt->execute([$invitadoId]);
        $invitado = $stmt->fetch();
        
        if (!$invitado) return false;
        if ($invitado['pases_confirmados'] >= $invitado['pases_asignados']) {
            return false; // Ya no hay pases disponibles
        }

        $stmt = $this->db->prepare(
            "INSERT INTO confirmaciones_pases (invitado_id, nombre_asistente, restriccion_alimenticia) VALUES (?, ?, ?)"
        );
        
        try {
            $stmt->execute([$invitadoId, $nombreAsistente, $restriccionAlimenticia]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /** Obtener acompañantes de un invitado */
    public function obtenerPorInvitado(int $invitadoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM confirmaciones_pases WHERE invitado_id = ? ORDER BY id"
        );
        $stmt->execute([$invitadoId]);
        return $stmt->fetchAll();
    }

    /** Obtener todos los acompañantes de un evento (para check-in) */
    public function obtenerPorEvento(int $eventoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT cp.*, i.nombre_familia_invitado, i.token_unico, i.pases_asignados
             FROM confirmaciones_pases cp
             JOIN invitados i ON cp.invitado_id = i.id
             WHERE i.evento_id = ?
             ORDER BY i.nombre_familia_invitado, cp.id"
        );
        $stmt->execute([$eventoId]);
        return $stmt->fetchAll();
    }

    /** Marcar asistencia (check-in) */
    public function marcarAsistencia(int $confirmacionId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE confirmaciones_pases SET asistio = 1, fecha_checkin = NOW() WHERE id = ? AND asistio = 0"
        );
        return $stmt->execute([$confirmacionId]);
    }

    /** Desmarcar asistencia */
    public function desmarcarAsistencia(int $confirmacionId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE confirmaciones_pases SET asistio = 0, fecha_checkin = NULL WHERE id = ?"
        );
        return $stmt->execute([$confirmacionId]);
    }

    /** Buscar por nombre para check-in rápido */
    public function buscarPorNombre(int $eventoId, string $termino): array
    {
        $stmt = $this->db->prepare(
            "SELECT cp.*, i.nombre_familia_invitado, i.token_unico
             FROM confirmaciones_pases cp
             JOIN invitados i ON cp.invitado_id = i.id
             WHERE i.evento_id = ? AND (cp.nombre_asistente LIKE ? OR i.nombre_familia_invitado LIKE ?)
             ORDER BY i.nombre_familia_invitado"
        );
        $like = "%$termino%";
        $stmt->execute([$eventoId, $like, $like]);
        return $stmt->fetchAll();
    }

    /** Stats de check-in para un evento */
    public function statsCheckin(int $eventoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT 
                COUNT(*) as total_confirmados,
                SUM(asistio) as total_ingresados,
                SUM(CASE WHEN asistio = 0 THEN 1 ELSE 0 END) as pendientes_ingreso
             FROM confirmaciones_pases cp
             JOIN invitados i ON cp.invitado_id = i.id
             WHERE i.evento_id = ?"
        );
        $stmt->execute([$eventoId]);
        return $stmt->fetch() ?? ['total_confirmados' => 0, 'total_ingresados' => 0, 'pendientes_ingreso' => 0];
    }
}