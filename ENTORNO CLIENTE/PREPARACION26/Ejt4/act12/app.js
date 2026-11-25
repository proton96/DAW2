//1. Añadir un unico listener de "click" al contenedor #tienda
const tienda = document.querySelector("#tienda");

tienda.addEventListener("click" , (event) => {

    //2. Comprobar si el click ocurrio en el boton ,btn-comprar o en algo dentro de el 
    const boton = event.target.closest(".btn-comprar");
    // Si se hizo clic fuera de cualquier boton , salimos
    if (!boton) return;

    //3. A partir del boton detectado, subir hasta encontrar su contenedor
    const tarjeta = boton.closest(".tarjeta");

    //4. Leer el data-id de la tarjeta y mostrarlo por consola

    const idProducto = tarjeta.dataset.id;
    console.log(`Comprando producto: ${idProducto}`);

});