// 1. Seleccionar el contenedor padre y añadirle un solo listener de "click"

const lista = document.querySelector("#listaTareas");

lista.addEventListener("click", (event)=> {

    //2a. Mostrar por consola el texto del elemento exacto donde se origino el click
    console.log(event.target.textContent);

    //2b. Comprobar si el elemento pulsado tiene la clase "btn-borrar"
    if (event.target.classList.contains("btn-borrar")) {
    
    //2c. Si es asi, mostrar el mensaje por consola
    console.log("Borrando tarea...");

    }

});