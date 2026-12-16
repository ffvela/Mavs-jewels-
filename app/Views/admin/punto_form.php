<?php
$err = fn(string $k) => isset($errores[$k]) ? '<span class="error">' . e($errores[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errores[$k]) ? ' con-error' : '';
?>
<form class="form-pieza tarjeta" method="post" action="<?= url('admin/contenidos/punto/guardar') ?>" novalidate>
  <div class="vista-cab"><h2><?= $p['id_punto'] ? 'Editar punto de venta' : 'Nuevo punto de venta' ?></h2><a class="accion" href="<?= url('admin/contenidos') ?>">Volver</a></div>
  <?= csrf_campo() ?>
  <input type="hidden" name="id_punto" value="<?= (int)$p['id_punto'] ?>">
  <div class="campos-2">
    <div class="campo<?= $cls('lugar') ?>"><label for="lugar">Lugar</label><input id="lugar" name="lugar" maxlength="120" value="<?= e($p['lugar']) ?>" placeholder="Estación Baquedano" required><?= $err('lugar') ?></div>
    <div class="campo<?= $cls('direccion') ?>"><label for="direccion">Dirección o referencia</label><input id="direccion" name="direccion" maxlength="200" value="<?= e($p['direccion']) ?>" placeholder="Metro de Santiago, Líneas 1 y 5"><?= $err('direccion') ?></div>
    <div class="campo<?= $cls('fecha_inicio') ?>"><label for="fecha_inicio">Desde</label><input id="fecha_inicio" name="fecha_inicio" type="date" value="<?= e($p['fecha_inicio']) ?>" required><?= $err('fecha_inicio') ?></div>
    <div class="campo<?= $cls('fecha_fin') ?>"><label for="fecha_fin">Hasta</label><input id="fecha_fin" name="fecha_fin" type="date" value="<?= e($p['fecha_fin']) ?>" required><?= $err('fecha_fin') ?></div>
    <div class="campo<?= $cls('horario') ?>"><label for="horario">Horario</label><input id="horario" name="horario" maxlength="60" value="<?= e($p['horario']) ?>" placeholder="Lunes a viernes, 10:00 a 19:00"><?= $err('horario') ?></div>
  </div>
  <label class="casilla-linea"><input type="checkbox" name="visible" value="1"<?= $p['visible'] ? ' checked' : '' ?>> Mostrar en el sitio</label>
  <div class="acciones"><button class="btn btn-noche" type="submit">Guardar</button><a class="btn btn-linea" href="<?= url('admin/contenidos') ?>">Cancelar</a></div>
</form>
