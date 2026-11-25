//1. Crear una expresion para una matricula española

const Matricula = /^\d{4}[- ]?[A-Z]{3}$/;

// 2 y 3 Comprobar las 4 mediante .test y mostrar en consola

console.log(regexMatricula.test("1234-BCD"));
console.log(regexMatricula.test("1234 BCD"));
console.log(regexMatricula.test("1234BCD"));
console.log(regexMatricula.test("123BCD"));