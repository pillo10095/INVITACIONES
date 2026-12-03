<?php
/**
 * Foto Controller - Updated with storage limits and approval workflow
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/../../src/Model/FotoEvento.php';
require_once __DIR__ . '/../../src/Model/Evento.php';
require_once __DIR__ . '/../../src/Service/ImageService.php';
require_once __DIR__ . '/../../src/Service/ZipService.php';

class FotoController
{
    private FotoEvento $fotoModel;
    private Evento $eventoModel;
    private ImageService $imageService;
    private ZipService $zipService;

    public function __construct()
    {
        $this->fotoModel = new FotoEvento();
        $this->eventoModel = new Evento();
        $this->imageService = new ImageService();
        $this->zipService = new ZipService();
    }

    /** Subir foto (desde vista pública invitado) - con límites de almacenamiento */
    public function subir(int $eventoId, array $file, ?int $invitadoId = null): array
    {
        // 1. Verificar límite de almacenamiento del evento
        $limiteCheck = $this->eventoModel->verificarLimiteFotos($eventoId);
        if (!$limiteCheck['ok']) {
            return ['success' => false, 'error' => $limiteCheck['error']];
        }

        // 2. Validar archivo
        try {
            $this->imageService->validarArchivo($file);
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }

        // 3. Procesar imagen (resize, EXIF, WebP)
        $destDir = $this->imageService->ensureUploadDir((string)$eventoId);

        try {
            $resultado = $this->imageService->procesar($file['tmp_name'], $destDir, $file['name']);
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }

        // 4. Registrar en BD con información completa
        $rutaRelativa = 'uploads/eventos/' . $eventoId . '/' . $resultado['filename'];

        $fotoId = $this->fotoModel->crear(
            $eventoId, 
            $rutaRelativa, 
            $file['name'],           // nombre_original
            $resultado['size'],      // tamanio_bytes
            $resultado['mime'],      // mime_type
            $invitadoId
        );
        
        if ($fotoId === false) {
            @unlink($resultado['path']);
            return ['success' => false, 'error' => 'Error al registrar foto'];
        }

        return [
            'success' => true,
            'foto' => [
                'id' => $fotoId,
                'filename' => $resultado['filename'],
                'url' => '/' . $rutaRelativa,
                'size' => $resultado['size'],
                'disponibles' => $limiteCheck['disponibles'] - 1,
            ]
        ];
    }

    /** Subir múltiples fotos (desde panel cliente o invitado) */
    public function subirMultiples(int $eventoId, array $files, ?int $invitadoId = null): array
    {
        $subidas = [];
        $errores = [];

        foreach ($files['tmp_name'] as $index => $tmpName) {
            if ($files['error'][$index] !== UPLOAD_ERR_OK) continue;
            
            $file = [
                'name' => $files['name'][$index],
                'type' => $files['type'][$index],
                'tmp_name' => $tmpName,
                'error' => $files['error'][$index],
                'size' => $files['size'][$index],
            ];
            
            $resultado = $this->subir($eventoId, $file, $invitadoId);
            
            if ($resultado['success']) {
                $subidas[] = $resultado['foto'];
            } else {
                $errores[] = $file['name'] . ': ' . $resultado['error'];
            }
        }

        if (empty($subidas) && !empty($errores)) {
            return ['success' => false, 'error' => implode('; ', $errores)];
        }

        return [
            'success' => true,
            'subidas' => $subidas,
            'errores' => $errores ?: null,
        ];
    }

    /** Listar fotos de un evento (panel cliente) - todas incluidas no aprobadas */
    public function listar(int $eventoId, int $usuarioId): array
    {
        // Verificar ownership
        $stmt = db()->prepare("SELECT 1 FROM eventos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$eventoId, $usuarioId]);
        if (!$stmt->fetch()) {
            return [];
        }
        
        return $this->fotoModel->obtenerPorEvento($eventoId, false);
    }

    /** Aprobar/Desaprobar foto (cliente) - validar ownership */
    public function cambiarAprobacion(int $id, int $usuarioId, bool $aprobada): array
    {
        return $this->fotoModel->cambiarAprobacion($id, $usuarioId, $aprobada);
    }

    /** Eliminar foto (cliente) - validar ownership y borrar archivo físico */
    public function eliminar(int $id, int $usuarioId): array
    {
        return $this->fotoModel->eliminar($id, $usuarioId);
    }

    /** Descargar álbum como ZIP */
    public function descargarAlbum(int $eventoId, int $usuarioId, string $eventoTitulo): void
    {
        // Verificar ownership
        $stmt = db()->prepare("SELECT 1 FROM eventos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$eventoId, $usuarioId]);
        if (!$stmt->fetch()) {
            throw new RuntimeException('Evento no encontrado o sin permisos');
        }
        
        $this->zipService->descargarAlbum($eventoId, $eventoTitulo);
    }

    /** Contar fotos aprobadas */
    public function contar(int $eventoId): int
    {
        return $this->fotoModel->contarPorEvento($eventoId);
    }

    /** Obtener fotos públicas para galería en invitación */
    public function obtenerPublicas(int $eventoId): array
    {
        return $this->fotoModel->obtenerPublicas($eventoId);
    }
}