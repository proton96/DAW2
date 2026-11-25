const boton = document.querySelector("#btnAceptar");

//1. Crear una funcion nombrada que muestre por consola "Condiciones aceptadas"
    function confirmarAccion(){
        console.log("Condiciones aceptadas");

    }

    //2. Registrarla para que se ejecute una UNICA VEZ automaticamente
    boton.addEventListener("click", confirmarAccion, {once: true});

    //3. Como registrarla de forma normal y luego desvincularla manualmente:

    boton.addEventListener("click", confirmarAccion);
    boton.removeEventListener("click", confirmarAccion);


    