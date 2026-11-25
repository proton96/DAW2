const formulario = document.querySelector("#registro");
const inputCorreo = document.querySelector("#correo");

//1. Interceptar el evento "submit" y cancelar el comportamiento nativo

formulario.addEventListener("submit", (event) =>{
    event.preventDefault();

    //2. Comprobar de forma sileciosa si #correo cumple las reglas (type="email" y required)
    if (!inputCorreo.checkValidity()){
        //3. Si NO es valido, forzar el bocadillo de error nativo del navegador
        inputCorreo.reportValidity();
        return;
    }

    //4. si es valido, mostrar mensaje por consola
    console.log("Correo verificado correctamente");
});