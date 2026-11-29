(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.ValidadoresParte2 = factory();
  }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';

  var REGEX_NOMBRE = /^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?: [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/;
  var REGEX_USUARIO = /^[A-Za-z][A-Za-z0-9]{4,19}$/;
  var REGEX_CONTRASENA = /^[A-Za-z][A-Za-z0-9_]{7,15}$/;
  var REGEX_TELEFONO = /^\+34 [6789][0-9]{2} [0-9]{3} [0-9]{3}$/;
  var REGEX_CODIGO_SERVICIO = /^DEP-[0-9]{3}$/;
  var REGEX_REFERENCIA_CITA = /^(?:CITA-[0-9]{4}|RES-[0-9]{4})$/;

  /**
   * Elimina espacios exteriores y reduce grupos de espacios ASCII a un único espacio.
   */
  function normalizarEspacios(texto) {
    if (typeof texto !== 'string') {
      return '';
    }
    return texto.replace(/^\s+|\s+$/g, '').replace(/ {2,}/g, ' ');
  }

  /**
   * Normaliza espacios exteriores e interiores y valida nombre completo:
   * longitud de 4 a 50 y solo letras ASCII, vocales con tilde, ü, ñ y un espacio ASCII entre palabras.
   */
  function validarNombreCompleto(nombre) {
    if (typeof nombre !== 'string') {
      return false;
    }
    var normalizado = normalizarEspacios(nombre);
    if (normalizado.length < 4 || normalizado.length > 50) {
      return false;
    }
    return REGEX_NOMBRE.test(normalizado);
  }

  /**
   * Valida usuario (5 a 20 caracteres, empieza por letra ASCII, resto letras ASCII o cifras).
   */
  function validarUsuario(usuario) {
    if (typeof usuario !== 'string') {
      return false;
    }
    return REGEX_USUARIO.test(usuario);
  }

  /**
   * Valida contraseña sin normalizar ni recortar espacios (8 a 16, empieza por letra ASCII, letras ASCII, cifras o _).
   */
  function validarContrasena(contrasena) {
    if (typeof contrasena !== 'string') {
      return false;
    }
    return REGEX_CONTRASENA.test(contrasena);
  }

  /**
   * Valida teléfono español con trim() únicamente en los extremos:
   * prefijo +34, espacio, tres grupos de 3 cifras separados por un espacio, empezando por 6, 7, 8 o 9.
   */
  function validarTelefono(telefono) {
    if (typeof telefono !== 'string') {
      return false;
    }
    return REGEX_TELEFONO.test(telefono.trim());
  }

  /**
   * Valida código de servicio: DEP- seguido de exactamente tres cifras.
   */
  function validarCodigoServicio(codigo) {
    if (typeof codigo !== 'string') {
      return false;
    }
    return REGEX_CODIGO_SERVICIO.test(codigo);
  }

  /**
   * Valida referencia de cita: CITA-XXXX o RES-XXXX (valor completo en ambas alternativas).
   */
  function validarReferenciaCita(referencia) {
    if (typeof referencia !== 'string') {
      return false;
    }
    return REGEX_REFERENCIA_CITA.test(referencia);
  }

  /**
   * Extrae todas las secuencias de cifras de un texto mediante match() y regex global.
   */
  function extraerCifras(texto) {
    if (typeof texto !== 'string') {
      return [];
    }
    return texto.match(/[0-9]+/g) || [];
  }

  /**
   * Separa etiquetas por comas con split() y regex, aplica trim() y descarta vacías.
   */
  function separarEtiquetas(texto) {
    if (typeof texto !== 'string') {
      return [];
    }
    return texto
      .split(/,/)
      .map(function (etiqueta) {
        return etiqueta.trim();
      })
      .filter(function (etiqueta) {
        return etiqueta.length > 0;
      });
  }

  return {
    normalizarEspacios: normalizarEspacios,
    validarNombreCompleto: validarNombreCompleto,
    validarUsuario: validarUsuario,
    validarContrasena: validarContrasena,
    validarTelefono: validarTelefono,
    validarCodigoServicio: validarCodigoServicio,
    validarReferenciaCita: validarReferenciaCita,
    extraerCifras: extraerCifras,
    separarEtiquetas: separarEtiquetas
  };
});
