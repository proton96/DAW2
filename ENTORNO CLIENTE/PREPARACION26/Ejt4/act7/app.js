//Seleccionamos el contenedor y el parrafo existente que usaremos de referencia

const contenedor = document.querySelector("#notificaciones");
const parrafoPrevio = document.querySelector("#notificaciones .mensaje");

//1. Crear un nuevo elemento <div> en memoria.

const alerta = document.createElement("div");

//2. Asignarle la clase "alerta-urgente" y el texto "Peligro de examen!"

alerta.classList.add("alerta-urgente");
alerta.textContent = "Peligro de examen!";

//3. Insertarlo en #notificaciones ANTES del <p class="mensaje"> existente

contenedor.prepend(alerta);

//4. Eliminar el <p class="mensaje"> original del DOM
parrafoPrevio.remove();

