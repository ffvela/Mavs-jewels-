<?php
declare(strict_types=1);

/** Panel: gestión de productos y stock (CU-09, CU-10, RF-16 a RF-18). */
final class AdminProductoController
{
    public function index(): void {
        $estado = (string)($_GET['estado'] ?? '');
        $buscar = trim((string)($_GET['q'] ?? ''));
        vista('admin/productos', [
            'titulo' => 'Productos · Panel', 'seccion' => 'productos',
            'productos' => Producto::listarPanel($estado, $buscar),
            'conteo' => Producto::contarPorEstado(), 'estado' => $estado, 'buscar' => $buscar,
            'porPreparar' => Pedido::contarPorPreparar(), 'clics' => Contenido::clicsDelMes(),
        ], 'panel');
    }

    public function editar(array $errores = [], ?array $datos = null): void {
        $id = (int)($_GET['id'] ?? 0);
        $p = $datos ?? ($id ? Producto::buscar($id) : null) ?? [
            'id_producto' => 0, 'nombre' => '', 'descripcion' => '', 'materiales' => '', 'precio' => '',
            'stock' => 1, 'es_unica' => 1, 'estado' => 'borrador', 'id_tecnica' => 0, 'id_tipo' => 0, 'piedras' => [],
        ];
        $actual = !empty($p['id_producto']) ? Producto::buscar((int)$p['id_producto']) : null;
        vista('admin/producto_form', [
            'titulo' => ($p['id_producto'] ? 'Editar' : 'Nueva') . ' pieza · Panel', 'seccion' => 'productos',
            'p' => $p, 'errores' => $errores, 'estadoActual' => $actual['estado'] ?? '',
            'reservadoHasta' => $actual['reservado_hasta'] ?? null, 'tecnicas' => Producto::tecnicas(), 'tipos' => Producto::tipos(),
            'piedras' => Contenido::piedras(),
            'fotos' => !empty($p['id_producto']) ? Producto::fotos((int)$p['id_producto']) : [],
        ], 'panel');
    }

