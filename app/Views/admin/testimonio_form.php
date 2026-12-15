<?php
$err = fn(string $k) => isset($errores[$k]) ? '<span class="error">' . e($errores[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errores[$k]) ? ' con-error' : '';
$nombre = $t['tipo_identificacion'] === 'anonimo' ? '' : $t['nombre_mostrado'];
?>
<form class="form-pieza tarjeta" method="post" action="<?= url('admin/contenidos/testimonio/guardar') ?>" novalidate>
  <div class="vista-cab"><h2><?= $t['id_testimonio'] ? 'Editar testimonio' : 'Nuevo testimonio' ?></h2><a class="accion" href="<?= url('admin/contenidos') ?>">Volver</a></div>
  <?= csrf_campo() ?>
  <input type="hidden" name="id_testimonio" value="<?= (int)$t['id_testimonio'] ?>">
  <div class="campo<?= $cls('texto') ?>"><label for="texto">Lo que dijo la clienta</label><textarea id="texto" name="texto" rows="3" maxlength="500" required><?= e($t['texto']) ?></textarea><?= $err('texto') ?></div>
  <div class="campos-2">
    <div class="campo<?= $cls('tipo_identificacion') ?>"><label for="tipo_identificacion">Cómo aparece</label><select id="tipo_identificacion" name="tipo_identificacion">
      <?php foreach ($tipos as $k => $texto): ?><option value="<?= $k ?>"<?= $t['tipo_identificacion'] === $k ? ' selected' : '' ?>><?= $texto ?></option><?php endforeach; ?>
    </select><small>Usa su nombre o iniciales solo si ella lo autorizó.</small><?= $err('tipo_identificacion') ?></div>
    <div class="campo<?= $cls('nombre_mostrado') ?>"><label for="nombre_mostrado">Nombre o iniciales</label><input id="nombre_mostrado" name="nombre_mostrado" maxlength="80" value="<?= e($nombre) ?>" placeholder="Si es anónima, déjalo vacío"><?= $err('nombre_mostrado') ?></div>
    <div class="campo<?= $cls('video') ?>"><label for="video">Video</label><select id="video" name="video">
      <option value="">Sin video</option>
      <?php foreach ($videos as $v): ?><option value="<?= e($v) ?>"<?= $t['video'] === $v ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select><small>Los videos nuevos se suben a la carpeta public/video desde el hosting.</small><?= $err('video') ?></div>
  </div>
  <label class="casilla-linea"><input type="checkbox" name="visible" value="1"<?= $t['visible'] ? ' checked' : '' ?>> Mostrar en el sitio</label>
  <div class="acciones"><button class="btn btn-noche" type="submit">Guardar</button><a class="btn btn-linea" href="<?= url('admin/contenidos') ?>">Cancelar</a></div>
</form>
