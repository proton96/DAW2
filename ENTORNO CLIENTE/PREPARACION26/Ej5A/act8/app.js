const formulario = document.querySelector("#perfilUsuario");


//1. Escuchar el evento "submit" en #perfilUsuario y prevenir el envio nativo

formulario.addEventListener("submit", (event) => {

    event.preventDefault();

    //2. Instanciar un objeto FormData a partir del formulario
    const datos = new FormData(formulario);

    //3. Extraer el valor del campo  "alias" usando .get() y mostrarlo por consola
    console.log (datos.get("alias"));

    //4. Añadir manualmente un nuevo par clave-valor al FormData
    datos.append("fechaRegistro" , "2026-11-24");

    //5. Recorrer todas las entradas con for ... of sobre entries()
    for ( const [clave , valor ] of datos.entries()) {
        console.log (`${clave} => ${valor}`);
    }

});