//1. Expresion regular  mediante NOTACION LITERAL buscando "admin" ignorando mayusculas o minusculas

const regexAdmin = /admin/i;

//2. Expresion regular mediante el CONSTRUCTOR new RegExp a partir de una variable

const palabraBuscada = "clave";
const regexDinamica = new RegExp(palabraBuscada, "i");


//3. Declarar la variable de texto de prueba

const textoPrueba = "El ADMIN ha iniciado sesion";

//4. Comprobar coincidencia con .test() y mostrar el booleano por consola

const resultado = regexAdmin.test(textoPrueba);
console.log(resultado);


