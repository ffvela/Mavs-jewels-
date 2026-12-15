<div class="vista-cab"><h1>Contenidos</h1></div>

<section class="bloque-contenidos" aria-labelledby="titulo-puntos">
  <div class="vista-cab"><h2 id="titulo-puntos">Dónde encontrarnos</h2><a class="btn btn-noche" href="<?= url('admin/contenidos/punto') ?>">Nuevo punto de venta</a></div>
  <p class="ayuda-panel">La portada muestra el punto de venta de esta semana y los próximos (hasta 4). Los que ya terminaron dejan de mostrarse solos.</p>
  <ul class="lista-panel">
    <?php foreach ($puntos as $pv): ?>
      <li class="fila-contenido">
        <div class="info"><span class="codigo"><?= date('d-m-Y', strtotime($pv['fecha_inicio'])) ?> al <?= date('d-m-Y', strtotime($pv['fecha_fin'])) ?></span>
          <h3><?= e($pv['lugar']) ?></h3><span class="sub"><?= e($pv['direccion']) ?><?= $pv['horario'] !== '' ? ' · ' . e($pv['horario']) : '' ?></span></div>
        <?php if ($pv['pasado']): ?><span class="estado e-oculto">Terminado</span>
        <?php elseif (!$pv['visible']): ?><span class="estado e-borrador">Oculto</span>
        <?php else: ?><span class="estado e-publicado">Visible</span><?php endif; ?>
        <div class="acc">
          <a class="accion" href="<?= url('admin/contenidos/punto') ?>?id=<?= (int)$pv['id_punto'] ?>">Editar</a>
          <form method="post" action="<?= url('admin/contenidos/punto/borrar') ?>" onsubmit="return confirm('¿Eliminar este punto de venta?')"><?= csrf_campo() ?>
            <input type="hidden" name="id" value="<?= (int)$pv['id_punto'] ?>"><button type="submit">Eliminar</button></form>
        </div>
      </li>
    <?php endforeach; ?>
    <?php if (!$puntos): ?><li class="vacio">Todavía no hay puntos de venta. La portada dirá “Pronto en ferias”.</li><?php endif; ?>
  </ul>
</section>

<section class="bloque-contenidos" aria-labelledby="titulo-testimonios">
  <div class="vista-cab"><h2 id="titulo-testimonios">Testimonios</h2><a class="btn btn-noche" href="<?= url('admin/contenidos/testimonio') ?>">Nuevo testimonio</a></div>
  <p class="ayuda-panel">La portada muestra los 3 primeros testimonios visibles.</p>
  <ul class="lista-panel">
    <?php foreach ($testimonios as $t): ?>
      <li class="fila-contenido">
        <div class="info"><span class="codigo"><?= e($tipos[$t['tipo_identificacion']] ?? '') ?><?= $t['video'] ? ' · video ' . e($t['video']) : ' · sin video' ?></span>
          <h3>“<?= e($t['texto']) ?>”</h3><span class="sub"><?= e(Contenido::firmaTestimonio($t)) ?></span></div>
        <span class="estado <?= $t['visible'] ? 'e-publicado' : 'e-borrador' ?>"><?= $t['visible'] ? 'Visible' : 'Oculto' ?></span>
        <div class="acc">
          <a class="accion" href="<?= url('admin/contenidos/testimonio') ?>?id=<?= (int)$t['id_testimonio'] ?>">Editar</a>
          <form method="post" action="<?= url('admin/contenidos/testimonio/borrar') ?>" onsubmit="return confirm('¿Eliminar este testimonio?')"><?= csrf_campo() ?>
            <input type="hidden" name="id" value="<?= (int)$t['id_testimonio'] ?>"><button type="submit">Eliminar</button></form>
        </div>
      </li>
    <?php endforeach; ?>
    <?php if (!$testimonios): ?><li class="vacio">Todavía no hay testimonios.</li><?php endif; ?>
  </ul>
</section>

<section class="bloque-contenidos" aria-labelledby="titulo-casos">
  <div class="vista-cab"><h2 id="titulo-casos">Ejemplos de encargos</h2><a class="btn btn-noche" href="<?= url('admin/contenidos/encargo') ?>">Nuevo ejemplo</a></div>
  <p class="ayuda-panel">Piezas que hiciste por encargo, con su historia. La página Personalizadas muestra los 3 más recientes que estén visibles; si no hay ninguno, la sección no aparece.</p>
  <ul class="lista-panel">
    <?php foreach ($casos as $c): ?>
      <li class="fila-contenido con-foto">
        <img class="mini-foto" src="/<?= e($c['foto']) ?>" alt="" width="56" height="70">
        <div class="info"><span class="codigo"><?= e($c['para'] ?? '') ?></span>
          <h3><?= e($c['titulo']) ?></h3><span class="sub"><?= e(mb_strimwidth($c['texto'], 0, 110, '…')) ?></span></div>
        <span class="estado <?= $c['visible'] ? 'e-publicado' : 'e-borrador' ?>"><?= $c['visible'] ? 'Visible' : 'Oculto' ?></span>
        <div class="acc">
          <a class="accion" href="<?= url('admin/contenidos/encargo') ?>?id=<?= (int)$c['id_caso'] ?>">Editar</a>
          <form method="post" action="<?= url('admin/contenidos/encargo/borrar') ?>" onsubmit="return confirm('¿Eliminar este ejemplo de encargo?')"><?= csrf_campo() ?>
            <input type="hidden" name="id" value="<?= (int)$c['id_caso'] ?>"><button type="submit">Eliminar</button></form>
        </div>
      </li>
    <?php endforeach; ?>
    <?php if (!$casos): ?><li class="vacio">Todavía no hay ejemplos. La sección “Ejemplos de encargos” está oculta en el sitio.</li><?php endif; ?>
  </ul>
</section>

<section class="bloque-contenidos" aria-labelledby="titulo-piedras">
  <div class="vista-cab"><h2 id="titulo-piedras">Piedras</h2></div>
  <p class="ayuda-panel">Aparecen en “Significado de los minerales” de la página Piedras y se pueden elegir al crear una pieza. Puedes cambiar su foto y su significado. No se agregan, renombran ni eliminan desde aquí, porque la guía “Dime qué te está pasando” y las combinaciones usan estas piedras. Si una piedra no tiene foto propia, se usa la foto incluida en el sitio.</p>
  <ul class="lista-panel">
    <?php foreach ($piedras as $pi): ?>
      <li class="fila-contenido con-foto">
        <?= gema($pi['nombre'], 'mini') ?>
        <div class="info"><span class="codigo"><?= $pi['en_piezas'] ? (int)$pi['en_piezas'] . ' pieza' . ($pi['en_piezas'] == 1 ? '' : 's') : 'Sin piezas' ?></span>
          <h3><?= e($pi['nombre']) ?></h3><span class="sub"><?= e(mb_strimwidth((string)$pi['significado'], 0, 110, '…')) ?></span></div>
        <span class="estado <?= $pi['foto'] ? 'e-publicado' : 'e-borrador' ?>"><?= $pi['foto'] ? 'Foto propia' : 'Foto del sitio' ?></span>
        <div class="acc">
          <a class="accion" href="<?= url('admin/contenidos/piedra') ?>?id=<?= (int)$pi['id_piedra'] ?>">Editar</a>
        </div>
      </li>
    <?php endforeach; ?>
    <?php if (!$piedras): ?><li class="vacio">Todavía no hay piedras.</li><?php endif; ?>
  </ul>
</section>
