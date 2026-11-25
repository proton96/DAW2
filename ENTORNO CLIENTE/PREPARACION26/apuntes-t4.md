## PUNTO1. Arbol de nodos : Padre , hijo , hermano y descendiente 

Cuando un navegador carga el HTML, crea en memoria un arbol jerarquico. Es para moverte por el o entender sus relaciones , veamoslo:

-. Padre: paramentElement/paramentNode el nodo que contiene directamente a otro . Ejemplo: main es padre de h1 y p. 

-. Hijo: children/childNodes el nodo contenido directamente. Ojo para el examen : 
    - children : devuelve solo elementros HTML
    - childNodes: devuelve todos los nodos , incluyendo saltos de linea y espacios en blanco como nodos de texto.

-. Hermano: nextElementSibling/previousElementsSibling , nodos que comparten exactamente el mismo padre directo. Ejemplo : h1 y p dentro del mismo main. 

-. Descendiente: cualquier nodo contenido en varios niveles hacia abajo. Ejemplo: strong dentro de un p es hijo de p pero descendiente de main.

### Preguntas cortas de comprobación

1. caja.childNodes.length da mas de 2 (en este caso 5), porque childNodes cuenta los saltos de linea \n y los espacios de indentacion que hay entre main,h1 y p como si fueran nodos de texto invisibles #text. En cambio children los ignora y devuelve solo 2 etiquetas.
2.Pues basicamente que es su descendiente, porque es su nieto ya que va dos niveles por debajo esta dentro de p .
3.Usando la propiedad nextElementSibling , seria h1.nextElementSibling, si lo usaramos sin el h1. , nos devolveria el salto de linea que hay entre ambos.

EJERCICIO PRACTICO EN CARPETA act1, las preguntas son:
* Seleccionar el `span`.
* A partir de esa variable del `span` (usando únicamente navegación entre nodos, sin volver a usar `document.querySelector`), obtén una referencia al elemento `<section>` y muestra su `id` por consola.</section>
------------------------------------------------------

## PUNTO2. querySelector , queryselectorAll y getElementById

Son basicamente las 3 herramientas esenciales para obtener referencias a elementos del DOM. Vamos a verlas: 

- document.getElementById("miId"):
  - Busca por identificador unico
  - Se tiene que pasar el nombre sin almohadilla porque si no te devuelve null.
- document.querySelector("selectorCSS"):
  - Devuelve la primera coincidencia que cumpla la regla CSS, por ejemplo su id , la .clase , div > p , una data action..
- document.querySelectorAll("selectorCSS"):
  - devuelve una coleccion NodeList con todos los elementos coincidentes.
    - Nunca devuelve null , no es un array.
  
### Preguntas cortas de comprobación

1. Si ejecutas `document.querySelectorAll(".no-existe")`, ¿qué valor devuelve la llamada: `null`, `undefined` o una `NodeList` vacía?
   - Devuelve una NodeList vacia.

2. Si tienes guardada una lista en `const items = document.querySelectorAll("li");` y después insertas un nuevo `<>` en la página con JavaScript, ¿cambiará el valor de `items.length`? ¿Por qué?
   
    - No, porque es estatica y no se actualiza sola

3. ¿Cuál es el error en esta línea de código: `const boton = document.getElementById("#enviar");`?
   - La almohadilla , debe ir sin almohadilla.
  

EJERCICIO PRACTICO EN act2

-----------------------------------------------------

## PUNTO3. Diferencia entre textContent e innerHTML.

Ambas propiedades permiten leer o modificar el contenido interno de un nodo, pero se comportan de forma radicalmente distinta:

 - textContent: 
   - Trata cualquier valor estrictamente como texto plano.
   - Si introduces etiquetas (Ejemplo: elemento.textContent = "<strong>Hola</strong>"), no se interpretan los simbolos <>, y se escapany se muestran en pantalla tal cual.
   - es mas rapido y seguro, es la opcion recomendada para volcar datos escritos por el usuario o procedentes de entradas externas, ya que previene ataques de inyeccion de codigo (XSS)
   - Comportamiento a recordar: al asignar un nuevo textContent, se eliminan todos los nodos hijos previos que tuviera el elemento

- innerHTML:
  - Devuelve o interpreta el contenido como codigo HTML
  - El navegador analiza la cadena de texto y genera los nodos correspondientes en el arbol DOM.
  - Si introduces datos por usuario con innerHTML , un atacante podria colar scrips y atributos maliciosos. 
  - Si haces contenedor.innerHTML += "<div>nuevo</div>", estas serializando y volviendo a parsear todo el interior. Se destruyen y pierden todos los listeners de eventos que tenian los elementos ya existentes dentro del contenedor.


