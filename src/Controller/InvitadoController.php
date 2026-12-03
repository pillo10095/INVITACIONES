<?php
/**
 * Invitado Controller
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../src/Model/Invitado.php';

class InvitadoController
{
    private Invitado $invitadoModel;

    public function __construct()
    {
        $this->invitadoModel = new Invitado();
    }

    /** Obtener invitado por token (vista pública) */
    public function obtenerPorToken(string $token): ?array
    {
        return $this->invitadoModel->obtenerPorToken($token);
    }

    /** Listar invitados de un evento (panel cliente) */
    public function listarPorEvento(int $eventoId): array
    {
        return $this->invitadoModel->obtenerPorEvento($eventoId);
    }

    /** Agregar invitado/familia */
    public function crear(int $eventoId, string $nombreFamilia, int $pasesAsignados = 1): array
    {
        if (empty(trim($nombreFamilia))) {
            return ['success' => false, 'errores' => ['nombre' => 'Nombre de familia obligatorio']];
        }

        if ($pasesAsignados < 1 || $pasesAsignados > 20) {
            return ['success' => false, 'errores' => ['pases' => 'Pases deben ser entre 1 y 20']];
        }

        $resultado = $this->invitadoModel->crear($eventoId, trim($nombreFamilia), $pasesAsignados);
        
        if ($resultado === false) {
            return ['success' => false, 'errores' => ['general' => 'Error al crear invitado']];
        }

        return ['success' => true, 'invitado' => $resultado];
    }

    /** Actualizar invitado */
    public function actualizar(int $id, string $nombreFamilia, int $pasesAsignados): array
    {
        if (empty(trim($nombreFamilia))) {
            return ['success' => false, 'errores' => ['nombre' => 'Nombre de familia obligatorio']];
        }

        if ($pasesAsignados < 1 || $pasesAsignados > 20) {
            return ['success' => false, 'errores' => ['pases' => 'Pases deben ser entre 1 y 20']];
        }

        $ok = $this->invitadoModel->actualizar($id, [
            'nombre_familia_invitado' => trim($nombreFamilia),
            'pases_asignados' => $pasesAsignados,
        ]);

        return ['success' => $ok];
    }

    /** Eliminar invitado */
    public function eliminar(int $id): array
    {
        $ok = $this->invitadoModel->eliminar($id);
        return ['success' => $ok];
    }

    /** Confirmar asistencia (RSVP) - desde vista pública */
    public function confirmar(string $token, int $pasesConfirmados, string $mensaje = ''): array
    {
        $invitado = $this->invitadoModel->obtenerPorToken($token);
        if (!$invitado) {
            return ['success' => false, 'error' => 'Invitación no válida'];
        }

        if ($pasesConfirmados < 1 || $pasesConfirmados > $invitado['pases_asignados']) {
            return ['success' => false, 'error' => 'Número de pases inválido'];
        }

        $ok = $this->invitadoModel->confirmarAsistencia($token, $pasesConfirmados, trim($mensaje));
        return ['success' => $ok];
    }

    /** Declinar invitación */
    public function declinar(string $token, string $mensaje = ''): array
    {
        $invitado = $this->invitadoModel->obtenerPorToken($token);
        if (!$invitado) {
            return ['success' => false, 'error' => 'Invitación no válida'];
        }

        $ok = $this->invitadoModel->declinar($token, trim($mensaje));
        return ['success' => $ok];
    }

    /** Estadísticas para panel cliente */
    public function estadisticas(int $eventoId): array
    {
        return $this->invitadoModel->estadisticasEvento($eventoId);
    }
}