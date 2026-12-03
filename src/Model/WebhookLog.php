<?php
/**
 * WebhookLog Model - Auditoría de notificaciones Mercado Pago
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class WebhookLog
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    /** Registrar webhook recibido */
    public function registrar(string $eventoTipo, string $recursoId, bool $firmaValida, string $payloadJson, bool $procesado = false, string $error = ''): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO webhook_logs (evento_tipo, recurso_id, firma_valida, payload_json, procesado, error_mensaje) 
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$eventoTipo, $recursoId, $firmaValida ? 1 : 0, $payloadJson, $procesado ? 1 : 0, $error]);
        return (int)$this->db->lastInsertId();
    }

    /** Marcar como procesado */
    public function marcarProcesado(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE webhook_logs SET procesado = 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /** Obtener logs recientes (admin) */
    public function obtenerRecientes(int $limit = 100, int $offset = 0): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM webhook_logs ORDER BY fecha_recibido DESC LIMIT ? OFFSET ?"
        );
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    /** Obtener logs no procesados (para reintento manual) */
    public function obtenerNoProcesados(int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM webhook_logs WHERE procesado = 0 ORDER BY fecha_recibido ASC LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /** Stats de webhooks */
    public function stats(): array
    {
        $stmt = $this->db->query(
            "SELECT 
                COUNT(*) as total,
                SUM(firma_valida) as firmas_validas,
                SUM(procesado) as procesados,
                SUM(CASE WHEN firma_valida = 0 THEN 1 ELSE 0 END) as firmas_invalidas
             FROM webhook_logs
             WHERE fecha_recibido >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
        );
        return $stmt->fetch() ?? ['total' => 0, 'firmas_validas' => 0, 'procesados' => 0, 'firmas_invalidas' => 0];
    }
}