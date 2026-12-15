<?php
$err = fn(string $k) => isset($errores[$k]) ? '<span class="error">' . e($errores[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errores[$k]) ? ' con-error' : '';
?>
<form class="form-pieza tarjeta" method="post" action="<?= url('admin/contenidos/piedra/guardar') ?>" enctype="multipart/form-data" novalidate>
  <div class="vista-cab"><h2>Editar piedra</h2><a class="accion" href="<?= url('admin/contenidos') ?>">Volver</a></div>
  <?= csrf_campo() ?>
  <input type="hidden" name="id_piedra" value="<?= (int)$p['id_piedra'] ?>">
  <div class="fotos-actuales"><?= gema($p['nombre'], 'grande') ?></div>
  <div class="campo fotos-campo<?= $cls('foto') ?>">
    <label for="foto"><?= $p['foto'] ? 'Cambiar la foto' : 'Foto de la piedra (opcional)' ?></label>
    <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" capture="environment">
    <small>Se recorta al centro en un cuadrado y se muestra en un círculo, así que conviene una foto de cerca de la piedra. JPG, PNG o WebP de hasta 8 MB.</small><?= $err('foto') ?>
  </div>
  <?php if ($p['foto']): ?><label class="casilla-linea"><input type="checkbox" name="quitar_foto" value="1"> Quitar la foto propia y volver a la del sitio</label><?php endif; ?>
  <div class="campo"><label for="nombre">Nombre</label><input id="nombre" value="<?= e($p['nombre']) ?>" disabled>
    <small>El nombre no se puede cambiar, porque la guía y las combinaciones de la página Piedras lo usan.</small></div>
  <div class="campo<?= $cls('significado') ?>"><label for="significado">Significado</label><textarea id="significado" name="significado" rows="4" maxlength="400" required placeholder="Entrega paz y calma, y aleja el estrés."><?= e((string)$p['significado']) ?></textarea><?= $err('significado') ?></div>
  <div class="acciones"><button class="btn btn-noche" type="submit">Guardar</button><a class="btn btn-linea" href="<?= url('admin/contenidos') ?>">Cancelar</a></div>
</form>
