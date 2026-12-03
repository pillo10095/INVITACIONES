<?php
/**
 * Image Service - GD Image Processing with EXIF Orientation & Security
 * sasinvitacion - Digital Invitations SaaS
 * Redimensiona, comprime, convierte a WebP y normaliza orientación EXIF
 */

declare(strict_types=1);

class ImageService
{
    private const MAX_WIDTH = 1920;
    private const MAX_HEIGHT = 1920;
    private const QUALITY = 82;
    private const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10MB
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /** Procesar imagen subida: validar, rotar según EXIF, redimensionar, convertir a WebP */
    public function procesar(string $tmpPath, string $destDir, string $filename): array
    {
        // 1. Validar MIME type real (no confiar en $_FILES['type'])
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmpPath);
        finfo_close($finfo);

        if (!in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Tipo de archivo no permitido. Solo JPG, PNG, WEBP.');
        }

        // 2. Verificar dimensiones reales con getimagesize (detecta archivos corruptos)
        $imageInfo = @getimagesize($tmpPath);
        if (!$imageInfo) {
            throw new RuntimeException('Archivo de imagen corrupto o inválido.');
        }

        // 3. Crear imagen GD desde archivo temporal
        $source = $this->crearDesdeMime($tmpPath, $mime);
        if (!$source) {
            throw new RuntimeException('No se pudo leer la imagen. Archivo corrupto o formato no soportado.');
        }

        // 4. CORREGIR ORIENTACIÓN EXIF (crítico para fotos de celular)
        $source = $this->corregirOrientacionExif($source, $tmpPath, $mime);

        // 5. Obtener dimensiones corregidas
        $origWidth = imagesx($source);
        $origHeight = imagesy($source);

        // 6. Calcular nuevas dimensiones manteniendo aspect ratio
        [$newWidth, $newHeight] = $this->calcularDimensiones($origWidth, $origHeight);

