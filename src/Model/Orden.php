<?php
/**
 * Orden Model - Updated with idempotency_key support
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class Orden
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    /** Crear orden pendiente con idempotency_key */
    public function crear(int $usuarioId, int $plantillaId, float $monto, string $mpPreferenceId, ?string $idempotencyKey = null): int|false
    {
        $stmt = $this->db->prepare(
            "INSERT INTO ordenes (usuario_id, plantilla_id, mp_preference_id, idempotency_key, monto, estado_pago) 
             VALUES (?, ?, ?, ?, ?, 'pendiente')"
        );
        
        try {
            $stmt->execute([$usuarioId, $plantillaId, $mpPreferenceId, $idempotencyKey, $monto]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /** Obtener orden por ID */
    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT o.*, p.nombre as plantilla_nombre, p.carpeta_tema, u.nombre as usuario_nombre, u.email as usuario_email
             FROM ordenes o
             JOIN plantillas p ON o.plantilla_id = p.id
             JOIN usuarios u ON o.usuario_id = u.id
             WHERE o.id = ?"
        );
        $stmt->execute([$id]);
        $orden = $stmt->fetch();
        return $orden ?: null;
    }

    /** Obtener orden por preference_id (webhook) */
    public function obtenerPorPreferenceId(string $preferenceId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT o.*, p.nombre as plantilla_nombre, p.carpeta_tema, u.nombre as usuario_nombre, u.email as usuario_email
             FROM ordenes o
             JOIN plantillas p ON o.plantilla_id = p.id
             JOIN usuarios u ON o.usuario_id = u.id
             WHERE o.mp_preference_id = ?"
        );
        $stmt->execute([$preferenceId]);
        $orden = $stmt->fetch();
        return $orden ?: null;
    }

    /** Actualizar estado de pago (webhook) */
    public function actualizarEstado(int $id, string $estado, ?string $mpPaymentId = null): bool
    {
        $sql = "UPDATE ordenes SET estado_pago = ?";
        $params = [$estado];
        
        if ($mpPaymentId) {
            $sql .= ", mp_payment_id = ?";
            $params[] = $mpPaymentId;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $id;
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /** Obtener órdenes de un usuario */
    public function obtenerPorUsuario(int $usuarioId): array
    {
        $stmt = $this->db->prepare(
            "SELECT o.*, p.nombre as plantilla_nombre, p.imagen_preview, p.carpeta_tema
             FROM ordenes o
             JOIN plantillas p ON o.plantilla_id = p.id
             WHERE o.usuario_id = ?
             ORDER BY o.fecha_creacion DESC"
        );
        $stmt->execute([$usuarioId]);
        return $stmt->fetchAll();
    }

    /** Listar todas (admin) */
    public function listarTodas(int $limit = 50, int $offset = 0, ?string $estado = null): array
    {
        $sql = "SELECT o.*, p.nombre as plantilla_nombre, u.nombre as usuario_nombre, u.email as usuario_email
                FROM ordenes o
                JOIN plantillas p ON o.plantilla_id = p.id
                JOIN usuarios u ON o.usuario_id = u.id";
        $params = [];
        
        if ($estado) {
            $sql .= " WHERE o.estado_pago = ?";
            $params[] = $estado;
        }
        
        $sql .= " ORDER BY o.fecha_creacion DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function contar(?string $estado = null): int
    {
        $sql = "SELECT COUNT(*) FROM ordenes";
        $params = [];
        
        if ($estado) {
            $sql .= " WHERE estado_pago = ?";
            $params[] = $estado;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /** Estadísticas de ventas (admin) */
    public function obtenerEstadisticas(): array
    {
        $stats = [];
        
        $stmt = $this->db->query("SELECT COUNT(*), COALESCE(SUM(monto), 0) FROM ordenes WHERE estado_pago = 'aprobado'");
        [$stats['total_ventas'], $stats['ingresos_total']] = $stmt->fetch();
        
        $stmt = $this->db->query(
            "SELECT p.categoria, COUNT(*), COALESCE(SUM(o.monto), 0)
             FROM ordenes o
             JOIN plantillas p ON o.plantilla_id = p.id
             WHERE o.estado_pago = 'aprobado'
             GROUP BY p.categoria"
        );
        $stats['por_categoria'] = $stmt->fetchAll();
        
        $stmt = $this->db->query(
            "SELECT DATE(fecha_creacion) as fecha, COUNT(*), COALESCE(SUM(monto), 0)
             FROM ordenes
             WHERE estado_pago = 'aprobado' AND fecha_creacion >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY DATE(fecha_creacion)
             ORDER BY fecha"
        );
        $stats['ultimos_30_dias'] = $stmt->fetchAll();
        
        return $stats;
    }
}