### Preguntas cortas de comprobación

1. Si un usuario escribe <script>alert('hack')</script>,en un formulario y tú lo vuelcas en la página usando `textContent` ¿se ejecutará el script o qué se mostrará en pantalla?
   mostrara en pantalla solo el texto incluyendo el texto de codigo tal cual, no ejecutara el script.

2. Si tienes un listado `<ul>` con 5 elementos `<>`, cada uno con su propio evento `click`, ¿qué problema grave ocurrirá con los listeners si añades un sexto elemento usando `lista.innerHTML += "<li>Elemento 6</li>"`?
   
    basicamente te cargas los eventos con el innerHTML cuando seleccionas los li. 


3. Si un elemento `<p>` contiene `Hola <span>Mundo</span>`, ¿qué devuelve `p.textContent` al leerlo?

    devuelve Mundo tal cual sin el texto del codigo porque le estas diciendo que te muestre el texto contenido en la etiqueta p


EJERCICIO PRACTICO EN act3

----------------------------------------------------------

## PUNTO4. classlist: add, remove, toggle y contains

classlist es una propiedad de solo lectura de los elementos que devuelve un objeto DOMTokenList. Proporciona metodos especificos para manipular las clases CSS sin lidiar manualmente con cadenas de texto:

1. elemento.classList.add("nombreClase"):
   - Añade la clase si no existe y si existe no la duplica
2. elemento.classList.remove("nombreClase"):
   - Elimina la clase si esta presente y si no existe no produce error
3. elemento.classList.toggle("nombreClase"):
   - Si la clase existe, la quita y si no existe la añade
   - Toggle siempre devuelve un valor booleano te devuelve true si la clase es añadida y false si ha sido eliminada. Esto es util para actualizar textos o atributos accesibles en funcion del estado.
4. elemento.classList.contains("nombreClase"):
   - Comprueba si el elemento tiene la clase indicada, y te devuelve true o false

OJO!! , las clases van sin .nombreClase.

### Preguntas cortas de comprobación

1. ¿Cuál es el error en esta instrucción: `tarjeta.classList.add(".activo");`?
   
   El punto en el nombre de la clase que quieres añadir. No se pone punto.
2. Si un elemento tiene la clase `visible` y ejecutas `const resultado = elemento.classList.toggle("visible");`, ¿qué valor tendrá la variable `resultado`: `true` o `false`?
   true , porque existe y la elimina.

3. Para consultar si un elemento tiene asignada la clase `oculto` antes de realizar una acción, ¿qué método de `classList` debes emplear?
   
   Como es solo para consultar utilizaremos contains y nos dira si existe o no con true o false


EJERCICIO PRACTICO en act4

-------------------------------------------------------------

## Punto5y6 Propiedades frente a atributos y el uso de dataset

A) Atributos frente a propiedades

- Atributos (getAttribute / setAttribute / removeAttribute):
  - Pertenecen al marcado HTML inicial
  - Trabajan siempre con valores de tipo string
  - En HTML la simple presencia del atributo activa su comportamiento, si haces boton.setAttribute("disabled", "false"), el boton queda deshabilitado igualmente porque el atributo disabled sigue existiendo en la etiqueta. Para quitarlo con atributos debes hacer boton.removeAttribute("disabled").
- Propiedades del objeto DOM (elemento.disabled , elemento.id , elemento.value):
  - Representan el estado dinamico actual en memoria de JavaScript.
  - Manejan sus tipos de datos nativos (booleanos autenticos, numeros, etc)
  - Para cambiar el estado de un campo o boton, es mucho mas directo, limpio y seguro usar la propiedad: boton.disabled = false; o elemento.hidden = true;
  
B) dataset (atributos data-*)

- Cualquier atributo HTML que comience por data- (por ejemplo, data-id="43" , data-rol-usuario="admin") se mapea automaticamente en la propiedad elemento.dataset.
- Regla CamelCase: si el atributo en HTML tiene guiones (kebab-case), en JavaScript se accede en formato camelCase:
  - data-id : elemento.dataset.id
  - data-tipo-producto: elemento.dataset.tipoProducto
  - Dataset siempre guarda y devuelve cadenas de texto (string). Si tienes data-precio="25", typeof elemento.dataset.precio es "string". Si vas a operar matematicamente con el, debes convertirlo explicitamente en Number() o parseInt().
  
