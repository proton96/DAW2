(function (global) {
  'use strict';

  var MAX_BYTES_IMAGEN = 5000000;

  function limpiarErrorCampo(control, elementoError) {
    if (control) {
      control.setCustomValidity('');
      control.setAttribute('aria-invalid', 'false');
    }
    if (elementoError) {
      elementoError.textContent = '';
    }
  }

  function mostrarErrorCampo(control, elementoError, mensaje) {
    if (control) {
      control.setCustomValidity(mensaje);
      control.setAttribute('aria-invalid', 'true');
    }
    if (elementoError) {
      elementoError.textContent = mensaje;
    }
  }

  function validarTextoRecortado(valor, min, max, etiqueta) {
    var recortado = valor.trim();
    if (recortado.length === 0) {
      return 'El campo "' + etiqueta + '" es obligatorio.';
    }
    if (recortado.length < min || recortado.length > max) {
      return 'El campo "' + etiqueta + '" debe tener entre ' + min + ' y ' + max + ' caracteres tras eliminar espacios exteriores.';
    }
    return '';
  }

  function validarEnteroRango(input, opciones) {
    var min = opciones.min;
    var max = opciones.max;
    var multiplo = opciones.multiplo;
    var etiqueta = opciones.etiqueta;

    if (input.validity.badInput) {
      return 'El campo "' + etiqueta + '" debe contener un número entero válido.';
    }
    if (input.value.trim() === '') {
      return 'El campo "' + etiqueta + '" es obligatorio.';
    }

    var numero = input.valueAsNumber;
    if (Number.isNaN(numero)) {
      return 'El campo "' + etiqueta + '" debe contener un número entero válido.';
    }
    if (!Number.isInteger(numero)) {
      return 'El campo "' + etiqueta + '" debe ser un número entero (sin decimales).';
    }
    if (typeof min === 'number' && numero < min) {
      return 'El campo "' + etiqueta + '" debe ser como mínimo ' + min + '.';
    }
    if (typeof max === 'number' && numero > max) {
      return 'El campo "' + etiqueta + '" no puede superar ' + max + '.';
    }
    if (typeof multiplo === 'number' && numero % multiplo !== 0) {
      return 'El campo "' + etiqueta + '" debe ser múltiplo de ' + multiplo + '.';
    }
    return '';
  }

  function validarNumeroDecimal(input, opciones) {
    var min = opciones.min;
    var max = opciones.max;
    var etiqueta = opciones.etiqueta;

    if (input.validity.badInput) {
      return 'El campo "' + etiqueta + '" debe contener un número válido.';
    }
    if (input.value.trim() === '') {
      return 'El campo "' + etiqueta + '" es obligatorio.';
    }

    var numero = input.valueAsNumber;
    if (!Number.isFinite(numero)) {
      return 'El campo "' + etiqueta + '" debe ser un número finito.';
    }
    if (numero < min || numero > max) {
      return 'El campo "' + etiqueta + '" debe estar entre ' + min + ' y ' + max + '.';
    }
    if (input.validity.stepMismatch) {
      return 'El campo "' + etiqueta + '" admite como máximo dos decimales (paso 0,01).';
    }
    return '';
  }

  function validarArchivoJpeg(input, etiqueta) {
    var archivo = input.files && input.files[0];
    if (!archivo) {
      return 'Debes seleccionar un archivo JPEG para "' + etiqueta + '".';
    }
    if (archivo.type !== 'image/jpeg') {
      return 'El archivo de "' + etiqueta + '" debe tener tipo MIME image/jpeg.';
    }
    if (archivo.size <= 0) {
      return 'El archivo seleccionado en "' + etiqueta + '" está vacío.';
    }
    if (archivo.size > MAX_BYTES_IMAGEN) {
      return 'El archivo de "' + etiqueta + '" supera el límite de 5.000.000 bytes.';
    }
    return '';
  }

  function validarFechaLocalPosteriorHoy(input) {
    if (input.validity.badInput) {
      return 'La fecha de publicación no es válida.';
    }
    var valor = input.value;
    if (valor.trim() === '') {
      return 'La fecha de publicación es obligatoria.';
    }

    var partes = valor.split('-');
    if (partes.length !== 3) {
      return 'Introduce una fecha válida con formato AAAA-MM-DD.';
    }

    var anio = Number(partes[0]);
    var mes = Number(partes[1]);
    var dia = Number(partes[2]);

    if (!Number.isInteger(anio) || !Number.isInteger(mes) || !Number.isInteger(dia)) {
      return 'La fecha de publicación no es válida.';
    }

    var hoy = new Date();
    var hoyAnio = hoy.getFullYear();
    var hoyMes = hoy.getMonth() + 1;
    var hoyDia = hoy.getDate();

    var esPosterior =
      anio > hoyAnio ||
      (anio === hoyAnio && mes > hoyMes) ||
      (anio === hoyAnio && mes === hoyMes && dia > hoyDia);

    if (!esPosterior) {
      return 'La fecha de publicación debe ser estrictamente posterior al día actual (hoy no es válido).';
    }
    return '';
  }

  function validarFechaHoraLocalPosteriorAhora(input) {
    if (input.validity.badInput) {
      return 'La fecha y hora introducidas no son válidas.';
    }
    var valor = input.value;
    if (valor.trim() === '') {
      return 'La fecha y hora de la cita son obligatorias.';
    }

    var bloques = valor.split('T');
    if (bloques.length !== 2) {
      return 'Introduce una fecha y hora válidas.';
    }

    var fechaPartes = bloques[0].split('-');
    var horaPartes = bloques[1].split(':');
    if (fechaPartes.length !== 3 || horaPartes.length < 2) {
      return 'Introduce una fecha y hora válidas.';
    }

    var anio = Number(fechaPartes[0]);
    var mes = Number(fechaPartes[1]);
    var dia = Number(fechaPartes[2]);
    var hora = Number(horaPartes[0]);
    var minuto = Number(horaPartes[1]);

    if (
      !Number.isInteger(anio) ||
      !Number.isInteger(mes) ||
      !Number.isInteger(dia) ||
      !Number.isInteger(hora) ||
      !Number.isInteger(minuto)
    ) {
      return 'La fecha y hora introducidas no son válidas.';
    }

    var fechaCita = new Date(anio, mes - 1, dia, hora, minuto, 0, 0);
    if (Number.isNaN(fechaCita.getTime())) {
      return 'La fecha y hora introducidas no son válidas.';
    }

    if (fechaCita.getTime() <= Date.now()) {
      return 'La cita debe ser estrictamente posterior al momento actual.';
    }
    return '';
  }

  function renderizarResumenSeguro(contenedor, titulo, filas) {
    contenedor.replaceChildren();

    var insignia = document.createElement('span');
    insignia.className = 'etiqueta-simulacion';
    insignia.textContent = 'Simulación válida · Sin envío a servidor ni persistencia';

    var encabezado = document.createElement('h3');
    encabezado.textContent = titulo;

    var lista = document.createElement('ul');
    filas.forEach(function (fila) {
      var item = document.createElement('li');
      var negrita = document.createElement('strong');
      negrita.textContent = fila.etiqueta + ': ';
      item.appendChild(negrita);
      item.appendChild(document.createTextNode(fila.valor));
      lista.appendChild(item);
    });

    contenedor.appendChild(insignia);
    contenedor.appendChild(encabezado);
    contenedor.appendChild(lista);
    contenedor.hidden = false;
  }

  function ocultarResumen(contenedor) {
    if (contenedor) {
      contenedor.hidden = true;
      contenedor.replaceChildren();
    }
  }

  global.ValidacionParte2 = {
    MAX_BYTES_IMAGEN: MAX_BYTES_IMAGEN,
    limpiarErrorCampo: limpiarErrorCampo,
    mostrarErrorCampo: mostrarErrorCampo,
    validarTextoRecortado: validarTextoRecortado,
    validarEnteroRango: validarEnteroRango,
    validarNumeroDecimal: validarNumeroDecimal,
    validarArchivoJpeg: validarArchivoJpeg,
    validarFechaLocalPosteriorHoy: validarFechaLocalPosteriorHoy,
    validarFechaHoraLocalPosteriorAhora: validarFechaHoraLocalPosteriorAhora,
    renderizarResumenSeguro: renderizarResumenSeguro,
    ocultarResumen: ocultarResumen
  };
})(window);
