/* Mavs Jewelry · panel de administración */
(function () {
  'use strict';
  var MAX_BYTES = 12 * 1024 * 1024;   // igual que ImagenService::MAX_BYTES
  var LADO_MAX = 2400;                // el servidor la deja en 1200 px: el doble basta y evita fotos enormes en memoria

  function mostrarError(campo, texto, neutral) {
    var aviso = campo.parentNode.querySelector('.error-peso');
    if (aviso) aviso.remove();
    if (!texto) return;
    aviso = document.createElement('span');
    aviso.className = (neutral ? 'nota-foto' : 'error') + ' error-peso';
    aviso.textContent = texto;
    campo.parentNode.appendChild(aviso);
  }

  function bloquearEnvio(form, bloquear) {
    if (!form) return;
    form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = bloquear; });
  }

  /* Achica en el navegador las fotos de más de 2400 px (por ejemplo, de 48 MP) antes de subirlas.
     Respeta la orientación del celular. Si el navegador no puede, se sube la foto original. */
  function achicar(archivo) {
    if (!window.createImageBitmap || !window.DataTransfer || !/^image\/(jpeg|png|webp)$/.test(archivo.type)) {
      return Promise.resolve(archivo);
    }
    return createImageBitmap(archivo, { imageOrientation: 'from-image' }).then(function (bmp) {
      var lado = Math.max(bmp.width, bmp.height);
      if (lado <= LADO_MAX) { bmp.close && bmp.close(); return archivo; }   // ya es razonable: va tal cual
      var escala = LADO_MAX / lado;
      var lienzo = document.createElement('canvas');
      lienzo.width = Math.round(bmp.width * escala);
      lienzo.height = Math.round(bmp.height * escala);
      var ctx = lienzo.getContext('2d');
      ctx.fillStyle = '#fff';                       // un PNG transparente queda sobre blanco, no negro
      ctx.fillRect(0, 0, lienzo.width, lienzo.height);
      ctx.imageSmoothingQuality = 'high';
      ctx.drawImage(bmp, 0, 0, lienzo.width, lienzo.height);
      bmp.close && bmp.close();
      return new Promise(function (listo) {
        lienzo.toBlob(function (blob) {
          if (!blob) return listo(archivo);
          var nombre = archivo.name.replace(/\.[^.]+$/, '') + '.jpg';
          listo(new File([blob], nombre, { type: 'image/jpeg', lastModified: Date.now() }));
        }, 'image/jpeg', 0.92);
      });
    }).catch(function () { return archivo; });
  }

  // Fotos: achicar si es enorme y avisar antes de enviar si pesa demasiado, para no perder lo escrito
  document.querySelectorAll('input[type="file"]').forEach(function (campo) {
    campo.addEventListener('change', function () {
      var original = campo.files && campo.files[0];
      mostrarError(campo, '');
      if (!original) return;
      var form = campo.form;
      bloquearEnvio(form, true);
      mostrarError(campo, 'Preparando la foto…', true);
      achicar(original).then(function (archivo) {
        if (archivo !== original) {
          var dt = new DataTransfer();
          dt.items.add(archivo);
          campo.files = dt.files;
        }
        if (archivo.size > MAX_BYTES) {
          campo.value = '';
          mostrarError(campo, 'Esta foto pesa ' + (archivo.size / 1048576).toFixed(1).replace('.', ',') +
            ' MB y el máximo es 12 MB. Elige una más liviana.');
        } else {
          mostrarError(campo, '');
        }
        bloquearEnvio(form, false);
      });
    });
  });

  // Botones de fotos de la pieza (Quitar, Dejar primera): avisan si hay cambios sin guardar en el formulario
  var formPieza = document.querySelector('.form-pieza');
  if (formPieza) {
    var cambios = false;
    formPieza.addEventListener('input', function () { cambios = true; });
    formPieza.addEventListener('change', function () { cambios = true; });
    formPieza.querySelectorAll('button[data-confirmar]').forEach(function (boton) {
      boton.addEventListener('click', function (ev) {
        var texto = boton.getAttribute('data-confirmar');
        if (cambios) {
          texto = (texto ? texto + '\n\n' : '') +
            'Tienes cambios sin guardar en esta pieza. Si sigues, se perderán. ¿Continuar?';
        }
        if (texto && !window.confirm(texto)) ev.preventDefault();
      });
    });
  }

  // Ventana de confirmación: el botón principal queda listo y Esc la cierra sin cambiar nada
  var modal = document.querySelector('.modal[data-cancelar]');
  if (modal) {
    var principal = modal.querySelector('button[type="submit"]');
    if (principal) principal.focus();
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') window.location.href = modal.getAttribute('data-cancelar');
    });
  }

  // Sesión: mientras escribe en un formulario, avisar al servidor que sigue activa (cierra a los 30 min sin actividad)
  var ultimaTecla = 0;
  document.addEventListener('input', function () { ultimaTecla = Date.now(); });
  document.addEventListener('change', function () { ultimaTecla = Date.now(); });
  setInterval(function () {
    if (Date.now() - ultimaTecla < 5 * 60 * 1000) {
      fetch('/admin/sesion', { credentials: 'same-origin', cache: 'no-store' }).catch(function () {});
    }
  }, 5 * 60 * 1000);
})();
