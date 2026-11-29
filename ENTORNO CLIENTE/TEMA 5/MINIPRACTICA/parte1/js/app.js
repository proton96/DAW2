(function () {
  'use strict';

  var V = window.ValidacionParte1;

  /**
   * Gestiona el ciclo de vida común de un formulario:
   * - Sin errores iniciales.
   * - Validación completa al enviar (sin recargar página).
   * - Revalidación en input/change tras el primer intento.
   * - Eliminación de confirmaciones obsoletas al editar o limpiar.
   */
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
            return V.validarTextoRecortado(nombre.value, 4, 50, 'Nombre completo');
          }
        },
        {
          errorId: 'error-socio-usuario',
          controles: function () { return [usuario]; },
          validar: function () {
            return V.validarTextoRecortado(usuario.value, 5, 20, 'Usuario');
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
        formData.set('nombre', nombre.value.trim());
        formData.set('usuario', usuario.value.trim());
        formData.set('correo', correo.value.trim());
        formData.set('telefono', telefono.value.trim());

        var modalidadElegida = formData.get('modalidad');
        var etiquetaModalidad = modalidadElegida === 'anual' ? 'Anual' : 'Mensual';

        V.renderizarResumenSeguro(resumen, 'Solicitud de socio validada (simulación)', [
          { etiqueta: 'Nombre completo', valor: String(formData.get('nombre')) },
          { etiqueta: 'Usuario', valor: String(formData.get('usuario')) },
          { etiqueta: 'Modalidad elegida', valor: etiquetaModalidad }
        ]);
      }
    });
  }

  /* 2. FORMULARIO DE SERVICIOS */
  function iniciarFormularioServicios() {
    var nombre = document.getElementById('servicio-nombre');
    var duracion = document.getElementById('servicio-duracion');
    var precio = document.getElementById('servicio-precio');
    var categoria = document.getElementById('servicio-categoria');

    configurarFormulario({
      formId: 'form-servicios',
      resumenId: 'resumen-servicios',
      campos: [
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

    function actualizarContador() {
      var longitud = texto.value.trim().length;
      contador.textContent = longitud + ' / 500 caracteres (tras trim; mínimo 10)';
    }

    texto.addEventListener('input', actualizarContador);
    actualizarContador();

    configurarFormulario({
      formId: 'form-testimonios',
      resumenId: 'resumen-testimonios',
      onReset: actualizarContador,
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
        var archivo = imagen.files[0];

        V.renderizarResumenSeguro(resumen, 'Noticia validada (simulación)', [
          { etiqueta: 'Título', valor: String(formData.get('titulo')) },
          { etiqueta: 'Fecha programada', valor: String(formData.get('fechaPublicacion')) },
          { etiqueta: 'Imagen adjunta', valor: archivo.name + ' (' + archivo.size.toLocaleString('es-ES') + ' bytes)' }
        ]);
      }
    });
  }

  /* 5. FORMULARIO DE CITAS */
  function iniciarFormularioCitas() {
    var socio = document.getElementById('cita-socio');
    var servicio = document.getElementById('cita-servicio');
    var fechaHora = document.getElementById('cita-fecha-hora');
    var confirmacion = document.getElementById('cita-confirmacion');

    configurarFormulario({
      formId: 'form-citas',
      resumenId: 'resumen-citas',
      campos: [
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
          { etiqueta: 'Socio', valor: textoSocio },
          { etiqueta: 'Servicio', valor: textoServicio },
          { etiqueta: 'Fecha y hora', valor: fechaLegible }
        ]);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    iniciarFormularioSocios();
    iniciarFormularioServicios();
    iniciarFormularioTestimonios();
    iniciarFormularioNoticias();
    iniciarFormularioCitas();
  });
})();
