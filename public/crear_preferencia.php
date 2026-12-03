<?php
/**
 * Crear Preferencia Mercado Pago - Endpoint AJAX con Idempotencia
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Controller/AuthController.php';
require_once __DIR__ . '/../src/Controller/OrdenController.php';

header('Content-Type: application/json');

$auth = new AuthController();
$auth->requerirCliente();

$input = json_decode(file_get_contents('php://input'), true);
$plantillaId = (int)($input['plantilla_id'] ?? 0);

if ($plantillaId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Plantilla inválida']);
    exit;
}

$usuarioId = $_SESSION['usuario_id'];
$ordenController = new OrdenController();
$resultado = $ordenController->iniciarCompra($plantillaId, $usuarioId);

if (!$resultado['success']) {
    http_response_code(400);
}

echo json_encode($resultado);