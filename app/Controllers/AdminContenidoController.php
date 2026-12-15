<?php
declare(strict_types=1);

/** Panel: contenidos editables del sitio, puntos de venta y testimonios (RF-19). */
final class AdminContenidoController
{
    private const TIPOS_IDENTIFICACION = ['anonimo' => 'Anónima', 'iniciales' => 'Con iniciales', 'nombre' => 'Con su nombre'];

    public function index(): void {
        vista('admin/contenidos', [
            'titulo' => 'Contenidos · Panel', 'seccion' => 'contenidos',
            'puntos' => Contenido::listarPuntos(), 'testimonios' => Contenido::listarTestimonios(),
            'tipos' => self::TIPOS_IDENTIFICACION,
        ], 'panel');
    }

    /* ---------- Puntos de venta ---------- */

    public function editarPunto(array $errores = [], ?array $datos = null): void {
        $id = (int)($_GET['id'] ?? 0);
        $p = $datos ?? ($id ? Contenido::buscarPunto($id) : null) ?? [
            'id_punto' => 0, 'lugar' => '', 'direccion' => '', 'fecha_inicio' => date('Y-m-d'),
            'fecha_fin' => date('Y-m-d', strtotime('+6 days')), 'horario' => '', 'visible' => 1,
        ];
        vista('admin/punto_form', [
            'titulo' => ($p['id_punto'] ? 'Editar' : 'Nuevo') . ' punto de venta · Panel', 'seccion' => 'contenidos',
            'p' => $p, 'errores' => $errores,
        ], 'panel');
    }

    public function guardarPunto(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/contenidos');
        csrf_validar();
        $d = [
            'id_punto'     => (int)($_POST['id_punto'] ?? 0),
            'lugar'        => trim(strip_tags((string)($_POST['lugar'] ?? ''))),
            'direccion'    => trim(strip_tags((string)($_POST['direccion'] ?? ''))),
            'fecha_inicio' => (string)($_POST['fecha_inicio'] ?? ''),
            'fecha_fin'    => (string)($_POST['fecha_fin'] ?? ''),
            'horario'      => trim(strip_tags((string)($_POST['horario'] ?? ''))),
            'visible'      => empty($_POST['visible']) ? 0 : 1,
        ];
        $e = [];
        if (mb_strlen($d['lugar']) < 3 || mb_strlen($d['lugar']) > 120) $e['lugar'] = 'Entre 3 y 120 caracteres.';
        if (mb_strlen($d['direccion']) > 200) $e['direccion'] = 'Máximo 200 caracteres.';
        if (mb_strlen($d['horario']) > 60) $e['horario'] = 'Máximo 60 caracteres.';
        if (!self::esFecha($d['fecha_inicio'])) $e['fecha_inicio'] = 'Elige una fecha válida.';
        if (!self::esFecha($d['fecha_fin'])) $e['fecha_fin'] = 'Elige una fecha válida.';
        elseif (!isset($e['fecha_inicio']) && $d['fecha_fin'] < $d['fecha_inicio']) $e['fecha_fin'] = 'Debe ser igual o posterior a la fecha de inicio.';
        if ($e) {
            $this->editarPunto($e, $d);
            return;
        }
        Contenido::guardarPunto($d);
        aviso('Punto de venta guardado.');
        redirigir('admin/contenidos');
    }

    public function borrarPunto(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/contenidos');
        csrf_validar();
        Contenido::borrarPunto((int)($_POST['id'] ?? 0));
        aviso('Punto de venta eliminado.');
        redirigir('admin/contenidos');
    }

    /* ---------- Testimonios ---------- */

    public function editarTestimonio(array $errores = [], ?array $datos = null): void {
        $id = (int)($_GET['id'] ?? 0);
        $t = $datos ?? ($id ? Contenido::buscarTestimonio($id) : null) ?? [
            'id_testimonio' => 0, 'nombre_mostrado' => '', 'tipo_identificacion' => 'anonimo', 'texto' => '', 'video' => null, 'visible' => 1,
        ];
        vista('admin/testimonio_form', [
            'titulo' => ($t['id_testimonio'] ? 'Editar' : 'Nuevo') . ' testimonio · Panel', 'seccion' => 'contenidos',
            't' => $t, 'errores' => $errores, 'tipos' => self::TIPOS_IDENTIFICACION, 'videos' => Contenido::videosDisponibles(),
        ], 'panel');
    }

    public function guardarTestimonio(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/contenidos');
        csrf_validar();
        $video = (string)($_POST['video'] ?? '');
        $d = [
            'id_testimonio'       => (int)($_POST['id_testimonio'] ?? 0),
            'nombre_mostrado'     => trim(strip_tags((string)($_POST['nombre_mostrado'] ?? ''))),
            'tipo_identificacion' => (string)($_POST['tipo_identificacion'] ?? 'anonimo'),
            'texto'               => trim(strip_tags((string)($_POST['texto'] ?? ''))),
            'video'               => $video === '' ? null : $video,
            'visible'             => empty($_POST['visible']) ? 0 : 1,
        ];
        $e = [];
        if (!isset(self::TIPOS_IDENTIFICACION[$d['tipo_identificacion']])) $e['tipo_identificacion'] = 'Elige una opción.';
        if ($d['tipo_identificacion'] !== 'anonimo' && mb_strlen($d['nombre_mostrado']) < 2) $e['nombre_mostrado'] = 'Escribe el nombre o las iniciales que autorizó.';
        if (mb_strlen($d['nombre_mostrado']) > 80) $e['nombre_mostrado'] = 'Máximo 80 caracteres.';
        if (mb_strlen($d['texto']) < 3 || mb_strlen($d['texto']) > 500) $e['texto'] = 'Entre 3 y 500 caracteres.';
        if ($d['video'] !== null && !in_array($d['video'], Contenido::videosDisponibles(), true)) $e['video'] = 'Ese video no está en la carpeta de videos.';
        if ($e) {
            $this->editarTestimonio($e, $d);
            return;
        }
        if ($d['tipo_identificacion'] === 'anonimo') $d['nombre_mostrado'] = 'Clienta de Mavs Jewelry';
        Contenido::guardarTestimonio($d);
        aviso('Testimonio guardado.');
        redirigir('admin/contenidos');
    }

    public function borrarTestimonio(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/contenidos');
        csrf_validar();
        Contenido::borrarTestimonio((int)($_POST['id'] ?? 0));
        aviso('Testimonio eliminado.');
        redirigir('admin/contenidos');
    }

    private static function esFecha(string $f): bool {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d !== false && $d->format('Y-m-d') === $f;
    }
}
