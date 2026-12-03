<?php
/**
 * Endpoint Subida de Fotos - Invitados
 * sasinvitacion - Digital Invitations SaaS
 * POST /public/subir_foto.php
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Controller/FotoController.php';
require_once __DIR__ . '/../src/Controller/EventoController.php';
require_once __DIR__ . '/../src/Controller/InvitadoController.php';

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

if (empty($slug)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Evento requerido']);
    exit;
}

// Verificar evento
$eventoController = new EventoController();
$evento = $eventoController->obtenerPublico($slug);

if (!$evento) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Evento no encontrado']);
    exit;
}

$eventoId = $evento['id'];
$invitadoId = null;

// Si hay token, validar invitado
if (!empty($token)) {
    $invitadoController = new InvitadoController();
    $invitado = $invitadoController->obtenerPorToken($token);
    if ($invitado && $invitado['evento_id'] == $eventoId) {
        $invitadoId = $invitado['id'];
    }
}

// Verificar archivos
if (empty($_FILES['fotos'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No se recibieron archivos']);
    exit;
}

$fotoController = new FotoController();
$subidas = [];
$errores = [];

$archivos = $_FILES['fotos'];
$count = count($archivos['name']);

for ($i = 0; $i < $count; $i++) {
    if ($archivos['error'][$i] !== UPLOAD_ERR_OK) continue;
    
    $file = [
        'name' => $archivos['name'][$i],
        'type' => $archivos['type'][$i],
        'tmp_name' => $archivos['tmp_name'][$i],
        'error' => $archivos['error'][$i],
        'size' => $archivos['size'][$i],
    ];
    
    $resultado = $fotoController->subir($eventoId, $file, $invitadoId);
    
    if ($resultado['success']) {
        $subidas[] = $resultado['foto'];
    } else {
        $errores[] = $resultado['error'];
    }
}

if (empty($subidas) && !empty($errores)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => implode('; ', $errores)]);
    exit;
}

echo json_encode([
    'success' => true,
    'subidas' => $subidas,
    'errores' => $errores ?: null
]);