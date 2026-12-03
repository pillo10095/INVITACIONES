<?php
/**
 * ConfirmacionController - Manejo de acompañantes y check-in (Prompt 6)
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../src/Model/ConfirmacionPases.php';
require_once __DIR__ . '/../../src/Model/Invitado.php';
require_once __DIR__ . '/../../src/Model/Evento.php';

class ConfirmacionController
{
    private ConfirmacionPases $confirmacionModel;
    private Invitado $invitadoModel;
    private Evento $eventoModel;

    public function __construct()
    {
        $this->confirmacionModel = new ConfirmacionPases();
        $this->invitadoModel = new Invitado();
        $this->eventoModel = new Evento();
    }

    /** Obtener acompañantes de un invitado (para vista pública) */
    public function obtenerAcompanantes(int $invitadoId): array
    {
        return $this->confirmacionModel->obtenerPorInvitado($invitadoId);
    }

    /** Agregar acompañante durante RSVP (vista pública) */
    public function agregarAcompanante(int $invitadoId, string $nombre, string $restriccion = ''): array
    {
        $invitado = $this->invitadoModel->obtenerPorId($invitadoId);
        if (!$invitado) {
            return ['success' => false, 'error' => 'Invitado no encontrado'];
        }

        if ($invitado['pases_confirmados'] >= $invitado['pases_asignados']) {
            return ['success' => false, 'error' => 'No hay pases disponibles'];
        }

        $id = $this->confirmacionModel->crear($invitadoId, $nombre, $restriccion);
        if ($id === false) {
            return ['success' => false, 'error' => 'Error al agregar acompañante'];
        }

        return ['success' => true, 'id' => $id];
    }

    /** Eliminar acompañante */
    public function eliminarAcompanante(int $confirmacionId, int $invitadoId): array
    {
        $stmt = db()->prepare(
            "DELETE FROM confirmaciones_pases WHERE id = ? AND invitado_id = ?"
        );
        $ok = $stmt->execute([$confirmacionId, $invitadoId]);
        return ['success' => $ok];
    }

    /** Generar data para QR del pase digital */
    public function generarDataQR(string $token): ?array
    {
        $invitado = $this->invitadoModel->obtenerPorToken($token);
        if (!$invitado) return null;

        // El QR contiene la URL de check-in o el token único
        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        $checkinUrl = $baseUrl . '/cliente/checkin.php?e=' . $invitado['slug_url'] . '&t=' . $token;

        return [
            'token' => $token,
            'nombre_familia' => $invitado['nombre_familia_invitado'],
            'pases_confirmados' => $invitado['pases_confirmados'],
            'pases_asignados' => $invitado['pases_asignados'],
            'checkin_url' => $checkinUrl,
            'acompanantes' => $invitado['acompanantes'] ?? [],
        ];
    }

    // --- CHECK-IN VISTA CLIENTE ---

    /** Vista check-in: listar todos los acompañantes de un evento */
    public function listarParaCheckin(int $eventoId, int $usuarioId): array
    {
        // Verificar ownership
        $stmt = db()->prepare("SELECT 1 FROM eventos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$eventoId, $usuarioId]);
        if (!$stmt->fetch()) {
            return ['success' => false, 'error' => 'Evento no encontrado'];
        }

        $acompanantes = $this->confirmacionModel->obtenerPorEvento($eventoId);
        $stats = $this->confirmacionModel->statsCheckin($eventoId);
        $evento = $this->eventoModel->obtenerPorId($eventoId);

        return [
            'success' => true,
            'acompanantes' => $acompanantes,
            'stats' => $stats,
            'evento' => $evento,
        ];
    }

    /** Buscar acompañantes por nombre para check-in rápido */
    public function buscarCheckin(int $eventoId, int $usuarioId, string $termino): array
    {
        $stmt = db()->prepare("SELECT 1 FROM eventos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$eventoId, $usuarioId]);
        if (!$stmt->fetch()) {
            return ['success' => false, 'error' => 'Evento no encontrado'];
        }

        $resultados = $this->confirmacionModel->buscarPorNombre($eventoId, $termino);
        return ['success' => true, 'resultados' => $resultados];
    }

    /** Marcar asistencia (check-in) */
    public function marcarAsistencia(int $confirmacionId, int $eventoId, int $usuarioId): array
    {
        $stmt = db()->prepare("SELECT 1 FROM eventos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$eventoId, $usuarioId]);
        if (!$stmt->fetch()) {
            return ['success' => false, 'error' => 'Evento no encontrado'];
        }

        $ok = $this->confirmacionModel->marcarAsistencia($confirmacionId);
        return ['success' => $ok];
    }

    /** Desmarcar asistencia */
    public function desmarcarAsistencia(int $confirmacionId, int $eventoId, int $usuarioId): array
    {
        $stmt = db()->prepare("SELECT 1 FROM eventos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$eventoId, $usuarioId]);
        if (!$stmt->fetch()) {
            return ['success' => false, 'error' => 'Evento no encontrado'];
        }

        $ok = $this->confirmacionModel->desmarcarAsistencia($confirmacionId);
        return ['success' => $ok];
    }
}