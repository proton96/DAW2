
// 1. Seleccionar el primer elemento que tenga ambas clases a la vez ("noticia y notica especia")

const noticiaEspecial = document.querySelector("#articulos .noticia.especial");
console.log("Noticia especial:", noticiaEspecial.textContent);

//2. Seleccionar todas las noticias normales dentro de #articulos y mostrar su texto
const todasLasNoticias = document.querySelectorAll("#articulos .noticia");

todasLasNoticias.forEach((noticia) => {
    console.log(noticia.textContent)
});

//fijate que utilizamos un forEach para seleccionar las noticias y dentro el console log para mostrarlas
