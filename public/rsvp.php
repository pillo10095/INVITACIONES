<?php
/**
 * Endpoint RSVP - Confirmación de Asistencia con Acompañantes
 * sasinvitacion - Digital Invitations SaaS
 * POST /public/rsvp.php
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Controller/InvitadoController.php';
require_once __DIR__ . '/../src/Controller/EventoController.php';
require_once __DIR__ . '/../src/Controller/ConfirmacionController.php';

header('Content-Type: application/json');

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

// Obtener parámetros
$slug = $_POST['e'] ?? '';
$token = $_POST['t'] ?? '';
$accion = $_POST['accion'] ?? 'confirmar'; // 'confirmar' o 'declinar'

if (empty($slug) || empty($token)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Parámetros requeridos: e, t']);
    exit;
}

// Validar token e invitado
$invitadoController = new InvitadoController();
$invitado = $invitadoController->obtenerPorToken($token);

if (!$invitado) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Invitación no válida']);
    exit;
}

// Verificar que el evento coincida
$eventoController = new EventoController();
$evento = $eventoController->obtenerPublico($slug);

if (!$evento || $evento['id'] != $invitado['evento_id']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Evento no coincide']);
    exit;
}

// Verificar si ya confirmó
if (in_array($invitado['estado_rsvp'] ?? '', ['confirmado', 'declinado'])) {
    echo json_encode(['success' => false, 'error' => 'Ya has respondido a esta invitación']);
    exit;
}

$confirmacionController = new ConfirmacionPases();

if ($accion === 'declinar') {
    $ok = $invitadoController->declinar($token, '');
    if ($ok) {
        echo json_encode(['success' => true, 'message' => 'Respuesta registrada']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Error al registrar respuesta']);
    }
    exit;
}

// Confirmar asistencia con acompañantes
$pasesConfirmados = (int)($_POST['pases'] ?? 1);
$mensaje = trim($_POST['mensaje'] ?? '');
$acompanantesJson = $_POST['acompanantes'] ?? '[]';
$acompanantes = json_decode($acompanantesJson, true) ?? [];

if ($pasesConfirmados < 1 || $pasesConfirmados > $invitado['pases_asignados']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Número de pases inválido']);
    exit;
}

// Validar que el número de acompañantes coincida con pases - 1 (el titular)
$acompanantesValidos = array_filter($acompanantes, fn($a) => !empty(trim($a['nombre'] ?? '')));
$esperados = $pasesConfirmados - 1; // El titular ya cuenta como 1

if (count($acompanantesValidos) !== max(0, $esperados)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => "Debes ingresar exactamente $esperados acompañante" . ($esperados > 1 ? 's' : '') . " (total $pasesConfirmados pases)"]);
    exit;
}

$ok = $invitadoController->confirmarAsistencia($token, $pasesConfirmados, $mensaje, $acompanantesValidos);

if ($ok) {
    echo json_encode([
        'success' => true, 
        'message' => '¡Confirmación enviada!',
        'pases_confirmados' => $pasesConfirmados
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error al confirmar asistencia']);
}