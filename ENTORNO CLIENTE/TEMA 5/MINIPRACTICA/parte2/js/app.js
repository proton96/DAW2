(function () {
  'use strict';

  var V = window.ValidacionParte2;
  var V2 = window.ValidadoresParte2;

  function configurarFormulario(config) {
    var form = document.getElementById(config.formId);
    var resumen = document.getElementById(config.resumenId);
    var estado = { intentoEnvio: false };

    function limpiarTodosLosErrores() {
      config.campos.forEach(function (campo) {
        var controles = campo.controles();
        var errorEl = document.getElementById(campo.errorId);
        controles.forEach(function (ctrl) {
          V.limpiarErrorCampo(ctrl, errorEl);
        });
      });
    }

    function validarUnCampo(campo) {
      var controles = campo.controles();
      var principal = controles[0];
      var errorEl = document.getElementById(campo.errorId);

      controles.forEach(function (ctrl) {
        V.limpiarErrorCampo(ctrl, errorEl);
      });

      var mensaje = campo.validar();
      if (mensaje) {
        controles.forEach(function (ctrl) {
          V.mostrarErrorCampo(ctrl, errorEl, mensaje);
        });
        return principal;
      }
      return null;
    }

    function manejarCambioControl(evento) {
      V.ocultarResumen(resumen);
      if (!estado.intentoEnvio) {
        return;
      }

      var objetivo = evento.target;
      config.campos.forEach(function (campo) {
        var controles = campo.controles();
        var coincide = controles.indexOf(objetivo) !== -1;
        var depende = Array.isArray(campo.dependeDe) && campo.dependeDe.indexOf(objetivo.id) !== -1;
        if (coincide || depende) {
          validarUnCampo(campo);
        }
      });
    }

    form.addEventListener('input', manejarCambioControl);
    form.addEventListener('change', manejarCambioControl);

    form.addEventListener('reset', function () {
      estado.intentoEnvio = false;
      V.ocultarResumen(resumen);
      window.setTimeout(function () {
        limpiarTodosLosErrores();
        if (typeof config.onReset === 'function') {
          config.onReset();
        }
      }, 0);
    });

    form.addEventListener('submit', function (evento) {
      evento.preventDefault();
      estado.intentoEnvio = true;
      V.ocultarResumen(resumen);

      var primerInvalido = null;
      config.campos.forEach(function (campo) {
        var invalido = validarUnCampo(campo);
        if (invalido && !primerInvalido) {
          primerInvalido = invalido;
        }
      });

      if (!form.checkValidity() || primerInvalido) {
        if (primerInvalido) {
          primerInvalido.focus();
        }
        return;
      }

      var formData = new FormData(form);
      config.alValidar(formData, resumen);
    });
  }

  /* 1. FORMULARIO DE SOCIOS */
  function iniciarFormularioSocios() {
    var nombre = document.getElementById('socio-nombre');
    var usuario = document.getElementById('socio-usuario');
    var correo = document.getElementById('socio-correo');
    var edad = document.getElementById('socio-edad');
    var telefono = document.getElementById('socio-telefono');
    var radioMensual = document.getElementById('socio-modalidad-mensual');
    var radioAnual = document.getElementById('socio-modalidad-anual');
    var password = document.getElementById('socio-password');
    var confirmPassword = document.getElementById('socio-confirm-password');
    var foto = document.getElementById('socio-foto');
    var condiciones = document.getElementById('socio-condiciones');

    configurarFormulario({
      formId: 'form-socios',
      resumenId: 'resumen-socios',
      campos: [
        {
          errorId: 'error-socio-nombre',
          controles: function () { return [nombre]; },
          validar: function () {
            var normalizado = V2.normalizarEspacios(nombre.value);
            if (normalizado.length === 0) {
              return 'El campo "Nombre completo" es obligatorio.';
            }
            if (normalizado.length < 4 || normalizado.length > 50) {
              return 'El nombre completo debe tener entre 4 y 50 caracteres tras normalizar espacios.';
            }
            if (!V2.validarNombreCompleto(nombre.value)) {
              return 'El nombre completo solo admite letras ASCII, á é í ó ú ü ñ (y mayúsculas) separadas por un único espacio ASCII.';
            }
            return '';
          }
        },
        {
          errorId: 'error-socio-usuario',
          controles: function () { return [usuario]; },
          validar: function () {
            var valor = usuario.value;
            if (valor.trim() === '') {
              return 'El campo "Usuario" es obligatorio.';
            }
            if (!V2.validarUsuario(valor)) {
              return 'El usuario debe tener entre 5 y 20 caracteres, empezar por letra ASCII y contener solo letras ASCII o cifras (sin espacios, tildes ni guiones bajos).';
            }
            return '';
          }
        },
        {
          errorId: 'error-socio-correo',
          controles: function () { return [correo]; },
          validar: function () {
            if (correo.value.trim() === '') {
              return 'El correo electrónico es obligatorio.';
            }
            if (correo.validity.typeMismatch || !correo.checkValidity()) {
              return 'Introduce un correo electrónico con formato válido.';
            }
            return '';
          }
        },
        {
          errorId: 'error-socio-edad',
          controles: function () { return [edad]; },
          validar: function () {
            return V.validarEnteroRango(edad, { min: 18, max: 100, etiqueta: 'Edad' });
          }
        },
        {
          errorId: 'error-socio-telefono',
          controles: function () { return [telefono]; },
          validar: function () {
            if (telefono.value.trim() === '') {
              return 'El teléfono es obligatorio.';
            }
            if (!V2.validarTelefono(telefono.value)) {
              return 'El teléfono debe seguir el formato +34 6XX XXX XXX (empezando por 6, 7, 8 o 9 y separado por espacios).';
            }
            return '';
          }
        },
        {
          errorId: 'error-socio-modalidad',
          controles: function () { return [radioMensual, radioAnual]; },
          validar: function () {
            if (!radioMensual.checked && !radioAnual.checked) {
              return 'Debes seleccionar una modalidad (mensual o anual).';
            }
            return '';
          }
        },
        {
          errorId: 'error-socio-password',
          controles: function () { return [password]; },
          validar: function () {
            var valor = password.value;
            if (valor.length === 0) {
              return 'La contraseña es obligatoria.';
            }
            if (valor.length < 8 || valor.length > 16) {
              return 'La contraseña debe tener entre 8 y 16 caracteres exactos.';
            }
            if (!V2.validarContrasena(valor)) {
              return 'La contraseña debe empezar por una letra ASCII y solo admite letras ASCII, cifras y guion bajo (_).';
            }
            return '';
          }
        },
        {
          errorId: 'error-socio-confirm-password',
          dependeDe: ['socio-password'],
          controles: function () { return [confirmPassword]; },
          validar: function () {
            var valor = confirmPassword.value;
            if (valor.length === 0) {
              return 'Debes confirmar la contraseña.';
            }
            if (valor !== password.value) {
              return 'La confirmación no coincide con la contraseña.';
            }
            return '';
          }
        },
        {
          errorId: 'error-socio-foto',
          controles: function () { return [foto]; },
          validar: function () {
            return V.validarArchivoJpeg(foto, 'Foto de perfil');
          }
        },
        {
          errorId: 'error-socio-condiciones',
          controles: function () { return [condiciones]; },
          validar: function () {
            if (!condiciones.checked) {
              return 'Debes aceptar las condiciones para continuar.';
            }
            return '';
          }
        }
      ],
      alValidar: function (formData, resumen) {
        var nombreNormalizado = V2.normalizarEspacios(nombre.value);
        formData.set('nombre', nombreNormalizado);
        formData.set('usuario', usuario.value);
        formData.set('correo', correo.value.trim());
        formData.set('telefono', telefono.value.trim());

        var modalidadElegida = formData.get('modalidad');
        var etiquetaModalidad = modalidadElegida === 'anual' ? 'Anual' : 'Mensual';

        V.renderizarResumenSeguro(resumen, 'Solicitud de socio validada (simulación)', [
          { etiqueta: 'Nombre completo (normalizado)', valor: String(formData.get('nombre')) },
          { etiqueta: 'Usuario', valor: String(formData.get('usuario')) },
          { etiqueta: 'Modalidad elegida', valor: etiquetaModalidad }
        ]);
      }
    });
  }

  /* 2. FORMULARIO DE SERVICIOS */
  function iniciarFormularioServicios() {
    var codigo = document.getElementById('servicio-codigo');
    var nombre = document.getElementById('servicio-nombre');
    var duracion = document.getElementById('servicio-duracion');
    var precio = document.getElementById('servicio-precio');
    var categoria = document.getElementById('servicio-categoria');

    configurarFormulario({
      formId: 'form-servicios',
      resumenId: 'resumen-servicios',
      campos: [
        {
          errorId: 'error-servicio-codigo',
          controles: function () { return [codigo]; },
          validar: function () {
            if (codigo.value.trim() === '') {
              return 'El código de servicio es obligatorio.';
            }
            if (!V2.validarCodigoServicio(codigo.value)) {
              return 'El código debe ser DEP- en mayúsculas seguido de exactamente tres cifras (ejemplo: DEP-007).';
            }
            return '';
          }
        },
        {
          errorId: 'error-servicio-nombre',
          controles: function () { return [nombre]; },
          validar: function () {
            return V.validarTextoRecortado(nombre.value, 3, 50, 'Nombre del servicio');
          }
        },
        {
          errorId: 'error-servicio-duracion',
          controles: function () { return [duracion]; },
          validar: function () {
            return V.validarEnteroRango(duracion, { min: 15, multiplo: 15, etiqueta: 'Duración' });
          }
        },
        {
          errorId: 'error-servicio-precio',
          controles: function () { return [precio]; },
          validar: function () {
            return V.validarNumeroDecimal(precio, { min: 0, max: 9999.99, etiqueta: 'Precio' });
          }
        },
        {
          errorId: 'error-servicio-categoria',
          controles: function () { return [categoria]; },
          validar: function () {
            if (categoria.value === '') {
              return 'Debes seleccionar una categoría válida.';
            }
            return '';
          }
        }
      ],
      alValidar: function (formData, resumen) {
        formData.set('nombre', nombre.value.trim());
        var textoCategoria = categoria.options[categoria.selectedIndex].textContent;
        var precioFormateado = precio.valueAsNumber.toFixed(2).replace('.', ',') + ' €';

        V.renderizarResumenSeguro(resumen, 'Servicio validado (simulación)', [
          { etiqueta: 'Código', valor: String(formData.get('codigo')) },
          { etiqueta: 'Servicio', valor: String(formData.get('nombre')) },
          { etiqueta: 'Duración', valor: String(formData.get('duracion')) + ' minutos' },
          { etiqueta: 'Precio', valor: precioFormateado },
          { etiqueta: 'Categoría', valor: textoCategoria }
        ]);
      }
    });
  }

  /* 3. FORMULARIO DE TESTIMONIOS */
  function iniciarFormularioTestimonios() {
    var autor = document.getElementById('testimonio-autor');
    var texto = document.getElementById('testimonio-texto');
    var publicacion = document.getElementById('testimonio-publicacion');
    var contador = document.getElementById('contador-testimonio');
    var botonCifras = document.getElementById('btn-extraer-cifras');
    var salidaCifras = document.getElementById('resultado-cifras');

    function actualizarContador() {
      var longitud = texto.value.trim().length;
      contador.textContent = longitud + ' / 500 caracteres (tras trim; mínimo 10)';
    }

    texto.addEventListener('input', actualizarContador);
    actualizarContador();

    botonCifras.addEventListener('click', function () {
      var cifras = V2.extraerCifras(texto.value);
      salidaCifras.textContent = 'Cifras encontradas: ' + JSON.stringify(cifras);
    });

    configurarFormulario({
      formId: 'form-testimonios',
      resumenId: 'resumen-testimonios',
      onReset: function () {
        actualizarContador();
        salidaCifras.textContent = 'Resultado: pendiente de búsqueda';
      },
      campos: [
        {
          errorId: 'error-testimonio-autor',
          controles: function () { return [autor]; },
          validar: function () {
            return V.validarTextoRecortado(autor.value, 2, 50, 'Autor');
          }
        },
        {
          errorId: 'error-testimonio-texto',
          controles: function () { return [texto]; },
          validar: function () {
            return V.validarTextoRecortado(texto.value, 10, 500, 'Testimonio');
          }
        }
      ],
      alValidar: function (formData, resumen) {
        formData.set('autor', autor.value.trim());
        formData.set('testimonio', texto.value.trim());
        var estadoPublicacion = publicacion.checked
          ? 'Autorizado para publicación'
          : 'Privado (sin autorización de publicación)';

        V.renderizarResumenSeguro(resumen, 'Testimonio validado (simulación)', [
          { etiqueta: 'Autor', valor: String(formData.get('autor')) },
          { etiqueta: 'Longitud del testimonio', valor: String(formData.get('testimonio')).length + ' caracteres' },
          { etiqueta: 'Visibilidad', valor: estadoPublicacion }
        ]);
      }
    });
  }

  /* 4. FORMULARIO DE NOTICIAS */
  function iniciarFormularioNoticias() {
    var titulo = document.getElementById('noticia-titulo');
    var contenido = document.getElementById('noticia-contenido');
    var etiquetas = document.getElementById('noticia-etiquetas');
    var fecha = document.getElementById('noticia-fecha');
    var imagen = document.getElementById('noticia-imagen');

    configurarFormulario({
      formId: 'form-noticias',
      resumenId: 'resumen-noticias',
      campos: [
        {
          errorId: 'error-noticia-titulo',
          controles: function () { return [titulo]; },
          validar: function () {
            return V.validarTextoRecortado(titulo.value, 3, 100, 'Título');
          }
        },
        {
          errorId: 'error-noticia-contenido',
          controles: function () { return [contenido]; },
          validar: function () {
            return V.validarTextoRecortado(contenido.value, 20, 2000, 'Contenido');
          }
        },
        {
          errorId: 'error-noticia-fecha',
          controles: function () { return [fecha]; },
          validar: function () {
            return V.validarFechaLocalPosteriorHoy(fecha);
          }
        },
        {
          errorId: 'error-noticia-imagen',
          controles: function () { return [imagen]; },
          validar: function () {
            return V.validarArchivoJpeg(imagen, 'Imagen de portada');
          }
        }
      ],
      alValidar: function (formData, resumen) {
        formData.set('titulo', titulo.value.trim());
        formData.set('contenido', contenido.value.trim());
        var listaEtiquetas = V2.separarEtiquetas(etiquetas.value);
        formData.set('etiquetas', JSON.stringify(listaEtiquetas));

        var textoEtiquetas = listaEtiquetas.length > 0
          ? JSON.stringify(listaEtiquetas) + ' (' + listaEtiquetas.length + ' etiquetas)'
          : '[] (sin etiquetas)';
        var archivo = imagen.files[0];

        V.renderizarResumenSeguro(resumen, 'Noticia validada (simulación)', [
          { etiqueta: 'Título', valor: String(formData.get('titulo')) },
          { etiqueta: 'Etiquetas procesadas', valor: textoEtiquetas },
          { etiqueta: 'Fecha programada', valor: String(formData.get('fechaPublicacion')) },
          { etiqueta: 'Imagen adjunta', valor: archivo.name + ' (' + archivo.size.toLocaleString('es-ES') + ' bytes)' }
        ]);
      }
    });
  }

  /* 5. FORMULARIO DE CITAS */
  function iniciarFormularioCitas() {
    var referencia = document.getElementById('cita-referencia');
    var socio = document.getElementById('cita-socio');
    var servicio = document.getElementById('cita-servicio');
    var fechaHora = document.getElementById('cita-fecha-hora');
    var confirmacion = document.getElementById('cita-confirmacion');

    configurarFormulario({
      formId: 'form-citas',
      resumenId: 'resumen-citas',
      campos: [
        {
          errorId: 'error-cita-referencia',
          controles: function () { return [referencia]; },
          validar: function () {
            if (referencia.value.trim() === '') {
              return 'La referencia de la cita es obligatoria.';
            }
            if (!V2.validarReferenciaCita(referencia.value)) {
              return 'La referencia debe ser CITA- o RES- seguido de cuatro cifras (valor completo).';
            }
            return '';
          }
        },
        {
          errorId: 'error-cita-socio',
          controles: function () { return [socio]; },
          validar: function () {
            if (socio.value === '') {
              return 'Debes seleccionar un socio de la lista.';
            }
            return '';
          }
        },
        {
          errorId: 'error-cita-servicio',
          controles: function () { return [servicio]; },
          validar: function () {
            if (servicio.value === '') {
              return 'Debes seleccionar un servicio de la lista.';
            }
            return '';
          }
        },
        {
          errorId: 'error-cita-fecha-hora',
          controles: function () { return [fechaHora]; },
          validar: function () {
            return V.validarFechaHoraLocalPosteriorAhora(fechaHora);
          }
        },
        {
          errorId: 'error-cita-confirmacion',
          controles: function () { return [confirmacion]; },
          validar: function () {
            if (!confirmacion.checked) {
              return 'Debes confirmar que has revisado los datos de la cita.';
            }
            return '';
          }
        }
      ],
      alValidar: function (formData, resumen) {
        var textoSocio = socio.options[socio.selectedIndex].textContent;
        var textoServicio = servicio.options[servicio.selectedIndex].textContent;
        var fechaLegible = String(formData.get('fechaHora')).replace('T', ' ');

        V.renderizarResumenSeguro(resumen, 'Cita validada (simulación)', [
          { etiqueta: 'Referencia', valor: String(formData.get('referencia')) },
          { etiqueta: 'Socio', valor: textoSocio },
          { etiqueta: 'Servicio', valor: textoServicio },
          { etiqueta: 'Fecha y hora', valor: fechaLegible }
        ]);
      }
    });
  }

  /* 6. DEMOSTRACIÓN INDEPENDIENTE: PATTERN NATIVO VS JAVASCRIPT */
  function iniciarDemoPattern() {
    var form = document.getElementById('form-demo-pattern');
    var input = document.getElementById('demo-codigo-pattern');
    var botonComparar = document.getElementById('btn-comparar-js');
    var salidaComparativa = document.getElementById('salida-demo-comparativa');
    var resumen = document.getElementById('resumen-demo-pattern');

    input.addEventListener('input', function () {
      V.ocultarResumen(resumen);
      salidaComparativa.hidden = true;
      salidaComparativa.textContent = '';
    });

    botonComparar.addEventListener('click', function () {
      var valor = input.value;
      var validoJS = V2.validarCodigoServicio(valor);
      var estadoNativo = input.validity.valid
        ? 'válido'
        : input.validity.valueMissing
          ? 'inválido (valueMissing)'
          : input.validity.patternMismatch
            ? 'inválido (patternMismatch)'
            : 'inválido';

      salidaComparativa.textContent =
        'Entrada "' + valor + '" -> Nativo (required + pattern): ' + estadoNativo +
        ' | Validador JS (validarCodigoServicio): ' + (validoJS ? 'true' : 'false');
      salidaComparativa.hidden = false;
    });

    form.addEventListener('submit', function (evento) {
      evento.preventDefault();
      V.renderizarResumenSeguro(resumen, 'Validación nativa superada (demo)', [
        { etiqueta: 'Código aceptado por pattern y JS', valor: input.value },
        { etiqueta: 'Resultado validarCodigoServicio()', valor: String(V2.validarCodigoServicio(input.value)) }
      ]);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    iniciarFormularioSocios();
    iniciarFormularioServicios();
    iniciarFormularioTestimonios();
    iniciarFormularioNoticias();
    iniciarFormularioCitas();
    iniciarDemoPattern();
  });
})();
