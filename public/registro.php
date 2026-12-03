<?php
/**
 * Registro AJAX Endpoint
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../src/Controller/AuthController.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$datos = [
    'nombre'         => trim($input['nombre'] ?? ''),
    'email'          => trim($input['email'] ?? ''),
    'password'       => $input['password'] ?? '',
    'password_confirm' => $input['password_confirm'] ?? '',
    'telefono'       => trim($input['telefono'] ?? ''),
];

if (empty($datos['nombre']) || empty($datos['email']) || empty($datos['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'errores' => ['general' => 'Todos los campos obligatorios son requeridos']]);
    exit;
}

$auth = new AuthController();
$result = $auth->registrar($datos);

http_response_code($result['success'] ? 200 : 400);
echo json_encode($result);