const comentario = "Me gusta <b>mucho</b> la clase";


//1. Insertar como texto puro sin interpretar etiquetas

const parrafoSeguro = document.querySelector("#seguro");
parrafoSeguro.textContent = comentario;


//2. Insertar interpretando la etiqueta <b> en negrita

const divAviso = document.querySelector("#aviso");
divAviso.innerHTML =comentario;
