<?php
/**
 * Usuario Model
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class Usuario
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    /** Crear nuevo usuario (registro) */
    public function crear(string $nombre, string $email, string $password, string $telefono = '', string $rol = 'cliente'): int|false
    {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        
        $stmt = $this->db->prepare(
            "INSERT INTO usuarios (nombre, email, password_hash, telefono, rol) VALUES (?, ?, ?, ?, ?)"
        );
        
        try {
            $stmt->execute([$nombre, $email, $hash, $telefono, $rol]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // Duplicate entry
                return false;
            }
            throw $e;
        }
    }

    /** Buscar por email (para login) */
    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /** Buscar por ID */
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, nombre, email, telefono, rol, fecha_registro FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /** Verificar contraseña */
    public function verificarPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /** Actualizar perfil */
    public function actualizar(int $id, array $datos): bool
    {
        $campos = [];
        $valores = [];
        
        $permitidos = ['nombre', 'email', 'telefono'];
        foreach ($permitidos as $campo) {
            if (isset($datos[$campo])) {
                $campos[] = "$campo = ?";
                $valores[] = $datos[$campo];
            }
        }
        
        if (empty($campos)) return false;
        
        $valores[] = $id;
        $sql = "UPDATE usuarios SET " . implode(', ', $campos) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($valores);
    }

    /** Cambiar contraseña */
    public function cambiarPassword(int $id, string $nuevaPassword): bool
    {
        $hash = password_hash($nuevaPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $this->db->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?");
        return $stmt->execute([$hash, $id]);
    }

    /** Listar clientes (para admin) */
    public function listarClientes(int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, nombre, email, telefono, fecha_registro FROM usuarios WHERE rol = 'cliente' ORDER BY fecha_registro DESC LIMIT ? OFFSET ?"
        );
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    /** Contar total de clientes */
    public function contarClientes(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'cliente'");
        return (int)$stmt->fetchColumn();
    }
}