### Preguntas cortas de comprobación

1. Si ejecutas `campo.setAttribute("disabled", "false");`, ¿estará el campo habilitado o deshabilitado para el usuario? ¿Por qué?
   
    Estara desabilitado porque el atributo disabled sigue existiendo en la etiqueta. Para quitarlo hay que usar removeAttribute

2. Si un elemento HTML tiene el atributo `data-total-ventas="500"`, ¿cómo accedes a ese valor en JavaScript usando `dataset` y de qué tipo de dato será el resultado obtenido?
   
    Pues seria en formato CamelCase y seria asi: elemento.dataset.totalVentas. Y el tipo de resultado obtenido seria string. Para cambiarlo tendriamos que utilizar Number() o parseInt().


3. ¿Cuál es la forma más directa y recomendada en JavaScript para volver a habilitar un botón previamente deshabilitado sin manipular atributos de texto?
   
   pues seria con elemento.hidden = true;


EJERCICIO PRACTICO EN act5/6

-----------------------------------------------------------------------------------------------------

## Punto7. Manipulacion del DOM: createElement, append , prepend y remove

Para añadir o eliminar nodos de forma segura sin destruir listeners existentes (a diferencia de con innerHTML) se usa la API de nodos del DOM:

1. document.createElement("etiqueta"):
   - Crea un elemento HTML en memoria, desconectado del documento hasta que lo insertes. 
2. padre.append(hijo1,hijo2,..."texto"):
   - Inserta uno o varios nodos (o texto directo) al final de la lista de hijos del elemento padre.
   - La diferencia con appendChild es que append permite pasar multiples argumentos y mezclar nodos con texto plano. appendChild solo admite un unico nodo a la vez y no admite cadenas de texto directo.
3. padre.prepend (hijo1,..):
   - Inserta uno o varios nodos al principio (como primer hijo) del elemento padre
4. elemento.remove():
   - Elimina directamente el nodo del arbol DOM. Es el metodo moderno y directo (reemplaza al antiguo y mas engorroso).

### Preguntas cortas de comprobación

1. Si creas un nodo con `const parrafo = document.createElement("p");` y le asignas texto, ¿se verá inmediatamente en la página web? ¿Por qué?
   
    No , porque no se vera hasta que sea insertado, ahora mismo estara solo creado en memoria.

2. ¿Qué diferencia práctica hay entre usar `contenedor.append(nuevoElemento)` y `contenedor.prepend(nuevoElemento)`?
   
    Que append inserta al final de la lista de hijos del elemento padre y prepend al principio.

3. Si quieres eliminar un botón , ¿qué llamada directa de la API moderna de DOM te permite borrarlo sin necesidad de buscar a su elemento padre?
   
   button.remove(btnEliminar); .


   EL EJERCICIO PRACTICO ESTA EN act7.

   ------------------------------------------------------------------------------------------

   ## PUNTO8. addEventListener

   addEventListener es el estandar para registrar manejadores de eventos sin sobrescribir otros listeners previos:

   1. Sintaxis basica
   - elemento.addEventListener("tipoEvento", funcionManejadora, opciones);
   - El nombre del evento:
     - Va sin prefijo on. Se escribe "click", "keydown", "input", "submit"(nunca "onclick" ni "onsubmit" dentro de addEventListener)
     - Debes pasar la referencia de la funcion, es decir, sin parentesis:
         - EJEMPLO: boton.addEventListener("click", saludar);
     - Si poner parentesis la funcion se ejecuta inmediatamente al cargar el script y registra como listener es lo que retorne esa funcion.
     - Para pasar parametros , necesitas pasar argumentos a tu funcion envolviendola en una funcion flecha:
       - EJEMPLO: boton.addEventListener("click" () => saludar("Carlos"));
  ### Preguntas cortas de comprobación

1. ¿Cuál es la consecuencia de escribir `boton.addEventListener("click", calcularTotal());` en lugar de `boton.addEventListener("click", calcularTotal);`?
   
Pues basicamente pasara los parametros de esa funcion osea lo que retorne, porque se ejecuta directamente. Si la pones sin parentesis realizara el evento listener correctamente.

2. Si deseas escuchar el evento de pulsación de un botón en `addEventListener`, ¿debes poner `"click"` u `"onclick"`?
   
Debes poner click.

