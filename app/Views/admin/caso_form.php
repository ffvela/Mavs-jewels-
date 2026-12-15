<?php
$err = fn(string $k) => isset($errores[$k]) ? '<span class="error">' . e($errores[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errores[$k]) ? ' con-error' : '';
?>
<form class="form-pieza tarjeta" method="post" action="<?= url('admin/contenidos/encargo/guardar') ?>" enctype="multipart/form-data" novalidate>
  <div class="vista-cab"><h2><?= $c['id_caso'] ? 'Editar ejemplo de encargo' : 'Nuevo ejemplo de encargo' ?></h2><a class="accion" href="<?= url('admin/contenidos') ?>">Volver</a></div>
  <?= csrf_campo() ?>
  <input type="hidden" name="id_caso" value="<?= (int)$c['id_caso'] ?>">
  <?php if ($c['foto']): ?><div class="fotos-actuales"><img src="/<?= e($c['foto']) ?>" alt="" width="80" height="100"></div><?php endif; ?>
  <div class="campo fotos-campo<?= $cls('foto') ?>">
    <label for="foto"><?= $c['foto'] ? 'Cambiar la foto' : 'Foto de la pieza' ?></label>
    <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" capture="environment">
    <small>Desde la cámara o la galería. JPG, PNG o WebP de hasta 8 MB.</small><?= $err('foto') ?>
  </div>
  <div class="campos-2">
    <div class="campo<?= $cls('titulo') ?>"><label for="titulo">Nombre de la pieza</label><input id="titulo" name="titulo" maxlength="80" required value="<?= e($c['titulo']) ?>" placeholder="Pulsera de amatista"><?= $err('titulo') ?></div>
    <div class="campo<?= $cls('para') ?>"><label for="para">Para qué era (opcional)</label><input id="para" name="para" maxlength="60" value="<?= e($c['para'] ?? '') ?>" placeholder="Para recuperar la calma"><?= $err('para') ?></div>
  </div>
  <div class="campo<?= $cls('texto') ?>"><label for="texto">La historia del encargo</label><textarea id="texto" name="texto" rows="4" maxlength="400" required placeholder="Qué buscaba la clienta y cómo se hizo la pieza. No pongas su nombre si no lo autorizó."><?= e($c['texto']) ?></textarea><?= $err('texto') ?></div>
  <div class="campo<?= $cls('detalles') ?>"><label for="detalles">Detalles (opcional)</label><input id="detalles" name="detalles" maxlength="120" value="<?= e($c['detalles'] ?? '') ?>" placeholder="Plata 950, 7 piedras, 2 a 3 días"><small>Sepáralos con comas; cada uno aparece como una etiqueta.</small><?= $err('detalles') ?></div>
  <label class="casilla-linea"><input type="checkbox" name="visible" value="1"<?= $c['visible'] ? ' checked' : '' ?>> Mostrar en el sitio</label>
  <div class="acciones"><button class="btn btn-noche" type="submit">Guardar</button><a class="btn btn-linea" href="<?= url('admin/contenidos') ?>">Cancelar</a></div>
</form>
