<?php
/**
 * Webhook Mercado Pago - Production Ready con HMAC e Idempotencia
 * sasinvitacion - Digital Invitations SaaS
 * 
 * IMPORTANTE: Este endpoint debe ser accesible públicamente (HTTPS)
 * Configurar en panel de Mercado Pago: https://tudominio.com/webhook_mercadopago.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/Service/MercadoPagoService.php';

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// Leer payload raw ANTES de cualquier procesamiento
$rawPayload = file_get_contents('php://input');

// Headers de seguridad de Mercado Pago
$signature = $_SERVER['HTTP_X_SIGNATURE'] ?? $_SERVER['HTTP_X_MP_SIGNATURE'] ?? '';
$requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? $_SERVER['HTTP_X_MP_REQUEST_ID'] ?? '';

if (empty($rawPayload) || empty($signature) || empty($requestId)) {
    error_log('MP Webhook: Faltan payload, signature o request-id');
    http_response_code(400);
    exit('Bad request: missing required headers');
}

// Log para debugging (solo en desarrollo)
if (($_ENV['APP_DEBUG'] ?? 'false') === 'true') {
    error_log('MP Webhook recibido: ' . $rawPayload);
}

$notification = json_decode($rawPayload, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    error_log('MP Webhook: JSON inválido - ' . json_last_error_msg());
    http_response_code(400);
    exit('Invalid JSON');
}

$mpService = new MercadoPagoService();

// Procesar con validación completa
$resultado = $mpService->procesarNotificacion($notification, $signature, $requestId, $rawPayload);

error_log('MP Webhook procesado: ' . json_encode($resultado));

// SIEMPRE responder 200 OK para que MP no reintente (salvo error crítico nuestro)
http_response_code(200);
echo json_encode(['received' => true, 'processed' => $resultado['success']]);