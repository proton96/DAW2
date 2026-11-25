const formulario= document.querySelector("#registroEdad");
const edad = document.querySelector("#edad");
const errorEdad = document.querySelector("#errorEdad");


//1. Escuchar el evento "submit" del formulario y cancelar la accion nativa

formulario.addEventListener("submit", (event) =>{

    event.preventDefault();

    //2. Comprobar mediante el objeto edad.validity cual es el fallo concreto

    if(edad.validity.valueMissing) {
        errorEdad.textContent = "El campo de edad es obligatorio";
} else if (edad.validity.rangeUnderflow) {
    errorEdad.textContent = "La edad minima permitida es 16 años";
} else if (edad.validity.rangeOverflow) {
    errorEdad.textContent = "La edad maxima permitida es 65 años";
}

//3. Si el campo es completamente valido, limpiar el error y mostrar exito por consola

if(edad.validity.valid){
    errorEdad.textContent = "";
    console.log("Edad validada con exito");
}

})