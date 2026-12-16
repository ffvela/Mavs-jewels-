    <section class="hero-full medio">
      <img src="/img/hero-flores.webp" alt="Aros flor lila de mostacilla junto a un cuarzo" width="2000" height="1653">
      <div class="contenedor">
        <nav class="migas" aria-label="Ruta"><a href="/">Inicio</a> › Personalizadas</nav>
        <h1>Joyas con<br>intención</h1>
        <p class="bajada">Una pieza personalizada empieza con una conversación. Como terapeuta holística, María Angélica te orienta en la elección de las piedras según la energía o la protección que buscas.</p>
        <div class="acciones"><a class="btn btn-rosa" href="https://wa.me/56989234239?text=Hola%20Mar%C3%ADa%20Ang%C3%A9lica%2C%20quiero%20cotizar%20una%20pieza%20personalizada." target="_blank" rel="noopener">Cotizar mi pieza</a></div>
      </div>
    </section>

    <?php /* Ejemplos de encargos: los publica la propietaria desde el panel (Contenidos). Si no hay, la sección no aparece. */ ?>
    <?php if ($casos): ?>
    <section class="banda banda-clara">
      <div class="contenedor">
        <div class="encabezado-seccion">
          <h2 class="titulo-grilla" style="margin:0">Ejemplos de encargos</h2>
        </div>
        <div class="casos">
          <?php foreach ($casos as $c): ?>
          <article class="caso">
            <div class="foto"><img src="/<?= e($c['foto']) ?>" alt="<?= e($c['titulo']) ?>" loading="lazy" width="640" height="800"></div>
            <div class="cuerpo">
              <?php if ($c['para']): ?><span class="para"><?= e($c['para']) ?></span><?php endif; ?>
              <h3><?= e($c['titulo']) ?></h3>
              <p><?= e($c['texto']) ?></p>
              <?php $detalles = array_filter(array_map('trim', explode(',', (string)$c['detalles']))); ?>
              <?php if ($detalles): ?><div class="datos"><?php foreach ($detalles as $dt): ?><span><?= e($dt) ?></span><?php endforeach; ?></div><?php endif; ?>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <section class="banda banda-ciruela">
      <div class="contenedor">
        <div class="encabezado-seccion">
          <span class="rotulo">Qué puedes elegir</span>
          <h2>Tu pieza, <em>a tu medida</em></h2>
        </div>
        <div class="opciones-pieza">
          <div class="opcion-pieza"><h4>Metal</h4><p>Plata, o alambre dorado y plateado.</p></div>
          <div class="opcion-pieza"><h4>Piedra</h4><p>Amatista, lapislázuli, ojo de tigre, cuarzo y más.</p></div>
          <div class="opcion-pieza"><h4>Corte</h4><p>Facetada, redonda o en forma de lágrima.</p></div>
          <div class="opcion-pieza"><h4>Colores</h4><p>Los tonos que te representen o combinen con tu ropa.</p></div>
          <div class="opcion-pieza"><h4>Dijes</h4><p>Dijes de protección, como el nudo de bruja.</p></div>
        </div>

        <div class="encabezado-seccion" style="margin-top:84px">
          <span class="rotulo">Cómo funciona</span>
          <h2>Del encargo <em>a tus manos</em></h2>
        </div>
        <ol class="proceso">
          <li><span class="luna f1" aria-hidden="true"></span><h3>Conversamos</h3><p>Por WhatsApp me cuentas la intención, la piedra o el estilo que buscas.</p></li>
          <li><span class="luna f2" aria-hidden="true"></span><h3>Cotizo y confirmas</h3><p>Te envío el valor. El encargo se confirma con un anticipo del 40%.</p></li>
          <li><span class="luna f3" aria-hidden="true"></span><h3>Creo tu pieza</h3><p>Mostacilla: 4 a 5 horas. Plata: 2 a 3 días. Dijes complejos: hasta una semana.</p></li>
          <li><span class="luna f4" aria-hidden="true"></span><h3>La recibes</h3><p>Te muestro fotos del resultado y la despacho por Starken o la entrego en feria.</p></li>
        </ol>
        <p style="margin-top:44px;color:var(--gris-claro)">Las piezas se crean con fines de bienestar y protección. No se aceptan encargos con otros fines.</p>
      </div>
    </section>

    <section class="banda banda-rosa">
      <div class="contenedor llamado">
        <span class="rotulo">Empecemos</span>
        <h2>¿Qué intención quieres <em>llevar contigo</em>?</h2>
        <div class="acciones" style="justify-content:center;margin-top:10px">
          <a class="btn btn-wsp" href="https://wa.me/56989234239?text=Hola%20Mar%C3%ADa%20Ang%C3%A9lica%2C%20quiero%20cotizar%20una%20pieza%20personalizada." target="_blank" rel="noopener">Cotizar por WhatsApp</a>
          <a class="btn btn-linea" href="/#colecciones">Ver piedras y técnicas</a>
        </div>
      </div>
    </section>
  
