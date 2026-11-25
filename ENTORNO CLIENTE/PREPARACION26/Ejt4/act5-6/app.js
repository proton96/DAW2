const articulo = document.querySelector("#producto");

//1. Hacemos visible el elemento cambiando su propiedad booleana directa

articulo.hidden = false;

//2. Obtenemos el precio desde dataset, convertirlo a numero y sumarle 5 euros
const precioTotal = Number(articulo.dataset.precio) + 5;
console.log(precioTotal);

//3. Asignamos aria-label extrayendo el "99" desde data-id-articulo (en camelCase)
articulo.setAttribute("aria-label", `Producto ${articulo.dataset.idArticulo}`);

