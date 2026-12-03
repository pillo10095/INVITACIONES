<?php
/**
 * Plantilla Controller
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../src/Model/Plantilla.php';

class PlantillaController
{
    private Plantilla $plantillaModel;

    public function __construct()
    {
        $this->plantillaModel = new Plantilla();
    }

    /** Catálogo público con filtros */
    public function catalogo(?string $categoria = null): array
    {
        $plantillas = $this->plantillaModel->obtenerActivas($categoria);
        $categorias = $this->plantillaModel->obtenerCategorias();
        
        return [
            'plantillas' => $plantillas,
            'categorias' => $categorias,
            'categoria_actual' => $categoria,
        ];
    }

    /** Detalle de plantilla (para demo/compra) */
    public function obtener(int $id): ?array
    {
        return $this->plantillaModel->obtenerPorId($id);
    }

    // --- Admin ---

    /** Listar todas para admin */
    public function listarAdmin(): array
    {
        return $this->plantillaModel->obtenerTodas();
    }

    /** Crear plantilla (admin) */
    public function crearAdmin(array $datos): array
    {
        $errores = $this->validarPlantilla($datos);
        if (!empty($errores)) {
            return ['success' => false, 'errores' => $errores];
        }

        $id = $this->plantillaModel->crear($datos);
        if ($id === false) {
            return ['success' => false, 'errores' => ['general' => 'Error al crear plantilla']];
        }

        return ['success' => true, 'id' => $id];
    }

    /** Actualizar plantilla (admin) */
    public function actualizarAdmin(int $id, array $datos): array
    {
        $errores = $this->validarPlantilla($datos, true);
        if (!empty($errores)) {
            return ['success' => false, 'errores' => $errores];
        }

        $ok = $this->plantillaModel->actualizar($id, $datos);
        return ['success' => $ok];
    }

    /** Eliminar/Desactivar plantilla (admin) */
    public function eliminarAdmin(int $id): array
    {
        $ok = $this->plantillaModel->eliminar($id);
        return ['success' => $ok];
    }

    private function validarPlantilla(array $datos, bool $esActualizacion = false): array
    {
        $errores = [];

        if (!$esActualizacion || isset($datos['nombre'])) {
            if (empty(trim($datos['nombre'] ?? ''))) {
                $errores['nombre'] = 'Nombre obligatorio';
            }
        }

        if (!$esActualizacion || isset($datos['categoria'])) {
            $categoriasValidas = ['boda', 'xv_anos', 'bautizo', 'infantil', 'otro'];
            if (empty($datos['categoria'] ?? '') || !in_array($datos['categoria'], $categoriasValidas)) {
                $errores['categoria'] = 'Categoría inválida';
            }
        }

        if (!$esActualizacion || isset($datos['precio'])) {
            if (!isset($datos['precio']) || !is_numeric($datos['precio']) || $datos['precio'] < 0) {
                $errores['precio'] = 'Precio inválido';
            }
        }

        if (!$esActualizacion || isset($datos['carpeta_tema'])) {
            if (empty(trim($datos['carpeta_tema'] ?? ''))) {
                $errores['carpeta_tema'] = 'Carpeta de tema obligatoria';
            }
        }

        if (!$esActualizacion || isset($datos['imagen_preview'])) {
            if (empty(trim($datos['imagen_preview'] ?? ''))) {
                $errores['imagen_preview'] = 'Imagen de preview obligatoria';
            }
        }

        return $errores;
    }
}