3. ¿Cómo registras una función `procesar(id)` para que se ejecute al hacer clic pasando el argumento `105` sin que se ejecute sola al cargar la página?
   
   Realizando un evento listener con los parametros establecidos con funcion flecha : boton.addEventListener("click", () => procesar("id=105"));


ACTIVIDAD PRACTICA EN act8.


----------------------------------------------------------------------------------------

## PUNTO9y10. event.target frente a event.currentTarget, y las fases del evento (Captura, Destino y Burbujeo)

A) Las 3 fases del camino del evento.
Cuando ocurre una interaccion (por ejemplo, un click en un span dentro de un evento que esta en un div):

   - Fase de captura ( capturing ): El evento desciende desde la raiz (window, document, html ,..) hacia abajo hasta llegar al elemento exacto donde se hizo clic.Por defecto, los listeners no escuchan en esta fase a menos que se indique explicitamente ({capture: true}).
   - Fase de destino (target): El evento alcanza el elemento concreto donde se origino la interaccion.
   - Fase de burbujeo (bubbling): El evento "sube como una burbuja" desde el elemento pulsado hacia sus ancestros (span -> button -> div -> body ...) Esta es la fase donde se ejecutan los listeners por defecto.
B) event.target vs event.currentTarget
Cuando un manejador se dispara al recibir un evento:
   - event.target, es el elemento originario, el punto exacto donde se produjo el evento (por ejemplo, el icono <span> o <strong> que pincho el raton).
   - event.currentTarget, es el elemento dueño del listener, es decir, el elemento que tiene asignado addEventListener que se esta ejecutando en ese instante.
   - si haces clic en un texto en negrita dentro de un boton que tiene el listener:
     - event.target sera el <b> o <span>.
     - event.currentTarget sera el <button> (coincide con el valor de this en funciones tradicionales).


### Preguntas cortas de comprobación

1. ¿En qué orden se suceden las 3 fases del camino de un evento en el DOM?
   
Capturing (evento va desde raiz hasta llegar a elemento exacto), target (Se alcanza el elemento de interaccion) , bubbling (el elemento  sube como una burbuja desde el elemento pulsado hasta sus ancestros y se ejecutan los listeners por defecto).


2. Si tienes un listener en un contenedor `<section>` y el usuario hace clic sobre un enlace `<a>` dentro de esa sección, ¿qué valor tendrá `event.target` y cuál `event.currentTarget`?
event.target = <a> y event.currentTarget = <button>


3. ¿Por qué `addEventListener("click", manejador)` escucha por defecto durante la fase de burbujeo y qué habría que añadirle como tercer parámetro si quisiéramos que escuche en la fase de captura?
   
Basicamente porque tiene el valor false por defecto, si queremos que se dispare mientras llega a destino tenemos que añadirle un valor booleano true. por ejemplo :
elemento.addEventListener("click", manejador, true);


ACTIVIDAD PRACTICA EN act9-10 .


----------------------------------------------------------------------------------------------------------------------------------------------

## Punto11. preventDefault, stopPropagation, y return false

Son los mecanismos para alterar el comportamiento habitual de los eventos en el navegador:

1. event.preventDefault():
   - Cancela la accion predeterminada del navegador asociada al evento (ejemplo: evita que un formulario se envie y recargue la pagina en submit , o que un enlace <a> navegue a otra URL o salte al # en click).
   - preventDefault() NO detiene la propagacion ni el burbujeo. El evento sigue subiendo a los padres, unicamente se cancela la accion nativa del navegador.
2. event.stopPropagation():
   - Detiene el viaje del evento a traves del arbol DOM (frena el burbujeo hacia los padres o la captura hacia los hijos).
   - stopPropagation() NO cancela la accion predeterminada, si se lo aplicas a un enlace <a> , el padre no se enterara del click, pero el enlace navegara igualmente.
3. return false:
   - En manejadores registrados con addEventListener(), hacer return false no hace absolutamente nada (no cancela la accion predeterminada ni detiene la propagacion), solo tenia efecto en los antiguos atributos HTML (onclick="return false") o en librerias como jQuery. Con el estandar moderno de JScript siempre debes usar event.preventDefault(). 


### Preguntas cortas de comprobación

1. Si llamas a `event.preventDefault()` dentro del evento `submit` de un formulario, ¿se evita que el evento suba por burbujeo hasta el elemento `document`?
   
No , cancela simplemente la accion predeterminada del navegador asociada al evento. Pero no detiene la propagacion ni burbujeo , el evento sigue subiendo a los padres.

2. Si dentro de un `addEventListener("click", ...)` escribes `return false;`, ¿se cancelará la navegación de un enlace? ¿Qué método debes usar obligatoriamente?
   
No, eso se hacia en onclick en atributos antiguos de HTML , debes usar obligatoriamente para estandar moderno event.preventDefault().

3. ¿Qué método emplearías si quieres que al pulsar un botón dentro de una tarjeta no se dispare el evento `click` asignado a toda la tarjeta contenedora?
   
Deberiamos de usar event.stopPropagation(). Asi detienes el viaje del evento click , no se enterara el padre en este caso la tarjeta contenedora.

LA ACTIVIDAD PRACTICA esta en act11.

--------------------------------------------------------------------------------------------------------------------------------------

## PUNTO12. Delegacion de eventos con closest()

A) ¿Porque delegar eventos?
Si tienes una lista con 100 elementos o una tabla con filas dinamicas, crear 100 listeners consume memoria y, ademas , los elementos que añadas despues con JavaScript no tendrian listener. La solucion? , Asignar un unico listener en el contenedor padre y aprovechar el burbujeo para interceptar los clics de cualquier hijo presente o futuro.

