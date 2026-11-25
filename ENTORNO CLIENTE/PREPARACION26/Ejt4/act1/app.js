// 1. Seleccionamos el <span>
const span = document.querySelector("span");

//2. Subimos dos niveles (span -> div -> section) usando solo navegacion entre nodos
const section = span.parentElement.parentElement;

//3. Mostramos el id de <section> por consola.

console.log(section.id);

