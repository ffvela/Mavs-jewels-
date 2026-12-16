<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();
// Carpeta pública (fotos, uploads, videos). index.php la define; si no, PUBLIC_DIR del .env o public/ del proyecto.
defined('PUBLIC_DIR') || define('PUBLIC_DIR', ($_ENV['PUBLIC_DIR'] ?? '') ?: dirname(__DIR__) . '/public');

// Fuera del entorno local los errores se guardan en el log y nunca se muestran: revelarían rutas y consultas SQL
$enLocal = ($_ENV['APP_ENV'] ?? 'production') === 'local';
error_reporting(E_ALL);
ini_set('display_errors', $enLocal ? '1' : '0');
ini_set('log_errors', '1');
if (!$enLocal) {
    set_exception_handler(function (Throwable $e): void {
        error_log((string)$e);
        if (!headers_sent()) http_response_code(500);
        echo 'Ocurrió un error. Intenta de nuevo en unos minutos.';
    });
}
header_remove('X-Powered-By');   // no anunciar la versión de PHP

date_default_timezone_set('America/Santiago');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => true,       // la cookie solo viaja por HTTPS
    'httponly' => true,       // JavaScript no puede leerla
    'samesite' => 'Lax',      // no se envía en peticiones de otros sitios
]);
session_start();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function csrf_campo(): string {
    return '<input type="hidden" name="csrf" value="'
         . htmlspecialchars($_SESSION['csrf']) . '">';
}

function csrf_validar(): void {
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        // El envío superó post_max_size (casi siempre, una foto muy pesada): PHP descartó todo el formulario
        aviso('La foto pesa demasiado (máximo 12 MB) y no se guardó nada. Elige una más liviana e inténtalo de nuevo.', 'error');
        $volver = parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH) ?: '/admin/productos';
        $consulta = parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_QUERY);
        header('Location: ' . (str_starts_with($volver, '/admin/') ? $volver . ($consulta ? '?' . $consulta : '') : '/admin/productos'));
        exit;
    }
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('La solicitud no es válida. Recarga la página e inténtalo de nuevo.');
    }
}

/* ---------- Ayudas para las vistas ---------- */

/** Escapa un texto para mostrarlo en HTML (prevención de XSS). */
function e(mixed $texto): string {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

/** Ruta interna del sitio: url('catalogo') → /catalogo */
function url(string $ruta = ''): string {
    return '/' . ltrim($ruta, '/');
}

/** Formato de precio chileno: 18000 → $18.000 */
function precio(int|string $monto): string {
    return '$' . number_format((int)$monto, 0, ',', '.');
}

/** Enlace de WhatsApp con mensaje prellenado. */
function whatsapp(string $mensaje): string {
    return 'https://wa.me/' . $_ENV['WHATSAPP'] . '?text=' . rawurlencode($mensaje);
}

/** Muestra una vista dentro de la cabecera y el pie del sitio. */
function vista(string $__nombre, array $__datos = [], string $__layout = 'publico'): void {
    extract($__datos, EXTR_SKIP);          // las variables de la vista no pueden pisar estos nombres internos
    $vista = __DIR__ . '/../app/Views/' . $__nombre . '.php';
    require __DIR__ . '/../app/Views/layout/' . $__layout . '.php';
}

function redirigir(string $ruta): never {
    header('Location: ' . url($ruta));
    exit;
}

/** Mensaje de una sola vez entre una solicitud y la siguiente. */
function aviso(?string $texto = null, string $tipo = 'ok'): ?array {
    if ($texto !== null) {
        $_SESSION['aviso'] = ['texto' => $texto, 'tipo' => $tipo];
        return null;
    }
    $a = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    return $a;
}

/** Nombre de archivo de la foto de una piedra: "Lapislázuli" → "lapislazuli", "Ojo de tigre" → "ojo-de-tigre". */
function slug_piedra(string $nombre): string {
    $alias = ['Aventurina' => 'Aventurina verde'];   // la guía usa los dos nombres para la misma piedra
    $nombre = $alias[$nombre] ?? $nombre;
    $s = strtr(mb_strtolower($nombre), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}

/**
 * Muestra una piedra (página Piedras, ficha de producto y panel). En orden: la foto subida desde el panel,
 * la foto incluida en public/img/piedras/<slug>.webp o, si no hay ninguna, un círculo con CSS en sus colores.
 */
function gema(string $nombre, string $clase = ''): string {
    static $subidas = null;
    $subidas ??= Contenido::fotosPiedras();
    $foto = $subidas[$nombre] ?? 'img/piedras/' . slug_piedra($nombre) . '.webp';
    if (is_file(PUBLIC_DIR . '/' . $foto)) {
        return '<img class="gema-css gema-foto ' . e($clase) . '" src="/' . $foto . '" alt="" width="160" height="160" loading="lazy">';
    }
    static $colores = null;
    $colores ??= (require __DIR__ . '/guia_piedras.php')['colores'];
    $c = $colores[$nombre] ?? ['#eeeeee', '#999999'];
    $fondo = !empty($c[2])
        ? "linear-gradient(115deg,{$c[1]} 0%,{$c[0]} 28%,{$c[1]} 46%,{$c[0]} 62%,{$c[1]} 88%)"
        : "radial-gradient(circle at 32% 28%,#fff 0%,{$c[0]} 22%,{$c[1]} 100%)";
    return '<span class="gema-css ' . e($clase) . '" style="background:' . $fondo . '" aria-hidden="true"></span>';
}

/** Huella SHA-256 de la IP de quien visita: sirve para poner límites sin guardar la IP misma. */
function ip_cliente(): string {
    return hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? ''));
}

/** Enlace a WhatsApp que pasa por /whatsapp para contar el clic (RF-25). */
function enlace_whatsapp(string $mensaje, string $desde): string {
    return url('whatsapp') . '?' . http_build_query(['desde' => $desde, 'm' => $mensaje]);
}