        // 7. Crear imagen redimensionada
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preservar transparencia para PNG/WebP
        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
            imagefill($resized, 0, 0, $transparent);
        }

        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
        imagedestroy($source);

        // 8. Generar nombre único WebP
        $webpName = pathinfo($filename, PATHINFO_FILENAME) . '_' . bin2hex(random_bytes(4)) . '.webp';
        $destPath = $destDir . '/' . $webpName;

        // 9. Guardar como WebP con calidad optimizada
        $success = imagewebp($resized, $destPath, self::QUALITY);
        imagedestroy($resized);

        if (!$success) {
            throw new RuntimeException('Error al guardar imagen procesada');
        }

        // 10. Verificar archivo resultante
        if (!file_exists($destPath) || filesize($destPath) === 0) {
            throw new RuntimeException('Archivo resultante vacío o no creado');
        }

        return [
            'path' => $destPath,
            'filename' => $webpName,
            'width' => $newWidth,
            'height' => $newHeight,
            'size' => filesize($destPath),
            'mime' => 'image/webp',
        ];
    }

    /** Crear recurso GD según MIME */
    private function crearDesdeMime(string $path, string $mime): ?\GdImage
    {
        return match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => null,
        };
    }

    /** CORREGIR ORIENTACIÓN EXIF - Crítico para fotos de iPhone/Android */
    private function corregirOrientacionExif(\GdImage $image, string $sourcePath, string $mime): \GdImage
    {
        // Solo JPEG tiene EXIF orientación relevante
        if ($mime !== 'image/jpeg') {
            return $image;
        }

        $exif = @exif_read_data($sourcePath, 'IFD0');
        if (!$exif || empty($exif['Orientation'])) {
            return $image;
        }

        $orientation = (int)$exif['Orientation'];
        
        // Si orientación es 1 (normal), no hacer nada
        if ($orientation === 1) {
            return $image;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        
        // Crear nueva imagen con dimensiones intercambiadas si es necesario
        $rotated = null;
        
        switch ($orientation) {
            case 2: // Flip horizontal
                $rotated = imagecreatetruecolor($width, $height);
                imagecopyresampled($rotated, $image, 0, 0, $width - 1, 0, $width, $height, -$width, $height);
                break;
                
            case 3: // Rotar 180°
                $rotated = imagecreatetruecolor($width, $height);
                imagecopyresampled($rotated, $image, 0, 0, $width - 1, $height - 1, $width, $height, -$width, -$height);
                break;
                
            case 4: // Flip vertical
                $rotated = imagecreatetruecolor($width, $height);
                imagecopyresampled($rotated, $image, 0, 0, 0, $height - 1, $width, $height, $width, -$height);
                break;
                
            case 5: // Flip horizontal + rotar 90° CW
                $rotated = imagecreatetruecolor($height, $width);
                imagecopyresampled($rotated, $image, 0, 0, 0, $height - 1, $height, $width, $width, -$height);
                break;
                
            case 6: // Rotar 90° CW (común en iPhone)
                $rotated = imagecreatetruecolor($height, $width);
                imagecopyresampled($rotated, $image, 0, 0, $width - 1, 0, $height, $width, -$width, $height);
                break;
                
            case 7: // Flip horizontal + rotar 90° CCW
                $rotated = imagecreatetruecolor($height, $width);
                imagecopyresampled($rotated, $image, 0, 0, 0, 0, $height, $width, $width, $height);
                break;
                
            case 8: // Rotar 90° CCW
                $rotated = imagecreatetruecolor($height, $width);
                imagecopyresampled($rotated, $image, 0, 0, 0, $height - 1, $height, $width, $width, $height);
                break;
        }

        if ($rotated) {
            // Preservar transparencia si aplica
            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($rotated, false);
                imagesavealpha($rotated, true);
            }
            imagedestroy($image);
            return $rotated;
        }

        return $image;
    }

    /** Calcular dimensiones manteniendo aspect ratio */
    private function calcularDimensiones(int $width, int $height): array
    {
        if ($width <= self::MAX_WIDTH && $height <= self::MAX_HEIGHT) {
            return [$width, $height];
        }

        $ratio = min(
            self::MAX_WIDTH / $width,
            self::MAX_HEIGHT / $height
        );

        return [
            (int)round($width * $ratio),
            (int)round($height * $ratio)
        ];
    }

    /** Validar archivo antes de procesar */
    public function validarArchivo(array $file): void
    {
        // Tamaño máximo: 10MB
        if ($file['size'] > self::MAX_FILE_SIZE) {
            throw new InvalidArgumentException('Archivo demasiado grande. Máximo 10MB.');
        }

        // Verificar error de upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error en la subida del archivo: ' . $this->uploadErrorMessage($file['error']));
        }

        // Verificar extensión (defensa en profundidad)
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Extensión no permitida.');
        }
    }

    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo supera el tamaño máximo permitido',
            UPLOAD_ERR_PARTIAL => 'La subida fue incompleta',
            UPLOAD_ERR_NO_FILE => 'No se subió ningún archivo',
            UPLOAD_ERR_NO_TMP_DIR => 'Falta directorio temporal en servidor',
            UPLOAD_ERR_CANT_WRITE => 'Error escribiendo en disco',
            UPLOAD_ERR_EXTENSION => 'Subida detenida por extensión PHP',
            default => 'Error desconocido en subida',
        };
    }

    /** Crear directorio de subida si no existe con .htaccess protector */
    public function ensureUploadDir(string $eventoId): string
    {
        $baseDir = __DIR__ . '/../../uploads/eventos';
        $eventDir = $baseDir . '/' . $eventoId;
        
        if (!is_dir($eventDir)) {
            mkdir($eventDir, 0755, true);
            
            // .htaccess para proteger uploads - solo servir imágenes
            $htaccess = $eventDir . '/.htaccess';
            if (!file_exists($htaccess)) {
                file_put_contents($htaccess, 
                    "Options -Indexes\n" .
                    "Require all denied\n" .
                    "<FilesMatch \"\\.(webp|jpg|jpeg|png|gif)$\">\n" .
                    "    Require all granted\n" .
                    "</FilesMatch>\n" .
                    "# Prevenir ejecución de scripts\n" .
                    "<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|php8|pl|py|jsp|asp|sh|cgi)$\">\n" .
                    "    Require all denied\n" .
                    "</FilesMatch>"
                );
            }
        }
        
        return $eventDir;
    }
}