    public function guardar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/productos');
        csrf_validar();
        $d = [
            'id_producto' => (int)($_POST['id_producto'] ?? 0),
            'nombre'      => trim(strip_tags((string)($_POST['nombre'] ?? ''))),
            'descripcion' => trim((string)($_POST['descripcion'] ?? '')),
            'materiales'  => trim((string)($_POST['materiales'] ?? '')),
            'precio'      => (int)($_POST['precio'] ?? 0),
            'stock'       => (int)($_POST['stock'] ?? 0),
            'es_unica'    => empty($_POST['es_unica']) ? 0 : 1,
            'estado'      => (string)($_POST['estado'] ?? 'borrador'),
            'id_tecnica'  => (int)($_POST['id_tecnica'] ?? 0),
            'id_tipo'     => (int)($_POST['id_tipo'] ?? 0),
            'piedras'     => array_map('intval', (array)($_POST['piedras'] ?? [])),
        ];
        $actual = $d['id_producto'] ? Producto::buscar($d['id_producto']) : null;
        if ($d['id_producto'] && !$actual) redirigir('admin/productos');
        // Vendida o reservada: el formulario no debe "revivirla" ni soltar la reserva de un pago en curso
        $estados = ['borrador', 'publicado', 'oculto'];
        if (($actual['estado'] ?? '') === 'vendido') $estados[] = 'vendido';
        if (($actual['estado'] ?? '') === 'reservado') {
            $d['estado'] = 'reservado';
            $d['stock'] = (int)$actual['stock'];
            $estados[] = 'reservado';
        }
        $e = [];   // Tabla 4.4
        if (mb_strlen($d['nombre']) < 3 || mb_strlen($d['nombre']) > 120) $e['nombre'] = 'Entre 3 y 120 caracteres.';
        if ($d['precio'] < 1000 || $d['precio'] > 1000000) $e['precio'] = 'Entre $1.000 y $1.000.000.';
        if ($d['stock'] < 0 || $d['stock'] > 99 || ($d['es_unica'] && $d['stock'] > 1)) $e['stock'] = 'De 0 a 99; si es pieza única, 0 o 1.';
        if (mb_strlen($d['materiales']) > 255) $e['materiales'] = 'Máximo 255 caracteres.';
        if (mb_strlen($d['descripcion']) > 2000) $e['descripcion'] = 'Máximo 2.000 caracteres.';
        if (!in_array($d['estado'], $estados, true)) $e['estado'] = 'Estado no válido.';
        elseif ($d['estado'] === 'publicado' && $d['stock'] < 1) $e['stock'] = 'Para publicarla necesita stock 1 o más.';
        elseif ($d['estado'] === 'vendido' && $d['stock'] > 0) $e['estado'] = 'Una pieza vendida no tiene stock. Para venderla de nuevo, elige Publicado.';
        if (!in_array($d['id_tecnica'], array_map('intval', array_column(Producto::tecnicas(), 'id_tecnica')), true)) $e['id_tecnica'] = 'Elige una técnica.';
        if (!in_array($d['id_tipo'], array_map('intval', array_column(Producto::tipos(), 'id_tipo')), true)) $e['id_tipo'] = 'Elige un tipo.';
        $foto = $_FILES['foto'] ?? null;
        $hayFoto = $foto && $foto['error'] !== UPLOAD_ERR_NO_FILE;
        if ($hayFoto && !ImagenService::esValida($foto)) {
            $e['foto'] = ImagenService::mensajeError($foto);
        }
        if (!$d['id_producto'] && !$hayFoto) $e['foto'] = 'Sube al menos una foto.';
        if ($e) {
            $_GET['id'] = $d['id_producto'];
            $this->editar($e, $d);
            return;
        }
        $id = Producto::guardar($d, $d['piedras']);
        if ($hayFoto) {
            try {
                Producto::agregarFoto($id, ImagenService::guardar($foto['tmp_name'], $id), $d['nombre']);
            } catch (Throwable $ex) {
                error_log('No se pudo procesar la foto de la pieza ' . $id . ': ' . $ex->getMessage());
                if (!$d['id_producto']) Producto::dejarEnBorrador($id);   // nueva y sin foto: que no se vea rota
                aviso('Los datos se guardaron, pero la foto no se pudo procesar' . (!$d['id_producto'] ? ' y la pieza quedó en borrador' : '') .
                      '. Intenta con otra foto.', 'error');
                redirigir('admin/productos/editar?id=' . $id);
            }
        }
        aviso('Pieza guardada.');
        redirigir('admin/productos');
    }

    /** Publicar, ocultar o marcar vendida (venta en feria). */
    public function cambiarEstado(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/productos');
        csrf_validar();
        $nuevo = (string)($_POST['estado'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        if (!in_array($nuevo, ['publicado', 'oculto', 'vendido'], true)) redirigir('admin/productos');
        if (Producto::cambiarEstado($id, $nuevo)) {
            $p = Producto::buscar($id);
            if ($nuevo !== 'vendido') aviso('Estado actualizado.');
            elseif (($p['estado'] ?? '') === 'vendido') aviso('La pieza quedó como vendida y dejó de mostrarse en el catálogo.');
            else aviso('Se descontó 1 del stock. Quedan ' . (int)$p['stock'] . '.');
        } elseif ((Producto::buscar($id)['estado'] ?? '') === 'reservado') {
            aviso('La pieza está reservada por un pago en curso. Podrás cambiarla cuando termine la reserva (máximo 15 minutos).', 'error');
        } else {
            aviso('Para publicarla necesita stock. Edítala y ponle stock 1 o más.', 'error');
        }
        redirigir('admin/productos');
    }

    /** Quitar una foto de la pieza (no la última). */
    public function borrarFoto(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/productos');
        csrf_validar();
        $id = (int)($_POST['id_producto'] ?? 0);
        $ruta = Producto::borrarFoto($id, (int)($_POST['id_imagen'] ?? 0));
        if ($ruta === null) {
            aviso('La pieza necesita al menos una foto. Sube otra antes de quitar esta.', 'error');
        } else {
            if (str_starts_with($ruta, 'uploads/productos/') && !str_contains($ruta, '..')) {   // las fotos de ejemplo de img/ no se borran
                $archivo = PUBLIC_DIR . '/' . $ruta;
                if (is_file($archivo)) unlink($archivo);
            }
            aviso('Foto quitada.');
        }
        redirigir('admin/productos/editar?id=' . $id);
    }

    /** Elegir la foto que se ve primero en el catálogo. */
    public function fotoPrincipal(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/productos');
        csrf_validar();
        $id = (int)($_POST['id_producto'] ?? 0);
        Producto::fotoPrincipal($id, (int)($_POST['id_imagen'] ?? 0));
        aviso('Foto principal cambiada.');
        redirigir('admin/productos/editar?id=' . $id);
    }
}
