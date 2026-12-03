<?php
/**
 * Plantilla Model
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class Plantilla
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    /** Obtener plantillas activas para catálogo público */
    public function obtenerActivas(?string $categoria = null): array
    {
        $sql = "SELECT * FROM plantillas WHERE activa = 1";
        $params = [];
        
        if ($categoria) {
            $sql .= " AND categoria = ?";
            $params[] = $categoria;
        }
        
        $sql .= " ORDER BY categoria, nombre";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Obtener plantilla por ID */
    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM plantillas WHERE id = ?");
        $stmt->execute([$id]);
        $plantilla = $stmt->fetch();
        return $plantilla ?: null;
    }

    /** Obtener todas (para admin) */
    public function obtenerTodas(): array
    {
        $stmt = $this->db->query("SELECT * FROM plantillas ORDER BY categoria, nombre");
        return $stmt->fetchAll();
    }

    /** Crear plantilla (admin) */
    public function crear(array $datos): int|false
    {
        $stmt = $this->db->prepare(
            "INSERT INTO plantillas (nombre, categoria, descripcion, precio, imagen_preview, carpeta_tema, activa) 
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        
        try {
            $stmt->execute([
                $datos['nombre'],
                $datos['categoria'],
                $datos['descripcion'] ?? '',
                $datos['precio'],
                $datos['imagen_preview'],
                $datos['carpeta_tema'],
                $datos['activa'] ?? 1
            ]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /** Actualizar plantilla (admin) */
    public function actualizar(int $id, array $datos): bool
    {
        $campos = [];
        $valores = [];
        
        $permitidos = ['nombre', 'categoria', 'descripcion', 'precio', 'imagen_preview', 'carpeta_tema', 'activa'];
        foreach ($permitidos as $campo) {
            if (isset($datos[$campo])) {
                $campos[] = "$campo = ?";
                $valores[] = $datos[$campo];
            }
        }
        
        if (empty($campos)) return false;
        
        $valores[] = $id;
        $sql = "UPDATE plantillas SET " . implode(', ', $campos) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($valores);
    }

    /** Eliminar (desactivar) plantilla */
    public function eliminar(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE plantillas SET activa = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /** Obtener categorías distintas */
    public function obtenerCategorias(): array
    {
        $stmt = $this->db->query("SELECT DISTINCT categoria FROM plantillas WHERE activa = 1 ORDER BY categoria");
        return array_column($stmt->fetchAll(), 'categoria');
    }
}