<?php
// Carpeta pública: la de este archivo (public/ en Docker; public_html en el hosting)
define('PUBLIC_DIR', __DIR__);
// Resto del proyecto: al lado de public/ (Docker) o en la carpeta mavs/, junto a public_html (cPanel sin SSH, ver README)
define('RAIZ', is_file(__DIR__ . '/../config/bootstrap.php') ? dirname(__DIR__) : dirname(__DIR__) . '/mavs');
require RAIZ . '/config/bootstrap.php';

$ruta = trim($_GET['r'] ?? 'inicio', '/') ?: 'inicio';
$rutas = [
    'inicio'             => [InicioController::class,   'index'],
    'catalogo'           => [CatalogoController::class, 'index'],
    'producto'           => [CatalogoController::class, 'ficha'],
    'personalizadas'     => [PaginaController::class,   'personalizadas'],
    'piedras'            => [PaginaController::class,   'piedras'],
    'nosotros'           => [PaginaController::class,   'nosotros'],
    'contacto'           => [PaginaController::class,   'contacto'],
    'whatsapp'           => [PaginaController::class,   'whatsapp'],
    'carrito'            => [CarritoController::class, 'ver'],
    'carrito/agregar'    => [CarritoController::class, 'agregar'],
    'carrito/quitar'     => [CarritoController::class, 'quitar'],
    'checkout'           => [CheckoutController::class, 'formulario'],
    'checkout/confirmar' => [CheckoutController::class, 'confirmar'],
    'pago/webhook'       => [PagoController::class,     'webhook'],
    'pago/resultado'     => [PagoController::class,     'resultado'],
    'admin/login'        => [AuthController::class,     'login'],
    'admin/logout'       => [AuthController::class,     'logout'],
    'admin/sesion'       => [AuthController::class,     'mantener'],
    'admin/productos'    => [AdminProductoController::class, 'index'],
    'admin/productos/editar'  => [AdminProductoController::class, 'editar'],
    'admin/productos/guardar' => [AdminProductoController::class, 'guardar'],
    'admin/productos/estado'  => [AdminProductoController::class, 'cambiarEstado'],
    'admin/productos/foto/borrar'    => [AdminProductoController::class, 'borrarFoto'],
    'admin/productos/foto/principal' => [AdminProductoController::class, 'fotoPrincipal'],
    'admin/pedidos'      => [AdminPedidoController::class,   'index'],
    'admin/pedidos/estado'    => [AdminPedidoController::class,   'cambiarEstado'],
    'admin/pedidos/reembolso' => [AdminPedidoController::class,   'reembolso'],
    'admin/pedidos/flete'     => [AdminPedidoController::class,   'ordenFlete'],
    'admin/contenidos'                   => [AdminContenidoController::class, 'index'],
    'admin/contenidos/punto'             => [AdminContenidoController::class, 'editarPunto'],
    'admin/contenidos/punto/guardar'     => [AdminContenidoController::class, 'guardarPunto'],
    'admin/contenidos/punto/borrar'      => [AdminContenidoController::class, 'borrarPunto'],
    'admin/contenidos/testimonio'        => [AdminContenidoController::class, 'editarTestimonio'],
    'admin/contenidos/testimonio/guardar' => [AdminContenidoController::class, 'guardarTestimonio'],
    'admin/contenidos/testimonio/borrar' => [AdminContenidoController::class, 'borrarTestimonio'],
    'admin/contenidos/encargo'           => [AdminContenidoController::class, 'editarCaso'],
    'admin/contenidos/encargo/guardar'   => [AdminContenidoController::class, 'guardarCaso'],
    'admin/contenidos/encargo/borrar'    => [AdminContenidoController::class, 'borrarCaso'],
    'admin/contenidos/piedra'            => [AdminContenidoController::class, 'editarPiedra'],
    'admin/contenidos/piedra/guardar'    => [AdminContenidoController::class, 'guardarPiedra'],
];

if (!isset($rutas[$ruta])) {
    http_response_code(404);
    require RAIZ . '/app/Views/errores/404.php';
    exit;
}

if (str_starts_with($ruta, 'admin/') && $ruta !== 'admin/login') {
    Auth::requerirSesion();          // redirige al login si no hay sesión
}
[$clase, $metodo] = $rutas[$ruta];
(new $clase())->$metodo();
