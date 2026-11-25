// Seleccionamos el boton

const boton = document.querySelector("button");

//1. Comprobar si el boton tiene la clase "activo"

if (boton.classList.contains("activo")) {
    //2. Si la tiene, quitar "activo" y añadir "inactivo"
    boton.classList.remove("activo");
    boton.classList.add("inactivo");
}

// 3. Alternar la clase "resultado" y guardar el booleano que devuelve toggle() y mostramos el valor booleano por pantalla
const estaResaltado = boton.classList.toggle("resaltado");
console.log(estaResaltado);


