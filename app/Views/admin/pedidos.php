<?php
$nombres = ['pendiente' => 'Pendiente de pago', 'pagado' => 'Pagado', 'rechazado' => 'Rechazado', 'expirado' => 'Expirado',
            'en_preparacion' => 'En preparación', 'enviado' => 'Enviado', 'reembolsado' => 'Reembolsado'];
?>
<div class="vista-cab"><h1>Pedidos</h1></div>
<div class="barra-panel"><div class="chips" role="group" aria-label="Filtrar pedidos por estado">
  <a class="chip" href="<?= url('admin/pedidos') ?>" aria-pressed="<?= $estado === '' ? 'true' : 'false' ?>">Todos</a>
  <?php $pestanas = ['pagado' => 'Pagado', 'en_preparacion' => 'En preparación', 'enviado' => 'Enviado', 'reembolsado' => 'Reembolsado', 'no_concretado' => 'No concretados']; ?>
  <?php foreach ($pestanas as $k => $t): ?><a class="chip" href="<?= url('admin/pedidos') ?>?estado=<?= $k ?>" aria-pressed="<?= $estado === $k ? 'true' : 'false' ?>"><?= $t ?></a><?php endforeach; ?>
</div></div>
<div class="pedidos-grid">
  <ul class="lista-panel lista-pedidos">
    <?php foreach ($pedidos as $pd): ?>
      <li><a class="fila-pedido" href="<?= url('admin/pedidos') ?>?<?= http_build_query(['estado' => $estado, 'id' => $pd['id_pedido']]) ?>#detalle"<?= $detalle && (int)$detalle['id_pedido'] === (int)$pd['id_pedido'] ? ' aria-current="true"' : '' ?>>
        <span class="codigo"><?= e($pd['codigo']) ?></span><strong><?= e($pd['nombre_cliente']) ?></strong><span class="sub"><?= date('d-m-Y H:i', strtotime($pd['fecha_creacion'])) ?></span>
        <span class="estado e-<?= e($pd['estado']) ?>"><?= $nombres[$pd['estado']] ?></span><span class="precio"><?= precio($pd['total']) ?></span></a></li>
    <?php endforeach; ?>
    <?php if (!$pedidos): ?><li class="vacio"><?= $estado === 'no_concretado' ? 'No hay intentos de compra sin pagar.' : 'No hay pedidos en este estado.' ?></li><?php endif; ?>
    <?php if ($estado === 'no_concretado' && $pedidos): ?><li class="vacio">Intentos de compra que no se pagaron (pago rechazado o reserva vencida). Las piezas ya volvieron al catálogo; no hay nada que hacer con ellos.</li><?php endif; ?>
    <?php if ($paginas > 1): ?>
      <li class="paginas-pedidos">
        <?php if ($pagina > 1): ?><a class="chip" href="<?= url('admin/pedidos') ?>?<?= http_build_query(['estado' => $estado, 'pagina' => $pagina - 1]) ?>">Más recientes</a><?php else: ?><span></span><?php endif; ?>
        <span>Página <?= $pagina ?> de <?= $paginas ?></span>
        <?php if ($pagina < $paginas): ?><a class="chip" href="<?= url('admin/pedidos') ?>?<?= http_build_query(['estado' => $estado, 'pagina' => $pagina + 1]) ?>">Más antiguos</a><?php else: ?><span></span><?php endif; ?>
      </li>
    <?php endif; ?>
  </ul>
  <?php if ($detalle): ?>
    <article class="detalle-pedido tarjeta" id="detalle">
      <span class="codigo"><?= e($detalle['codigo']) ?></span><h2><?= e($detalle['nombre_cliente']) ?></h2>
      <span class="estado e-<?= e($detalle['estado']) ?>"><?= $nombres[$detalle['estado']] ?></span>
      <dl>
        <dt>Fecha</dt><dd><?= date('d-m-Y H:i', strtotime($detalle['fecha_creacion'])) ?></dd>
        <dt>RUT</dt><dd><?= e($detalle['rut']) ?></dd>
        <dt>Contacto</dt><dd><?= e($detalle['correo']) ?> · <?= e($detalle['telefono']) ?></dd>
        <dt>Despacho</dt><dd>Starken por pagar · <?= e($detalle['direccion']) ?>, <?= e($detalle['comuna']) ?>, <?= e($detalle['region']) ?></dd>
        <dt>¿Nos conocía de ferias?</dt><dd><?= $detalle['conoce_ferias'] === null ? '—' : ($detalle['conoce_ferias'] ? 'Sí' : 'No') ?></dd>
        <dt>Total</dt><dd><?= precio($detalle['total']) ?></dd>
        <?php if (!empty($detalle['orden_flete'])): ?><dt>Orden de flete</dt><dd>Starken N° <?= e($detalle['orden_flete']) ?></dd><?php endif; ?>
      </dl>
      <h3>Piezas</h3>
      <ul class="piezas-pedido"><?php foreach ($items as $it): ?><li><?= e($it['codigo']) ?> · <?= e($it['nombre']) ?> · <?= precio($it['precio_unitario']) ?></li><?php endforeach; ?></ul>
      <?php $idp = (int)$detalle['id_pedido']; ?>
      <?php if ($detalle['estado'] === 'pagado'): ?>
          <form method="post" action="<?= url('admin/pedidos/estado') ?>" class="accion-pedido"><?= csrf_campo() ?>
            <input type="hidden" name="id" value="<?= $idp ?>"><input type="hidden" name="estado" value="en_preparacion">
            <button class="btn btn-noche" type="submit">Marcar en preparación</button></form>
          <small class="paso-siguiente">Cuando empieces a preparar el pedido, márcalo aquí. Después podrás marcarlo como enviado.</small>
      <?php elseif ($detalle['estado'] === 'en_preparacion'): ?>
        <form method="post" action="<?= url('admin/pedidos/estado') ?>" class="campo accion-pedido"><?= csrf_campo() ?>
          <input type="hidden" name="id" value="<?= $idp ?>"><input type="hidden" name="estado" value="enviado">
          <label for="orden-flete">N° de orden de flete Starken <small>(opcional)</small></label>
          <input id="orden-flete" name="orden_flete" value="<?= e($ordenPrevia) ?>" inputmode="numeric" autocomplete="off" maxlength="20" placeholder="Ej.: 991810447">
          <small>Con número, el cliente recibe un correo para seguir su paquete. Si lo coordinan por WhatsApp, por ejemplo un retiro, déjalo vacío: no se envía correo. Antes de guardar verás lo que se enviará.</small>
          <button class="btn btn-noche" type="submit">Marcar como enviado</button></form>
      <?php elseif ($detalle['estado'] === 'enviado'): ?>
        <form method="post" action="<?= url('admin/pedidos/flete') ?>" class="campo accion-pedido"><?= csrf_campo() ?>
          <input type="hidden" name="id" value="<?= $idp ?>">
          <label for="orden-flete"><?= empty($detalle['orden_flete']) ? 'Agregar orden de flete Starken' : 'Orden de flete Starken' ?></label>
          <input id="orden-flete" name="orden_flete" value="<?= e($ordenPrevia) ?>" inputmode="numeric" autocomplete="off" maxlength="20" placeholder="Ej.: 991810447">
          <small>Al guardar, el cliente recibe (otra vez) el correo con el número. Antes de guardar verás lo que se enviará.</small>
          <button class="btn btn-noche" type="submit"><?= empty($detalle['orden_flete']) ? 'Agregar y avisar al cliente' : 'Corregir o reenviar aviso' ?></button></form>
      <?php endif; ?>
      <?php if (in_array($detalle['estado'], ['pagado', 'en_preparacion', 'enviado'], true)): ?>
        <details class="form-reembolso"><summary>Registrar reembolso</summary>
          <form method="post" action="<?= url('admin/pedidos/reembolso') ?>"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$detalle['id_pedido'] ?>">
            <label class="casilla-linea"><input type="checkbox" name="reponer" value="1"> Volver a publicar las piezas</label>
            <button class="btn btn-noche" type="submit">Confirmar reembolso</button>
            <small>Retracto (10 días) o garantía legal (6 meses). La devolución del dinero se hace en Mercado Pago.</small></form>
        </details>
      <?php endif; ?>
      <h3>Historial</h3>
      <ul class="piezas-pedido"><?php foreach ($historial as $h): ?><li><?= date('d-m H:i', strtotime($h['fecha'])) ?> · <?= e($nombres[$h['estado_nuevo']] ?? $h['estado_nuevo']) ?></li><?php endforeach; ?></ul>
    </article>
  <?php endif; ?>
