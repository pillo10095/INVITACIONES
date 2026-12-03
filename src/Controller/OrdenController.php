<?php
/**
 * Orden Controller - Updated with idempotency key support
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../src/Model/Orden.php';
require_once __DIR__ . '/../../src/Model/Plantilla.php';
require_once __DIR__ . '/../../src/Service/MercadoPagoService.php';

class OrdenController
{
    private Orden $ordenModel;
    private Plantilla $plantillaModel;
    private MercadoPagoService $mpService;

    public function __construct()
    {
        $this->ordenModel = new Orden();
        $this->plantillaModel = new Plantilla();
        $this->mpService = new MercadoPagoService();
    }

    /** Iniciar compra: crear preferencia MP y orden pendiente con idempotency_key */
    public function iniciarCompra(int $plantillaId, int $usuarioId): array
    {
        $plantilla = $this->plantillaModel->obtenerPorId($plantillaId);
        if (!$plantilla || !$plantilla['activa']) {
            return ['success' => false, 'error' => 'Plantilla no disponible'];
        }

        // Crear preferencia en Mercado Pago (devuelve idempotency_key)
        try {
            $preferencia = $this->mpService->crearPreferencia($plantillaId, $usuarioId, $plantilla);
        } catch (Throwable $e) {
            error_log("MP Crear Preferencia Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error al conectar con pasarela de pago'];
        }

        // Guardar orden pendiente con preference_id e idempotency_key
        $ordenId = $this->ordenModel->crear(
            $usuarioId,
            $plantillaId,
            (float)$plantilla['precio'],
            $preferencia['id'],
            $preferencia['idempotency_key'] ?? null
        );

        if ($ordenId === false) {
            return ['success' => false, 'error' => 'Error al crear orden'];
        }

        $checkoutUrl = isset($_ENV['MP_SANDBOX']) && $_ENV['MP_SANDBOX'] === 'true' 
            ? $preferencia['sandbox_init_point'] 
            : $preferencia['init_point'];

        return [
            'success' => true,
            'orden_id' => $ordenId,
            'checkout_url' => $checkoutUrl,
            'preference_id' => $preferencia['id'],
        ];
    }

    /** Obtener mis órdenes (cliente) */
    public function misOrdenes(int $usuarioId): array
    {
        return $this->ordenModel->obtenerPorUsuario($usuarioId);
    }

    /** Detalle de orden */
    public function obtener(int $id): ?array
    {
        return $this->ordenModel->obtenerPorId($id);
    }

    // --- Admin ---

    public function listarAdmin(int $limit = 50, int $offset = 0, ?string $estado = null): array
    {
        return $this->ordenModel->listarTodas($limit, $offset, $estado);
    }

    public function estadisticasAdmin(): array
    {
        return $this->ordenModel->obtenerEstadisticas();
    }
}