<?php
/**
 * Auth Controller
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../src/Model/Usuario.php';

class AuthController
{
    private Usuario $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new Usuario();
    }

    /** Registrar nuevo cliente */
    public function registrar(array $datos): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Validaciones
        $errores = $this->validarRegistro($datos);
        if (!empty($errores)) {
            return ['success' => false, 'errores' => $errores];
        }

        $usuarioId = $this->usuarioModel->crear(
            $datos['nombre'],
            $datos['email'],
            $datos['password'],
            $datos['telefono'] ?? '',
            'cliente'
        );

        if ($usuarioId === false) {
            return ['success' => false, 'errores' => ['email' => 'El email ya está registrado']];
        }

        // Auto-login tras registro
        $_SESSION['usuario_id'] = $usuarioId;
        $_SESSION['usuario_nombre'] = $datos['nombre'];
        $_SESSION['usuario_rol'] = 'cliente';
        session_regenerate_id(true);

        return ['success' => true, 'redirect' => '/cliente/panel.php'];
    }

    /** Iniciar sesión */
    public function login(string $email, string $password): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $usuario = $this->usuarioModel->buscarPorEmail($email);
        
        if (!$usuario || !$this->usuarioModel->verificarPassword($password, $usuario['password_hash'])) {
            return ['success' => false, 'errores' => ['general' => 'Email o contraseña incorrectos']];
        }

        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
        $_SESSION['usuario_rol'] = $usuario['rol'];
        session_regenerate_id(true);

        $redirect = $usuario['rol'] === 'admin' ? '/admin/dashboard.php' : '/cliente/panel.php';
        return ['success' => true, 'redirect' => $redirect];
    }

    /** Cerrar sesión */
    public function logout(): void
    {
        session_destroy();
        session_start(); // Nueva sesión limpia
    }

    /** Verificar si está logueado */
    public static function estaLogueado(): bool
    {
        return isset($_SESSION['usuario_id']);
    }

    /** Obtener usuario actual */
    public static function usuarioActual(): ?array
    {
        if (!self::estaLogueado()) return null;
        
        return [
            'id' => $_SESSION['usuario_id'],
            'nombre' => $_SESSION['usuario_nombre'],
            'rol' => $_SESSION['usuario_rol'],
        ];
    }

    /** Requerir login (redirige si no) */
    public static function requerirLogin(): void
    {
        if (!self::estaLogueado()) {
            header('Location: /public/index.php?login=required');
            exit;
        }
    }

    /** Requerir rol admin */
    public static function requerirAdmin(): void
    {
        self::requerirLogin();
        if ($_SESSION['usuario_rol'] !== 'admin') {
            header('Location: /cliente/panel.php?error=unauthorized');
            exit;
        }
    }

    /** Requerir rol cliente */
    public static function requerirCliente(): void
    {
        self::requerirLogin();
        if ($_SESSION['usuario_rol'] !== 'cliente') {
            header('Location: /admin/dashboard.php?error=unauthorized');
            exit;
        }
    }

    private function validarRegistro(array $datos): array
    {
        $errores = [];

        if (empty(trim($datos['nombre'] ?? ''))) {
            $errores['nombre'] = 'El nombre es obligatorio';
        } elseif (strlen($datos['nombre']) > 100) {
            $errores['nombre'] = 'El nombre es demasiado largo';
        }

        if (empty($datos['email'] ?? '') || !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            $errores['email'] = 'Email inválido';
        }

        if (empty($datos['password'] ?? '') || strlen($datos['password']) < 8) {
            $errores['password'] = 'La contraseña debe tener al menos 8 caracteres';
        }

        if (($datos['password'] ?? '') !== ($datos['password_confirm'] ?? '')) {
            $errores['password_confirm'] = 'Las contraseñas no coinciden';
        }

        if (!empty($datos['telefono'] ?? '') && !preg_match('/^[\d\s\-\+\(\)]{7,20}$/', $datos['telefono'])) {
            $errores['telefono'] = 'Teléfono inválido';
        }

        return $errores;
    }
}