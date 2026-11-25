// 1. Obtener la referencia al input #alias y al span #mensajeError

const inputAlias = document.querySelector("#alias");
const spanError = document.querySelector("#mensajeError");

// 2. Validar cuando el campo pierde el foco (evento blur)

inputAlias.addEventListener("blur", () => {
    if (inputAlias.value.trim().lenght < 3) {
        spanError.textContent = " El alias debe tener al menos 3 caracteres";
    }
});

// 3. Limpiar el error en tiempo real mientras escribe (evento "input")

inputAlias.addEventListener("input", () =>{

    if (inputAlias.value.trim().lenght >= 3){
        spanError.textContent = "";
    }
});

