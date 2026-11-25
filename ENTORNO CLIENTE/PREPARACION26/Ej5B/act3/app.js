

//1. Expresion regular que nos pide
const regexPin = /^[0-9]{4}$/;

//2. Comprobar las dos cadenas mediante .test

const pruebaValida = regexPin.test("1234");
const pruebaInvalida = regexPin.test("a1234b");


//3. Mostrar por consola ambos resultados booleanos

console.log (pruebaValida);
console.log (pruebaInvalida);