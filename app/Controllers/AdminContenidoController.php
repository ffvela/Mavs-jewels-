<?php
declare(strict_types=1);

/** Panel: contenidos editables del sitio, puntos de venta, testimonios, ejemplos de encargos y piedras (RF-19). */
final class AdminContenidoController
{
    private const TIPOS_IDENTIFICACION = ['anonimo' => 'Anónima', 'iniciales' => 'Con iniciales', 'nombre' => 'Con su nombre'];

    public function index(): void {
        vista('admin/contenidos', [
            'titulo' => 'Contenidos · Panel', 'seccion' => 'contenidos',
            'puntos' => Contenido::listarPuntos(), 'testimonios' => Contenido::listarTestimonios(),
            'casos' => Contenido::listarCasos(), 'piedras' => Contenido::listarPiedrasPanel(),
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

    /* ---------- Ejemplos de encargos (página Personalizadas) ---------- */

    public function editarCaso(array $errores = [], ?array $datos = null): void {
        $id = (int)($_GET['id'] ?? 0);
        $c = $datos ?? ($id ? Contenido::buscarCaso($id) : null) ?? [
            'id_caso' => 0, 'titulo' => '', 'para' => '', 'texto' => '', 'detalles' => '', 'foto' => '', 'visible' => 1,
        ];
        vista('admin/caso_form', [
            'titulo' => ($c['id_caso'] ? 'Editar' : 'Nuevo') . ' ejemplo de encargo · Panel', 'seccion' => 'contenidos',
            'c' => $c, 'errores' => $errores,
        ], 'panel');
    }

    public function guardarCaso(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/contenidos');
        csrf_validar();
        $d = [
            'id_caso'  => (int)($_POST['id_caso'] ?? 0),
            'titulo'   => trim(strip_tags((string)($_POST['titulo'] ?? ''))),
            'para'     => trim(strip_tags((string)($_POST['para'] ?? ''))),
            'texto'    => trim(strip_tags((string)($_POST['texto'] ?? ''))),
            'detalles' => trim(strip_tags((string)($_POST['detalles'] ?? ''))),
            'visible'  => empty($_POST['visible']) ? 0 : 1,
        ];
        $actual = $d['id_caso'] ? Contenido::buscarCaso($d['id_caso']) : null;
        if ($d['id_caso'] && !$actual) redirigir('admin/contenidos');
        $d['foto'] = $actual['foto'] ?? '';
        $e = [];
        if (mb_strlen($d['titulo']) < 3 || mb_strlen($d['titulo']) > 80) $e['titulo'] = 'Entre 3 y 80 caracteres.';
        if (mb_strlen($d['para']) > 60) $e['para'] = 'Máximo 60 caracteres.';
        if (mb_strlen($d['texto']) < 10 || mb_strlen($d['texto']) > 400) $e['texto'] = 'Entre 10 y 400 caracteres.';
        if (mb_strlen($d['detalles']) > 120) $e['detalles'] = 'Máximo 120 caracteres.';
        $foto = $_FILES['foto'] ?? null;
        $hayFoto = $foto && $foto['error'] !== UPLOAD_ERR_NO_FILE;
        if ($hayFoto && !ImagenService::esValida($foto)) $e['foto'] = ImagenService::mensajeError($foto);
        if (!$hayFoto && $d['foto'] === '') $e['foto'] = 'Sube una foto de la pieza.';
        if ($e) {
            $this->editarCaso($e, $d);
            return;
        }
        $id = Contenido::guardarCaso($d);
        if ($hayFoto) {
            try {
                Contenido::cambiarFotoCaso($id, ImagenService::guardar($foto['tmp_name'], $id, 'encargos'));
                self::borrarArchivo($d['foto']);   // la foto anterior, si la reemplazó
            } catch (Throwable $ex) {
                error_log('No se pudo procesar la foto del encargo ' . $id . ': ' . $ex->getMessage());
                if ($d['foto'] === '') Contenido::ocultarCaso($id);   // nuevo y sin foto: no mostrarlo roto
                aviso('El texto se guardó, pero la foto no se pudo procesar' . ($d['foto'] === '' ? ' y el ejemplo quedó oculto' : '') .
                      '. Intenta con otra foto.', 'error');
                redirigir('admin/contenidos/encargo?id=' . $id);
            }
        }
        aviso('Ejemplo de encargo guardado.');
        redirigir('admin/contenidos');
    }

    public function borrarCaso(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/contenidos');
        csrf_validar();
        self::borrarArchivo(Contenido::borrarCaso((int)($_POST['id'] ?? 0)));
        aviso('Ejemplo de encargo eliminado.');
        redirigir('admin/contenidos');
    }

    /* ---------- Piedras (página Piedras y fichas de producto) ----------
       Solo se cambia la foto y el significado. No se crean, renombran ni eliminan desde el panel, porque la guía
       “Dime qué te está pasando” y las combinaciones (config/guia_piedras.php) buscan las piedras por su nombre. */

    public function editarPiedra(array $errores = [], ?array $datos = null): void {
        $p = $datos ?? Contenido::buscarPiedra((int)($_GET['id'] ?? 0));
        if (!$p) redirigir('admin/contenidos');
        vista('admin/piedra_form', [
            'titulo' => 'Editar piedra · Panel', 'seccion' => 'contenidos', 'p' => $p, 'errores' => $errores,
        ], 'panel');
    }

    public function guardarPiedra(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/contenidos');
        csrf_validar();
        $actual = Contenido::buscarPiedra((int)($_POST['id_piedra'] ?? 0));
        if (!$actual) redirigir('admin/contenidos');
        $d = $actual;   // el nombre y la foto actual vienen de la base de datos, no del formulario
        $d['significado'] = trim(strip_tags((string)($_POST['significado'] ?? '')));
        $quitarFoto = !empty($_POST['quitar_foto']);
        $e = [];
        if (mb_strlen($d['significado']) < 10 || mb_strlen($d['significado']) > 400) $e['significado'] = 'Entre 10 y 400 caracteres.';
        $foto = $_FILES['foto'] ?? null;
        $hayFoto = $foto && $foto['error'] !== UPLOAD_ERR_NO_FILE;
        if ($hayFoto && !ImagenService::esValida($foto)) $e['foto'] = ImagenService::mensajeError($foto);
        if ($e) {
            $this->editarPiedra($e, $d);
            return;
        }
        $id = (int)$d['id_piedra'];
        Contenido::cambiarSignificadoPiedra($id, $d['significado']);
        if ($hayFoto) {
            try {
                Contenido::cambiarFotoPiedra($id, ImagenService::guardarCuadrada($foto['tmp_name'], $id, 'piedras'));
                self::borrarArchivo($d['foto']);   // la foto anterior, si la reemplazó
            } catch (Throwable $ex) {
                error_log('No se pudo procesar la foto de la piedra ' . $id . ': ' . $ex->getMessage());
                aviso('El significado se guardó, pero la foto no se pudo procesar. Intenta con otra foto.', 'error');
                redirigir('admin/contenidos/piedra?id=' . $id);
            }
        } elseif ($quitarFoto && $d['foto']) {
            Contenido::cambiarFotoPiedra($id, null);
            self::borrarArchivo($d['foto']);
        }
        aviso('Piedra guardada.');
        redirigir('admin/contenidos');
    }

    /** Elimina una foto subida, solo si está dentro de public/uploads/encargos o public/uploads/piedras. */
    private static function borrarArchivo(?string $ruta): void {
        if (!$ruta || str_contains($ruta, '..')
            || !(str_starts_with($ruta, 'uploads/encargos/') || str_starts_with($ruta, 'uploads/piedras/'))) return;
        $archivo = PUBLIC_DIR . '/' . $ruta;
        if (is_file($archivo)) unlink($archivo);
    }

    private static function esFecha(string $f): bool {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d !== false && $d->format('Y-m-d') === $f;
    }
}
