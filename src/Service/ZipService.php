<?php
/**
 * Zip Service - Descarga de álbumes
 * sasinvitacion - Digital Invitations SaaS
 * Usa ZipArchive para crear ZIP streaming
 */

declare(strict_types=1);

require_once __DIR__ . '/../../src/Model/FotoEvento.php';

class ZipService
{
    private FotoEvento $fotoModel;

    public function __construct()
    {
        $this->fotoModel = new FotoEvento();
    }

    /** Crear y descargar ZIP con todas las fotos aprobadas de un evento */
    public function descargarAlbum(int $eventoId, string $eventoTitulo): void
    {
        $fotos = $this->fotoModel->obtenerPorEvento($eventoId, true);
        
        if (empty($fotos)) {
            throw new RuntimeException('No hay fotos aprobadas para descargar');
        }

        // Nombre del archivo ZIP
        $slugTitulo = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $eventoTitulo), '_'));
        $zipName = "album_{$slugTitulo}_" . date('Ymd_His') . '.zip';

        // Headers para descarga streaming
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipName . '"');
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');

        // Crear ZIP en salida directa (streaming) para evitar memoria
        $zip = new ZipArchive();
        $tempStream = 'php://output';
        
        if ($zip->open($tempStream, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo ZIP');
        }

        foreach ($fotos as $foto) {
            $filePath = $foto['ruta_archivo'];
            
            if (!file_exists($filePath)) {
                continue; // Saltar archivos faltantes
            }

            // Nombre dentro del ZIP: nombre_familia_original.webp
            $nombreFamilia = $foto['nombre_familia_invitado'] ?? 'invitado';
            $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $nombreFamilia);
            $ext = pathinfo($filePath, PATHINFO_EXTENSION);
            $zipName = "{$safeName}_{$foto['id']}.{$ext}";

            $zip->addFile($filePath, $zipName);
        }

        $zip->close();
        exit;
    }

    /** Crear ZIP en archivo temporal (para archivos grandes) */
    public function crearZipTemporal(int $eventoId, string $eventoTitulo): string
    {
        $fotos = $this->fotoModel->obtenerPorEvento($eventoId, true);
        
        if (empty($fotos)) {
            throw new RuntimeException('No hay fotos aprobadas');
        }

        $slugTitulo = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $eventoTitulo), '_'));
        $zipName = "album_{$slugTitulo}_" . date('Ymd_His') . '.zip';
        $tempPath = sys_get_temp_dir() . '/' . $zipName;

        $zip = new ZipArchive();
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear ZIP temporal');
        }

        foreach ($fotos as $foto) {
            $filePath = $foto['ruta_archivo'];
            if (!file_exists($filePath)) continue;

            $nombreFamilia = $foto['nombre_familia_invitado'] ?? 'invitado';
            $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $nombreFamilia);
            $ext = pathinfo($filePath, PATHINFO_EXTENSION);
            $zip->addFile($filePath, "{$safeName}_{$foto['id']}.{$ext}");
        }

        $zip->close();
        return $tempPath;
    }
}