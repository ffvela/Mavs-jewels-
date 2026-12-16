<?php
declare(strict_types=1);

/** Fotos subidas desde el panel (Tabla 4.4): se validan, se ajustan a 1200 px y se guardan en WebP. */
final class ImagenService
{
    public const MAX_BYTES = 12 * 1024 * 1024;   // igual que upload_max_filesize (Dockerfile y public/.user.ini)
    public const TIPOS = ['image/jpeg', 'image/png', 'image/webp'];
    private const ANCHO = 1200;
    private const CARPETAS = ['productos', 'encargos', 'piedras'];

    /** Revisa el archivo subido; el tipo se verifica por su contenido, no por la extensión. */
    public static function esValida(array $archivo): bool {
        return $archivo['error'] === UPLOAD_ERR_OK
            && $archivo['size'] <= self::MAX_BYTES
            && in_array((new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']), self::TIPOS, true);
    }

    /** Mensaje para la administradora cuando la foto no sirve: distingue una foto muy pesada de otro problema. */
    public static function mensajeError(array $archivo): string {
        if (in_array($archivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $archivo['size'] > self::MAX_BYTES) {
            return 'La foto pesa más de 12 MB. Elige una más liviana o sácala con menos resolución.';
        }
        if ($archivo['error'] !== UPLOAD_ERR_OK) return 'La foto no alcanzó a subir. Inténtalo de nuevo.';
        return 'La foto debe ser JPG, PNG o WebP.';
    }

    /** Abre la foto y la endereza: los celulares guardan la orientación aparte (EXIF) y GD la ignora. */
    private static function abrir(string $origen) {
        $img = imagecreatefromstring((string)file_get_contents($origen));
        if ($img === false) throw new RuntimeException('Imagen no válida');
        if (!imageistruecolor($img)) imagepalettetotruecolor($img);   // PNG de pocos colores: WebP no los acepta y quedaría un archivo vacío
        imagealphablending($img, false);
        imagesavealpha($img, true);                                    // conserva la transparencia de los PNG
        $orientacion = 1;
        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($origen);   // PNG y WebP no traen EXIF: se dejan tal cual
            $orientacion = (int)($exif['Orientation'] ?? 1);
        }
        if (in_array($orientacion, [2, 4, 5, 7], true)) imageflip($img, IMG_FLIP_HORIZONTAL);
        $giro = [3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90][$orientacion] ?? 0;   // grados, antihorario
        if ($giro) {
            $girada = imagerotate($img, $giro, 0);
            imagedestroy($img);
            $img = $girada;
        }
        return $img;
    }

    /** Guarda la foto en public/uploads/<carpeta> y devuelve su ruta relativa a public/. */
    public static function guardar(string $origen, int $id, string $carpeta = 'productos'): string {
        if (!in_array($carpeta, self::CARPETAS, true)) throw new InvalidArgumentException('Carpeta no válida');
        $img = self::abrir($origen);
        if (imagesx($img) > self::ANCHO) $img = imagescale($img, self::ANCHO);
        $ruta = 'uploads/' . $carpeta . '/' . $id . '-' . bin2hex(random_bytes(4)) . '.webp';
        self::escribirWebp($img, $ruta);
        imagedestroy($img);
        return $ruta;
    }

    /** Foto cuadrada y chica (piedras): recorta el centro y la deja de $lado px, porque se muestra en un círculo. */
    public static function guardarCuadrada(string $origen, int $id, string $carpeta, int $lado = 320): string {
        if (!in_array($carpeta, self::CARPETAS, true)) throw new InvalidArgumentException('Carpeta no válida');
        $img = self::abrir($origen);
        $s = min(imagesx($img), imagesy($img));
        $cuadro = imagecreatetruecolor($lado, $lado);
        imagefill($cuadro, 0, 0, imagecolorallocate($cuadro, 255, 255, 255));   // fondo blanco: un PNG transparente no queda negro
        imagealphablending($cuadro, true);
        imagecopyresampled($cuadro, $img, 0, 0, intdiv(imagesx($img) - $s, 2), intdiv(imagesy($img) - $s, 2), $lado, $lado, $s, $s);
        $ruta = 'uploads/' . $carpeta . '/' . $id . '-' . bin2hex(random_bytes(4)) . '.webp';
        self::escribirWebp($cuadro, $ruta);
        imagedestroy($img);
        imagedestroy($cuadro);
        return $ruta;
    }

    /** Guarda en WebP y verifica que el archivo quedó con contenido (GD a veces falla sin lanzar error). */
    private static function escribirWebp($img, string $ruta): void {
        $archivo = PUBLIC_DIR . '/' . $ruta;
        if (!imagewebp($img, $archivo, 82) || !is_file($archivo) || filesize($archivo) === 0) {
            if (is_file($archivo)) unlink($archivo);
            throw new RuntimeException('No se pudo guardar la foto en WebP');
        }
    }
}