B) El problema del clic interno y la solucion con elemento.closest()
Si tienes un boton con un icono dentro:
    - <button class="btn-borrar"><i class"icono">🗑️</i>Borrar</button>:
      - Si el usuario hace click sobre el icono event.target sera el <i>, no el boton.
      - Si haces if (event.target.classList.contains("btn-borrar")), dara false y no funcionara.
      - event.target.closest("selectorCSS"):
        - Busca el elemento coincidente desde event.target hacia arriba en la jerarquia de ancestros.
        - Si el propio event.target coincide, se devuelve a si mismo.
        - Si ninguno coincide devuelve null.

### Preguntas cortas de comprobación

1. ¿Qué dos ventajas clave aporta la **delegación de eventos** frente a colocar un `addEventListener` en cada elemento hijo individual?
   
   Principalmente el uso de memoria que se reduce drasticamente ya que solo hacemos un eventListener en el padre y desde hay cogemos las interacciones con los hijos.

2. Si dentro de un `<button class= "guardar"><span class="icono">icono</span>Guardar</button>` el usuario pulsa exactamente sobre el `<span>`, ¿qué devuelve `event.target` y qué devuelve `event.target.closest(".guardar")`?
   
    Si pulsa sobre el span le devuelve event.target el icono y como coincide event.target.closest(), devolvera el icono tambien.

3. ¿Qué valor devuelve `elemento.closest(".selector")` si no encuentra ningún ancestro (ni el propio elemento) que cumpla el selector CSS?</span>
   
Si ninguno coincide devolvera null.


ACTIVIDAD PRACTICA EN act12.

------------------------------------------------------------------------------------------------------------------------------------


## PUNTO13. Opciones de listeners {once: true} y removeEventListener

A) La opcion {once: true}
   - Cuando queremos que un evento se dispare una unica vez y luego se destruya automaticamente pasamos como tercer argumento el objeto de opciones.
   - Tras ejecutarse por primera vez, el navegador retira el listener por si solo de forma limpia, sin necesidad de invocar nada mas.

B) removeEventListener y la gran trampa de las funciones anonimas
   - Para retirar manualmente un listener se usa : elemento.removeEventListener(tipo, funcion, opciones);
   - Para que removeEventListener funcione, necesita exactamente la misma referencia de funcion en memoria:
   - function saludar() { console.log("Hola"); } boton.addEventListener("click", saludar); boton.removeEventListener("click", saludar); // ¡Funciona perfectamente!


### Preguntas cortas de comprobación

1. ¿Qué ocurre con el listener si le pasamos `{ once: true }` en el tercer parámetro tras hacer clic por primera vez[6]?
   
    Pues que retira el listener el navegador por si solo sin necesidad de invocar nada mas.

2. ¿Por qué el siguiente código no consigue eliminar el listener al ejecutarse: `elemento.addEventListener("click", () =&gt; alert("Aviso"));` `elemento.removeEventListener("click", () =&gt; alert("Aviso"));`[6][7]?
   Porque eso no funciona tienes que meterle tambien la funcion. 

3. ¿Qué tres datos deben coincidir exactamente para que `removeEventListener` consiga retirar un listener registrado previamente[6]?
   Pues tiene que ser (tipo , funcion , opciones).


ACTIVIDAD PRACTICA EN act13

--------------------------------------------------------------------------------------------------------------------------
