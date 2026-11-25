// Seleccionamos el boton del DOM

const boton = document.querySelector("#btnContador");

//1. Declarar una variable numerica "contador" inicializada en 0 (se usa let porque va a cambiar)

let contador = 0;

//2. Crear una funcion nombrada "incrementar" que sume 1 y actualice el texto del boton.

function incrementar() {
    contador++;
    boton.textContent = `Pulsaciones : ${contador}`;
}

//3. Asociar la funcion al evento "click" pasando su REFERENCIA (sin parentesis)
boton.addEventListener("click", incrementar);


/*Comparativa: Forma moderna vs. Forma antigua
Ambas líneas hacen exactamente lo mismo, pero fíjate en la diferencia de comodidad:

Forma moderna (Template Literals con `):

JavaScript
boton.textContent = `Pulsaciones: ${contador}`;
(Se lee de corrido, como una frase normal).

Forma antigua (Concatenación con +):

JavaScript
boton.textContent = "Pulsaciones: " + contador;
(Aquí tienes que cerrar comillas, poner un + y acordarte de dejar un espacio antes de cerrar las comillas para que no salga "Pulsaciones:1" todo pegado).

Cuando tienes que mezclar varias variables en una misma frase (por ejemplo: `El usuario ${nombre} tiene ${puntos} puntos`), usar `...` con ${} evita muchos errores de espacios y comillas. */