<?php
declare(strict_types=1);

/** Panel: seguimiento de pedidos y reembolsos (CU-11, RF-20). */
final class AdminPedidoController
{
    public function index(): void {
        $estado = (string)($_GET['estado'] ?? '');
        $pagina = max(1, (int)($_GET['pagina'] ?? 1));
        $pedidos = Pedido::listarPanel($estado, $pagina);
        $paginas = max(1, (int)ceil(Pedido::contarPanel($estado) / Pedido::POR_PAGINA));
        $id = (int)($_GET['id'] ?? ($pedidos[0]['id_pedido'] ?? 0));
        $detalle = $id ? Pedido::buscar($id) : null;

        // Ventana de confirmación: muestra el correo exacto que recibirá el cliente antes de cambiar nada
        $confirmar = null;
        $accion = (string)($_GET['accion'] ?? '');
        $orden = self::limpiarOrden((string)($_GET['orden'] ?? ''));
        if ($detalle && !empty($_GET['confirmar']) && $orden !== false && (
                ($accion === 'preparacion' && $detalle['estado'] === 'pagado') ||
                ($accion === 'enviado' && $detalle['estado'] === 'en_preparacion') ||
                ($accion === 'flete' && $detalle['estado'] === 'enviado' && $orden !== ''))) {
            $correo = null;
            if ($accion === 'preparacion') $correo = MailService::correoPreparacion($detalle);
            elseif ($orden !== '') $correo = MailService::correoEnvio(['orden_flete' => $orden] + $detalle);
            $confirmar = ['accion' => $accion, 'orden' => $orden, 'correo' => $correo];
        }
        $ordenPrevia = (empty($_GET['confirmar']) ? self::limpiarOrden((string)($_GET['orden'] ?? '')) : '') ?: ($detalle['orden_flete'] ?? '');

        vista('admin/pedidos', [
            'titulo' => 'Pedidos · Panel', 'seccion' => 'pedidos',
            'pedidos' => $pedidos, 'estado' => $estado, 'detalle' => $detalle,
            'items' => $detalle ? Pedido::items($id) : [], 'historial' => $detalle ? Pedido::historial($id) : [],
            'porPreparar' => Pedido::contarPorPreparar(), 'clics' => Contenido::clicsDelMes(),
            'conteo' => Producto::contarPorEstado(),
            'confirmar' => $confirmar, 'ordenPrevia' => (string)$ordenPrevia,
            'pagina' => $pagina, 'paginas' => $paginas,
        ], 'panel');
    }

    public function cambiarEstado(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/pedidos');
        csrf_validar();
        $id = (int)($_POST['id'] ?? 0);
        $nuevo = (string)($_POST['estado'] ?? '');
        if (!in_array($nuevo, ['en_preparacion', 'enviado'], true)) {
            aviso('Ese cambio de estado no está permitido.', 'error');
            redirigir('admin/pedidos?id=' . $id);
        }
        $orden = $nuevo === 'enviado' ? self::limpiarOrden((string)($_POST['orden_flete'] ?? '')) : '';
        if ($orden === false) self::ordenInvalida($id);
        $actual = Pedido::buscar($id)['estado'] ?? '';
        if ($actual !== $nuevo && $actual !== ['en_preparacion' => 'pagado', 'enviado' => 'en_preparacion'][$nuevo]) {
            aviso($nuevo === 'enviado' ? 'Primero marca el pedido "En preparación".' : 'Ese cambio de estado no está permitido.', 'error');
            redirigir('admin/pedidos?id=' . $id);
        }

        if (empty($_POST['confirmado'])) {
            // Primero, la ventana de confirmación con el correo que se enviará
            redirigir('admin/pedidos?' . http_build_query(['id' => $id, 'accion' => $nuevo === 'enviado' ? 'enviado' : 'preparacion',
                                                           'orden' => $orden, 'confirmar' => 1]));
        }
        if ((Pedido::buscar($id)['estado'] ?? '') === $nuevo) {   // doble clic o dos pestañas: ya quedó así
            aviso('Este pedido ya estaba en ese estado.');
            redirigir('admin/pedidos?id=' . $id);
        }
        if (!Pedido::cambiarEstado($id, $nuevo, Auth::idAdmin(), $orden ?: null)) {
            aviso('Ese cambio de estado no está permitido.', 'error');
            redirigir('admin/pedidos?id=' . $id);
        }
        if ($nuevo === 'en_preparacion') {
            $enviado = (new MailService())->avisarPreparacion(Pedido::buscar($id));
            aviso('Pedido en preparación.' . ($enviado ? ' Le enviamos al cliente el aviso por correo.'
                                                        : ' No se pudo enviar el correo: avísale al cliente por WhatsApp.'),
                  $enviado ? 'ok' : 'error');
            redirigir('admin/pedidos?id=' . $id);
        }
        if ($orden === '') {
            aviso('Pedido marcado como enviado. No se envió aviso al cliente porque no ingresaste orden de flete.');
            redirigir('admin/pedidos?id=' . $id);
        }
        self::avisarEnvio($id, 'Pedido marcado como enviado.');
    }

    /** Agregar o corregir la orden de flete de un pedido ya enviado y volver a avisar al cliente. */
    public function ordenFlete(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/pedidos');
        csrf_validar();
        $id = (int)($_POST['id'] ?? 0);
        $orden = self::limpiarOrden((string)($_POST['orden_flete'] ?? ''));
        if ($orden === false || $orden === '') self::ordenInvalida($id);
        if ((Pedido::buscar($id)['estado'] ?? '') !== 'enviado') {
            aviso('La orden de flete solo se puede cambiar en pedidos enviados.', 'error');
            redirigir('admin/pedidos?id=' . $id);
        }
        if (empty($_POST['confirmado'])) {
            redirigir('admin/pedidos?' . http_build_query(['id' => $id, 'accion' => 'flete', 'orden' => $orden, 'confirmar' => 1]));
        }
        Pedido::guardarOrdenFlete($id, $orden);
        self::avisarEnvio($id, 'Orden de flete guardada.');
    }

    public function reembolso(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('admin/pedidos');
        csrf_validar();
        $id = (int)($_POST['id'] ?? 0);
        $ok = Pedido::registrarReembolso($id, Auth::idAdmin(), !empty($_POST['reponer']));
        aviso($ok ? 'Reembolso registrado. Recuerda hacer la devolución en Mercado Pago.' : 'Este pedido no admite reembolso.', $ok ? 'ok' : 'error');
        redirigir('admin/pedidos?id=' . $id);
    }

    /** '' si viene vacía, el número limpio si es válido, false si no lo es (se aceptan espacios al pegar). */
    private static function limpiarOrden(string $texto): string|false {
        $orden = preg_replace('/\s+/', '', $texto);
        if ($orden === '') return '';
        return preg_match('/^\d{6,15}$/', $orden) ? $orden : false;
    }

    private static function ordenInvalida(int $id): never {
        aviso('La orden de flete debe tener solo números (entre 6 y 15 dígitos).', 'error');
        redirigir('admin/pedidos?id=' . $id);
    }

    private static function avisarEnvio(int $id, string $inicio): never {
        $enviado = (new MailService())->avisarEnvio(Pedido::buscar($id));   // "te avisaremos cuando salga"
        aviso($enviado ? $inicio . ' Le enviamos al cliente el aviso con la orden de flete.'
                       : $inicio . ' No se pudo enviar el correo: avísale al cliente por WhatsApp o usa «Reenviar aviso».',
              $enviado ? 'ok' : 'error');
        redirigir('admin/pedidos?id=' . $id);
    }
}
