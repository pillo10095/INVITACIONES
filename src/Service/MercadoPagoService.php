<?php
/**
 * Mercado Pago Service - Production Ready with HMAC Validation & Idempotency
 * sasinvitacion - Digital Invitations SaaS
 * Requiere: composer require mercadopago/dx-php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/mercadopago.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../src/Model/Orden.php';
require_once __DIR__ . '/../../src/Model/Evento.php';
require_once __DIR__ . '/../../src/Model/WebhookLog.php';

class MercadoPagoService
{
    private array $config;
    private \MercadoPago\Client\Preference\PreferenceClient $preferenceClient;
    private \MercadoPago\Client\Payment\PaymentClient $paymentClient;
    private WebhookLog $webhookLog;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../../config/mercadopago.php';
        
        \MercadoPago\Config::setAccessToken($this->config['access_token']);
        
        $this->preferenceClient = new \MercadoPago\Client\Preference\PreferenceClient();
        $this->paymentClient = new \MercadoPago\Client\Payment\PaymentClient();
        $this->webhookLog = new WebhookLog();
    }

    /** Crear preferencia de pago para una plantilla */
    public function crearPreferencia(int $plantillaId, int $usuarioId, array $plantillaData): array
    {
        // Generar clave de idempotencia única para esta orden
        $idempotencyKey = 'ord_' . $usuarioId . '_' . $plantillaId . '_' . bin2hex(random_bytes(8));
        
        $preferenceData = [
            'items' => [[
                'id' => (string)$plantillaId,
                'title' => $plantillaData['nombre'],
                'description' => $plantillaData['descripcion'] ?? 'Invitación digital personalizada',
                'picture_url' => $this->config['base_url'] . '/assets/img/' . $plantillaData['imagen_preview'],
                'category_id' => $this->config['default_items']['category_id'],
                'quantity' => 1,
                'currency_id' => $this->config['currency'],
                'unit_price' => (float)$plantillaData['precio'],
            ]],
            'payer' => [
                'email' => $this->obtenerEmailUsuario($usuarioId),
            ],
            'back_urls' => [
                'success' => $this->config['base_url'] . $this->config['success_url'],
                'failure' => $this->config['base_url'] . $this->config['failure_url'],
                'pending' => $this->config['base_url'] . $this->config['pending_url'],
            ],
            'auto_return' => $this->config['auto_return'],
            'external_reference' => (string)$usuarioId,
            'notification_url' => $this->config['base_url'] . $this->config['webhook_url'],
            'statement_descriptor' => 'SASINVITACION',
            'expires' => true,
            'expiration_date_from' => date('c'),
            'expiration_date_to' => date('c', strtotime('+5 days')),
        ];

        try {
            // Enviar idempotency key en headers si el SDK lo soporta
            $requestOptions = new \MercadoPago\RequestOptions();
            $requestOptions->setIdempotencyKey($idempotencyKey);
            
            $preference = $this->preferenceClient->create($preferenceData, $requestOptions);
            
            return [
                'id' => $preference->id,
                'init_point' => $preference->init_point,
                'sandbox_init_point' => $preference->sandbox_init_point ?? $preference->init_point,
                'idempotency_key' => $idempotencyKey,
            ];
        } catch (\MercadoPago\Exceptions\MPApiException $e) {
            error_log("MP Preference Error: " . $e->getMessage());
            throw new RuntimeException('Error al crear preferencia de pago: ' . $e->getMessage());
        }
    }

    /** Obtener información de un pago consultando API real */
    public function obtenerPago(string $paymentId): ?array
    {
        try {
            $payment = $this->paymentClient->get($paymentId);
            return [
                'id' => $payment->id,
                'status' => $payment->status,
                'status_detail' => $payment->status_detail,
                'external_reference' => $payment->external_reference,
                'preference_id' => $payment->preference_id ?? null,
                'transaction_amount' => $payment->transaction_amount,
                'currency_id' => $payment->currency_id,
                'date_approved' => $payment->date_approved,
                'payment_method_id' => $payment->payment_method_id,
                'payment_type_id' => $payment->payment_type_id,
                'date_created' => $payment->date_created,
                'date_last_updated' => $payment->date_last_updated,
            ];
        } catch (\MercadoPago\Exceptions\MPApiException $e) {
            if ($e->getStatusCode() === 404) return null;
            error_log("MP Get Payment Error: " . $e->getMessage());
            throw new RuntimeException('Error al consultar pago: ' . $e->getMessage());
        }
    }

    /** Validar firma HMAC del webhook (Mercado Pago v2) */
    public function validarFirmaWebhook(string $payload, string $signatureHeader, string $requestId): bool
    {
        // Formato x-signature: ts=timestamp,v1=signature
        // Formato x-request-id: request-id header
        $parts = explode(',', $signatureHeader);
        $data = [];
        foreach ($parts as $part) {
            [$key, $value] = explode('=', $part, 2);
            $data[trim($key)] = trim($value);
        }

        if (!isset($data['ts'], $data['v1'])) {
            return false;
        }

        // Verificar timestamp (máximo 5 min de antigüedad)
        $timestamp = (int)$data['ts'];
        if (abs(time() - $timestamp) > 300) {
            return false;
        }

        // Construir manifest: id:data.id;request-id:header;ts:timestamp;
        // El payload ya contiene el JSON con data.id
        $payloadData = json_decode($payload, true);
        $dataId = $payloadData['data']['id'] ?? '';
        
        $manifest = "id:{$dataId};request-id:{$requestId};ts:{$data['ts']};";
        $expectedSignature = hash_hmac('sha256', $manifest, $this->config['webhook_secret']);

        return hash_equals($expectedSignature, $data['v1']);
    }

    /** Procesar notificación de webhook con idempotencia y validación completa */
    public function procesarNotificacion(array $notification, string $signatureHeader, string $requestId, string $rawPayload): array
    {
        $topic = $notification['topic'] ?? '';
        $resourceId = $notification['id'] ?? '';
        $eventType = $notification['type'] ?? '';

        // 1. Log del webhook recibido
        $logId = $this->webhookLog->registrar($eventType, $resourceId, false, $rawPayload);

        if ($topic !== 'payment' || !$resourceId) {
            return ['success' => false, 'message' => 'Notificación no válida (topic != payment)'];
        }

        // 2. Validar firma HMAC
        $firmaValida = $this->validarFirmaWebhook($rawPayload, $signatureHeader, $requestId);
        
        // Actualizar log con resultado de firma
        $stmt = db()->prepare("UPDATE webhook_logs SET firma_valida = ? WHERE id = ?");
        $stmt->execute([$firmaValida ? 1 : 0, $logId]);

        if (!$firmaValida) {
            error_log("MP Webhook: Firma inválida para payment {$resourceId}");
            return ['success' => false, 'message' => 'Firma HMAC inválida'];
        }

        // 3. Consultar pago REAL a la API (nunca confiar solo en notificación)
        $pago = $this->obtenerPago($resourceId);
        if (!$pago) {
            return ['success' => false, 'message' => 'Pago no encontrado en API'];
        }

        // Actualizar log con payload procesado
        $stmt = db()->prepare("UPDATE webhook_logs SET procesado = 1 WHERE id = ?");
        $stmt->execute([$logId]);

        // 4. Solo procesar pagos approved
        if ($pago['status'] !== 'approved') {
            // Para pending (OXXO, SPEI), actualizar orden a pendiente pero NO crear evento
            if ($pago['status'] === 'pending') {
                return $this->procesarPagoPendiente($pago);
            }
            return ['success' => true, 'message' => "Pago {$pago['status']}, no requiere acción", 'status' => $pago['status']];
        }

        // 5. Buscar orden por preference_id
        $preferenceId = $pago['preference_id'] ?? '';
        if (!$preferenceId) {
            return ['success' => false, 'message' => 'Preference ID no encontrado en pago'];
        }

        $ordenModel = new Orden();
        $orden = $ordenModel->obtenerPorPreferenceId($preferenceId);
        
        if (!$orden) {
            return ['success' => false, 'message' => 'Orden no encontrada para preference_id: ' . $preferenceId];
        }

        // 6. IDEMPOTENCIA: Verificar si ya se procesó este payment_id
        if ($orden['mp_payment_id'] && $orden['mp_payment_id'] === $resourceId) {
            return ['success' => true, 'message' => 'Pago ya procesado (idempotente)', 'orden_id' => $orden['id']];
        }

        // 7. Si ya está aprobada por otro payment_id, no procesar de nuevo
        if ($orden['estado_pago'] === 'aprobado') {
            return ['success' => true, 'message' => 'Orden ya aprobada', 'orden_id' => $orden['id']];
        }

        // 8. Actualizar orden con payment_id e idempotency_key
        $ordenModel->actualizarEstado($orden['id'], 'aprobado', $resourceId);
        
        // Guardar idempotency_key si existe en la orden
        if (isset($orden['idempotency_key'])) {
            // Ya se guardó al crear la preferencia
        }

        // 9. Crear evento inicial para el cliente
        $eventoModel = new Evento();
        $slugBase = $this->generarSlugBase($orden['plantilla_nombre'], $orden['usuario_nombre']);
        $slugUnico = $eventoModel->generarSlugUnico($slugBase);
        
        $eventoId = $eventoModel->crearDesdeOrden(
            $orden['id'],
            $orden['usuario_id'],
            $orden['plantilla_id'],
            $slugUnico
        );

        if (!$eventoId) {
            error_log("Error creando evento para orden {$orden['id']}");
            return ['success' => false, 'message' => 'Error creando evento'];
        }

        // 10. Marcar webhook como procesado exitosamente
        $this->webhookLog->marcarProcesado($logId);

        return [
            'success' => true,
            'message' => 'Pago aprobado y evento creado',
            'orden_id' => $orden['id'],
            'evento_id' => $eventoId,
            'payment_id' => $resourceId,
            'amount' => $pago['transaction_amount'],
        ];
    }

    /** Procesar pago pendiente (OXXO, SPEI, etc.) */
    private function procesarPagoPendiente(array $pago): array
    {
        $preferenceId = $pago['preference_id'] ?? '';
        if (!$preferenceId) return ['success' => false, 'message' => 'Sin preference_id'];
        
        $ordenModel = new Orden();
        $orden = $ordenModel->obtenerPorPreferenceId($preferenceId);
        
        if (!$orden) return ['success' => false, 'message' => 'Orden no encontrada'];
        
        // Actualizar a pendiente si no lo estaba
        if ($orden['estado_pago'] !== 'pendiente') {
            $ordenModel->actualizarEstado($orden['id'], 'pendiente', $pago['id']);
        }
        
        return [
            'success' => true, 
            'message' => 'Pago pendiente (efectivo/transferencia) - esperando confirmación',
            'status' => 'pending',
            'payment_method' => $pago['payment_method_id'] ?? 'unknown'
        ];
    }

    private function obtenerEmailUsuario(int $usuarioId): string
    {
        $stmt = db()->prepare("SELECT email FROM usuarios WHERE id = ?");
        $stmt->execute([$usuarioId]);
        $user = $stmt->fetch();
        return $user['email'] ?? '';
    }

    private function generarSlugBase(string $plantillaNombre, string $usuarioNombre): string
    {
        $partes = [
            strtolower(preg_replace('/[^a-z0-9]+/i', '-', $plantillaNombre)),
            strtolower(preg_replace('/[^a-z0-9]+/i', '-', $usuarioNombre)),
        ];
        return implode('-', array_filter($partes));
    }
}