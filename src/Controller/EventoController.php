<?php
/**
 * Evento Controller
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../src/Model/Evento.php';

class EventoController
{
    private Evento $eventoModel;

    public function __construct()
    {
        $this->eventoModel = new Evento();
    }

    /** Obtener evento por slug (vista pública) */
    public function obtenerPublico(string $slug): ?array
    {
        return $this->eventoModel->obtenerPorSlug($slug);
    }

    /** Obtener evento por ID (panel cliente) */
    public function obtener(int $id): ?array
    {
        return $this->eventoModel->obtenerPorId($id);
    }

    /** Mis eventos (cliente) */
    public function misEventos(int $usuarioId): array
    {
        return $this->eventoModel->obtenerPorUsuario($usuarioId);
    }

    /** Actualizar datos del evento (editor) */
    public function actualizar(int $id, array $datos): array
    {
        $errores = $this->validarEvento($datos);
        if (!empty($errores)) {
            return ['success' => false, 'errores' => $errores];
        }

        // Procesar datos_extra_json
        if (isset($datos['datos_extra'])) {
            $datos['datos_extra_json'] = json_encode($datos['datos_extra'], JSON_UNESCAPED_UNICODE);
            unset($datos['datos_extra']);
        }

        $ok = $this->eventoModel->actualizar($id, $datos);
        return ['success' => $ok];
    }

    /** Suspender/Reactivar (admin) */
    public function cambiarEstado(int $id, bool $activo): array
    {
        $ok = $this->eventoModel->cambiarEstado($id, $activo);
        return ['success' => $ok];
    }

    // --- Admin ---

    /** Listar todos (admin) */
    public function listarAdmin(int $limit = 50, int $offset = 0): array
    {
        return $this->eventoModel->listarTodos($limit, $offset);
    }

    private function validarEvento(array $datos): array
    {
        $errores = [];

        if (isset($datos['titulo_evento'])) {
            if (empty(trim($datos['titulo_evento']))) {
                $errores['titulo_evento'] = 'Título obligatorio';
            } elseif (strlen($datos['titulo_evento']) > 150) {
                $errores['titulo_evento'] = 'Título demasiado largo (máx 150)';
            }
        }

        if (isset($datos['fecha_evento'])) {
            $fecha = $datos['fecha_evento'];
            if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $fecha)) {
                $errores['fecha_evento'] = 'Formato de fecha inválido (YYYY-MM-DD HH:MM)';
            }
        }

        // Validar URLs de Google Maps si se proporcionan
        foreach (['link_maps_ceremonia', 'link_maps_recepcion'] as $campo) {
            if (!empty($datos[$campo] ?? '') && !filter_var($datos[$campo], FILTER_VALIDATE_URL)) {
                $errores[$campo] = 'URL de Google Maps inválida';
            }
        }

        return $errores;
    }
}