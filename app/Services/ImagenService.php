<?php
declare(strict_types=1);

/** Fotos subidas desde el panel (Tabla 4.4): se validan, se ajustan a 1200 px y se guardan en WebP. */
final class ImagenService
{
    public const MAX_BYTES = 8 * 1024 * 1024;
    public const TIPOS = ['image/jpeg', 'image/png', 'image/webp'];
    private const ANCHO = 1200;
    private const CARPETAS = ['productos', 'encargos', 'piedras'];

    /** Revisa el archivo subido; el tipo se verifica por su contenido, no por la extensión. */
    public static function esValida(array $archivo): bool {
        return $archivo['error'] === UPLOAD_ERR_OK
            && $archivo['size'] <= self::MAX_BYTES
            && in_array((new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']), self::TIPOS, true);
    }

    /** Guarda la foto en public/uploads/<carpeta> y devuelve su ruta relativa a public/. */
    public static function guardar(string $origen, int $id, string $carpeta = 'productos'): string {
        if (!in_array($carpeta, self::CARPETAS, true)) throw new InvalidArgumentException('Carpeta no válida');
        $img = imagecreatefromstring((string)file_get_contents($origen));
        if ($img === false) throw new RuntimeException('Imagen no válida');
        if (imagesx($img) > self::ANCHO) $img = imagescale($img, self::ANCHO);
        $ruta = 'uploads/' . $carpeta . '/' . $id . '-' . bin2hex(random_bytes(4)) . '.webp';
        imagewebp($img, __DIR__ . '/../../public/' . $ruta, 82);
        imagedestroy($img);
        return $ruta;
    }

    /** Foto cuadrada y chica (piedras): recorta el centro y la deja de $lado px, porque se muestra en un círculo. */
    public static function guardarCuadrada(string $origen, int $id, string $carpeta, int $lado = 320): string {
        if (!in_array($carpeta, self::CARPETAS, true)) throw new InvalidArgumentException('Carpeta no válida');
        $img = imagecreatefromstring((string)file_get_contents($origen));
        if ($img === false) throw new RuntimeException('Imagen no válida');
        $s = min(imagesx($img), imagesy($img));
        $cuadro = imagecreatetruecolor($lado, $lado);
        imagecopyresampled($cuadro, $img, 0, 0, intdiv(imagesx($img) - $s, 2), intdiv(imagesy($img) - $s, 2), $lado, $lado, $s, $s);
        $ruta = 'uploads/' . $carpeta . '/' . $id . '-' . bin2hex(random_bytes(4)) . '.webp';
        imagewebp($cuadro, __DIR__ . '/../../public/' . $ruta, 82);
        imagedestroy($img);
        imagedestroy($cuadro);
        return $ruta;
    }
}