</div>
<?php if ($detalle && $confirmar): ?>
  <?php
    $idp = (int)$detalle['id_pedido'];
    $textos = [
        'preparacion' => ['Marcar en preparación', 'El pedido quedará "En preparación".', 'Sí, marcar y enviar el correo'],
        'enviado'     => ['Marcar como enviado', 'El pedido quedará "Enviado".', $confirmar['correo'] ? 'Sí, marcar enviado y enviar el correo' : 'Sí, marcar como enviado'],
        'flete'       => ['Guardar orden de flete', 'Se guardará la orden de flete del pedido.', 'Sí, guardar y enviar el correo'],
    ][$confirmar['accion']];
    $cancelar = url('admin/pedidos') . '?' . http_build_query(['id' => $idp]) . '#detalle';
    $corregir = url('admin/pedidos') . '?' . http_build_query(['id' => $idp, 'orden' => $confirmar['orden']]) . '#detalle';
  ?>
  <div class="modal-fondo">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="t-modal" data-cancelar="<?= e($cancelar) ?>">
      <div class="modal-cab">
        <h2 id="t-modal"><?= $textos[0] ?> · <?= e($detalle['codigo']) ?></h2>
        <a class="modal-cerrar" href="<?= e($cancelar) ?>" aria-label="Cerrar sin cambiar nada">×</a>
      </div>
      <p><?= $textos[1] ?></p>
      <?php if ($confirmar['correo']): ?>
        <p>Se enviará este correo a <strong><?= e($detalle['correo']) ?></strong>:</p>
        <div class="vista-correo">
          <p class="asunto"><span>Asunto:</span> <?= e($confirmar['correo'][0]) ?></p>
          <div class="cuerpo"><?= nl2br(e($confirmar['correo'][1])) ?></div>
        </div>
        <?php if ($confirmar['orden'] !== ''): ?><p class="revisa">Revisa que la orden de flete <strong><?= e($confirmar['orden']) ?></strong> coincida con tu comprobante de Starken.</p><?php endif; ?>
      <?php else: ?>
        <p class="revisa">No se enviará correo al cliente porque no ingresaste orden de flete.</p>
      <?php endif; ?>
      <form method="post" action="<?= url($confirmar['accion'] === 'flete' ? 'admin/pedidos/flete' : 'admin/pedidos/estado') ?>" class="modal-acciones"><?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= $idp ?>">
        <input type="hidden" name="estado" value="<?= $confirmar['accion'] === 'preparacion' ? 'en_preparacion' : 'enviado' ?>">
        <input type="hidden" name="orden_flete" value="<?= e($confirmar['orden']) ?>"><input type="hidden" name="confirmado" value="1">
        <button class="btn btn-noche" type="submit" autofocus><?= $textos[2] ?></button>
        <?php if ($confirmar['orden'] !== ''): ?><a class="btn btn-linea" href="<?= e($corregir) ?>">Corregir el número</a><?php endif; ?>
        <a class="btn btn-linea" href="<?= e($cancelar) ?>">Cancelar</a>
      </form>
    </div>
  </div>
<?php endif; ?>
