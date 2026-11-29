'use strict';

const assert = require('node:assert/strict');
const {
  normalizarEspacios,
  validarNombreCompleto,
  validarUsuario,
  validarContrasena,
  validarTelefono,
  validarCodigoServicio,
  validarReferenciaCita,
  extraerCifras,
  separarEtiquetas
} = require('./js/validadores.js');

const resultados = [];

function ejecutarPrueba(nombre, fn) {
  fn();
  resultados.push(nombre);
}

// 1. Nombre y normalización
ejecutarPrueba('Normalización de espacios exteriores e interiores', () => {
  assert.equal(normalizarEspacios(' Ana López '), 'Ana López');
  assert.equal(normalizarEspacios('  Ana   María   López  '), 'Ana María López');
  assert.equal(normalizarEspacios('   '), '');
});

ejecutarPrueba('Validación de nombre completo (incluye tildes, ñ, ü y límites 4..50)', () => {
  assert.equal(validarNombreCompleto(' Ana López '), true);
  assert.equal(validarNombreCompleto(' Ana López '), true);
  assert.equal(validarNombreCompleto('Raúl Núñez Güell'), true);
  assert.equal(validarNombreCompleto('Juan'), true); // 4 caracteres (límite inferior)
  assert.equal(validarNombreCompleto('Ana'), false); // 3 caracteres (por debajo)
  assert.equal(validarNombreCompleto('a'.repeat(50)), true); // 50 caracteres (límite superior)
  assert.equal(validarNombreCompleto('a'.repeat(51)), false); // 51 caracteres (por encima)
  assert.equal(validarNombreCompleto('Ana2 López'), false);
  assert.equal(validarNombreCompleto('Ana-López'), false);
  assert.equal(validarNombreCompleto("Ana'O"), false);
});

// 2. Usuario y contraseña (con repetición doble para descartar estado con bandera g)
ejecutarPrueba('Validación de usuario (5..20, empieza por letra ASCII, repetido dos veces)', () => {
  const casos = [
    ['ana77', true],
    ['7ana7', false],
    ['ana_7', false],
    ['ana 7', false],
    ['aná77', false],
    ['a123', false], // 4 caracteres
    ['a1234', true], // 5 caracteres
    ['A' + 'b1'.repeat(9) + 'c', true], // 20 caracteres
    ['A' + 'b1'.repeat(10), false] // 21 caracteres
  ];

  for (const [entrada, esperado] of casos) {
    assert.equal(validarUsuario(entrada), esperado, `Primera pasada usuario: ${entrada}`);
    assert.equal(validarUsuario(entrada), esperado, `Segunda pasada usuario: ${entrada}`);
  }
});

ejecutarPrueba('Validación de contraseña (8..16, sin trim ni normalización, repetido dos veces)', () => {
  const casos = [
    ['Clave_12', true],
    ['1Clave_2', false],
    ['Clave-12', false],
    [' Clave_12', false],
    ['Clave_12 ', false],
    ['abcdefg', false], // 7 caracteres
    ['abcdefgh', true], // 8 caracteres
    ['A' + 'b_123'.repeat(3), true], // 16 caracteres
    ['A' + 'b_123'.repeat(3) + 'x', false] // 17 caracteres
  ];

  for (const [entrada, esperado] of casos) {
    assert.equal(validarContrasena(entrada), esperado, `Primera pasada contraseña: ${entrada}`);
    assert.equal(validarContrasena(entrada), esperado, `Segunda pasada contraseña: ${entrada}`);
  }
});

// 3. Teléfono y códigos
ejecutarPrueba('Validación de teléfono español (+34 6/7/8/9XX XXX XXX con trim solo en extremos)', () => {
  const casos = [
    ['+34 612 345 678', true],
    ['  +34 712 345 678  ', true],
    ['+34 812 345 678', true],
    ['+34 912 345 678', true],
    ['34 612 345 678', false], // sin +
    ['+34612345678', false], // sin espacios
    ['+34  612 345 678', false], // doble espacio interno
    ['+34 512 345 678', false], // empieza por 5
    ['+34 612 345 6789', false] // cifra de más
  ];

  for (const [entrada, esperado] of casos) {
    assert.equal(validarTelefono(entrada), esperado, `Primera pasada teléfono: ${entrada}`);
    assert.equal(validarTelefono(entrada), esperado, `Segunda pasada teléfono: ${entrada}`);
  }
});

ejecutarPrueba('Validación de código de servicio (DEP-XXX)', () => {
  assert.equal(validarCodigoServicio('DEP-007'), true);
  assert.equal(validarCodigoServicio('DEP-007'), true);
  assert.equal(validarCodigoServicio('dep-007'), false);
  assert.equal(validarCodigoServicio('DEP-07'), false);
  assert.equal(validarCodigoServicio('XDEP-007'), false);
  assert.equal(validarCodigoServicio('DEP-007X'), false);
});

ejecutarPrueba('Validación de referencia de cita (CITA-XXXX o RES-XXXX completos)', () => {
  assert.equal(validarReferenciaCita('CITA-0001'), true);
  assert.equal(validarReferenciaCita('RES-0001'), true);
  assert.equal(validarReferenciaCita('CITA-0001'), true);
  assert.equal(validarReferenciaCita('XCITA-0001'), false);
  assert.equal(validarReferenciaCita('RES-001'), false);
  assert.equal(validarReferenciaCita('RES-0001X'), false);
  assert.equal(validarReferenciaCita('cita-0001'), false);
});

// 4. Métodos de texto
ejecutarPrueba('Extracción global de cifras con match()', () => {
  assert.deepEqual(extraerCifras('Hay 12 clases y 3 pistas'), ['12', '3']);
  assert.deepEqual(extraerCifras('Texto sin cifras'), []);
  assert.deepEqual(extraerCifras(''), []);
});

ejecutarPrueba('Separación y limpieza de etiquetas con split()', () => {
  assert.deepEqual(separarEtiquetas('club, salud, , verano'), ['club', 'salud', 'verano']);
  assert.deepEqual(separarEtiquetas(''), []);
  assert.deepEqual(separarEtiquetas(' ,  ,   , '), []);
  assert.deepEqual(separarEtiquetas('  atletismo , natación  , '), ['atletismo', 'natación']);
});

console.log(`Todas las pruebas automatizadas superadas (${resultados.length}/${resultados.length}):`);
for (const nombre of resultados) {
  console.log(`  [OK] ${nombre}`);
}
