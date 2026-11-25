// 1. Expresión regular que valida DNI (8 dígitos + 1 mayúscula) O NIE (X/Y/Z + 7 dígitos + 1 mayúscula)
const regexIdentificador = /^([0-9]{8}[A-Z]|[XYZ][0-9]{7}[A-Z])$/;


// 2 y 3. Comprobar las 4 cadenas con .test() y mostrar el resultado booleano en consola
console.log(regexIdentificador.test("12345678Z")); // true  (DNI válido)
console.log(regexIdentificador.test("X1234567L")); // true  (NIE válido)
console.log(regexIdentificador.test("1234567Z"));  // false (DNI con solo 7 dígitos)
console.log(regexIdentificador.test("A1234567L")); // false (NIE que no empieza por X, Y o Z)