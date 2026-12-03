<?php
/**
 * API Fotos - Obtener fotos del álbum para galería pública
 * sasinvitacion - Digital Invitations SaaS
 * GET /public/api_fotos.php?e={slug}
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/Controller/FotoController.php';
require_once __DIR__ . '/../src/Controller/EventoController.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

$slug = $_GET['e'] ?? '';

if (empty($slug)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Evento requerido']);
    exit;
}

$eventoController = new EventoController();
$evento = $eventoController->obtenerPublico($slug);

if (!$evento) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Evento no encontrado']);
    exit;
}

$fotoController = new FotoController();
$fotos = $fotoController->listar($evento['id']);

// Formatear para frontend
$fotosFormateadas = array_map(function($foto) {
    return [
        'id' => $foto['id'],
        'url' => '/' . $foto['ruta_archivo'],
        'invitado' => $foto['nombre_familia_invitado'] ?? null,
        'fecha' => $foto['fecha_subida'],
        'aprobada' => (bool)$foto['aprobada'],
    ];
}, $fotos);

echo json_encode([
    'success' => true,
    'fotos' => $fotosFormateadas
]);