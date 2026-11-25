// Seleccionamos el formulario y campo de texto

const formulario = document.querySelector("#formularioRegistro");
const inputNombre = document.querySelector("#nombre");


//1. Escuchar el evento "submit" en el <form> (nunca en el boton)
formulario.addEventListener("submit", (event) => {

    //2. Cancelamos el pordefecto para que no vaya a recargar o a /guardar
    event.preventDefault();

    //3. Obtener el valor limpio de espacios en los extremos con .trim()
    const valorNombre = inputNombre.value.trim();

    //4. Comprobamos si esta vacio
    if (valorNombre === "") {
        console.log ("El nombre es obligatorio.");
        return;
    }
    // Si ya llega hasta aqui es que tiene contenido valido
    console.log("Formulario listo para procesar");


});