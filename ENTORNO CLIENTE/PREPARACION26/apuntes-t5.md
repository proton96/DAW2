# TEMA 5A
## PUNTO 1. Acceso al formulario y sus elementos

En HTML y JavaScript, la estructura de un formulario define como se organizan y envian los datos:

1. id frente a name:
   - id: identifica al elemento de forma unica en el documento. Se usa para asociarlo con su <label for="elId"> y para manipularlo puntualmente en el DOM.
   - name: es la clave de los datos que se enviaran al servidor o que empaquetara FormData.
   - Nunca uses nombres reservados que colisionen con los metodos propios del formulario. (Ej, poner name="submit" a un boton o name="reset" a un campo sobrescribe form.submit() en JavaScript y rompe el formulario).

2. Acceso a los controles:
   - Aunque podemos usar document.querySelector("myForm"), los formularios disponen de la coleccion estandar form.elements.
   - const form = document.querySelector("#registro"); // Acceso por el atributo 'name': const campoCorreo = form.elements.namedItem("correo"); // o directamente: form.elements["correo"].
   - Si varios elementos comparten el mismo name, el form.elements no devuelve solo un nodo si no una coleccion (RadioNodeList).

### Preguntas cortas de comprobación

1. ¿Cuál es la diferencia de función entre el atributo `id` y el atributo `name` en un campo de formulario?

    pues que el id es un codigo identificador del nodo y name es mas bien la clave de los datos que va al servidor o que empaquetara FormData

2. ¿Por qué se considera una mala práctica ponerle a un botón de envío `

    porque sobrescribira form.submit() y rompera el formulario.

3. Si tienes tres botones de radio que comparten `name="turno"`, ¿qué te devuelve `form.elements.namedItem("turno")`: un solo elemento HTML o una colección?

    Te devuelve una coleccion (RadioNodeList).

    ACTIVIDAD PRACTICA en act1.

    ---------------------------------------------------------------------------------------------------

    ## PUNTO 2. Propiedaddes de valor y tipo .value , .valueAsNumber , .checked y <select>

    Una de las fuentes de fallos mas habituales en los examenes de cliente es asumir que un campo numerico devuelve un numero o leer mal un checkbox:
  
  1. .value:
   - Devuelve siempre una cadena de texto string , sin importar si el input es de tipo text, number , date o range.
   - Si sumas campoNumero.value + 5 , hara una concatenacion de cadenas "10" + 5 = "105".
   - Siempre es conveniente aplicar .trim() a las cadenas de texto (input.value.trim()), para limpiar espacios accidentales en los extremos.
  2. .valueAsNumber:
   - Esta disponible en inputs numericos (type="number", type="range").
   - Devuelve directamente un valor numerico (number)
   - Si el campo esta vacio o contiene un valor no valido, devuelve NaN.
  3. .checked:
   - En controles booleanos (<input type= "checkbox"> y <input type= "radio"> ), nunca debes leer  .value para saber si esta marcado.
   - Debes consultar la propiedad booleana campo.checked, que devuelve estrictamente true o false.
  4. El elemento <select>
   - Al consultar select.value obtendras el valor del atributo value del <option> que este seleccionado en ese momento.
   - Si un <option> no tiene atributo value, devolvera su texto visible.
  
  ### Preguntas cortas de comprobación

1. Si un usuario escribe `10` en un `<input id= "cantidad" type= "number">`, ¿qué resultado da en consola `typeof cantidadInput.value` y qué da `typeof cantidadInput.valueAsNumber`?

    Uno dara una cadena de texto string , y el valueNumber dara el numero 10. 

2. ¿Por qué es un error grave en un examen hacer `if (checkboxAcepto.value === true)` para comprobar si un usuario ha marcado una casilla de verificación?
   
    Porque es un control booleano y para poder consultarla debes utilizar .cheked para que te de estrictamente true o false

3. Si un campo `` está completamente vacío, ¿qué valor exacto devuelve su propiedad `valueAsNumber`?

    devuelve NaN.


ACTIVIDAD PRACTICA en act2.

-------------------------------------------------------------------------------------------------------


## PUNTO 3. Eventos clave en formularios: submit, input , change y blur

Saber que evento elegir es una de las preguntas teoricas y practicas fijas de examen:

1. submit:
   - Se escucha en el elemento form, nunca en el boton de envio.
   - es el momento donde se valida todo el formulario en bloque antes de permitir que viaje al servidor.
   - Se detiene con event.preventDefault() si hay errores de validacion.
2. input:
   - Se dispara de forma inmediata y continua cada vez que el valor del control cambia (cada pulsacion de tecla, al borrar,pegar o mover un deslizador range).
   - el uso recomendado es para dar feedback en tiempo real ( ejemplo contar caracteres restantes , medir la fuerza de una contraseña o retirar un mensaje de error nada mas corregir el campo)
3. change:
   - No se dispara con cada tecla. En campos de texto solo se dispara cuando el usuario termina de editar y el control pierde el foco (despues de haber modificado el valor).
   - En controles discretos como select, checkboxes y radios, se dispara inmediatamente al cambiar la opcion o marcar la casilla.
4. blur:
   - Se dispara cuando el control pierde el foco (cuando el usuario sale del campo para ir a otro), independientemente de si modifico el contenido o no.
   - Uso recomendado para validar un campo de forma individual por primera vez sin agobiar al usuario mientras todavia esta escribiendo.


### Preguntas cortas de comprobación

1. Si quieres mostrar un contador de "caracteres restantes" en un textarea que se actualice mientras el usuario escribe, ¿qué evento debes escuchar: `change` o `input`? ¿Por qué?
   
   Un input , porque el change no se dispara con cada tecla y el input es ideal para eso porque continua cada vez que el valor de control cambia

2. ¿Por qué en un examen se considera un error registrar el evento `submit` en el button type = "submit" en lugar de en la etiqueta form?
   Porque basicamente solo se escucha en el elemento form.

3. ¿En qué momento exacto se dispara el evento `change` en un campo input type text?
En controles como select ,chekboxes y radios.

ACTIVIDAD PRACTICA en act3

--------------------------------------------------------------------------------------------------------


## PUNTO 4 y 5. Validacion nativa en HTML5 y comprobacion con JScript (checkValidity, reportValidity y novalidate)

A) Atributos de restriccion nativos en HTML5
Antes de escribir validaciones manuales en JavaScript, se definen las restricciones en el propio HTML:

- required: Exige que el control tenga contenido o que la casilla este marcada.
- type="email"/type="url": Comprueba que la estructura cumpla el formato basico.
- minlength/maxlength: limita el numero de caracteres de un campo de texto 
- min/max/step: Define el rango numerico admisible y sus incrementos.
- pattern: Exige que el texto coincida con una expresion regular

B) El atributo novalidate en form

- Al colocar form novalidate, se le indica al navegador que no muestre sus bocadillos o ventanas emergentes automatica al pulsar enviar.
- novalidate NO anula la API de validacion. Las propiedades (validity, checkvalidity(), etc) siguen funcionando perfectamente en JScript. Se utiliza cuando queremos diseñar nuestra propia interfaz de errores sin que interfieran los bocadillos nativos.

C) Metodos de comprobacion JScript

- control.checkValidity() / form.checkValidity():
  - Devuelve estrictamente true ( si cumple todas las reglas ) o false (si hay algun fallo ).
  - Silencioso , no muestra ningun mensaje en pantalla ni mueve el foco.
- control.reportValidity() / form.reportValidity():
  - Ademas de devolver true o false , le pide al navegador que muestre activamente el bocadillo de error y lleve el foco al primer campo erroneo.


---

### Preguntas cortas de comprobación

1. Si un formulario tiene el atributo `novalidate`, ¿qué ocurre cuando ejecutas `campo.checkValidity()` en JavaScript: da error o devuelve un booleano?
   

    Si tiene ese atributo simplemente le dice al navegador que no muestre ningun bocadillo o ventana emergente , el resto se sigue ejecutando como el campo.checkValidity() , el cual nos va a devolver un valor booleano, true si cumple o false si no cumple.


2. ¿Cuál es la diferencia de comportamiento en pantalla entre ejecutar `campo.checkValidity()` y `campo.reportValidity()`?
   
   La diferencia esta entre que checkValidity() no nos muestra el valor en pantalla ni mueve el foco. Pero el campo.reportValidity(), en cambio le dice al navegador que debe mostrar el primer error y darle foco.
   
3. ¿Por qué el atributo `required` por sí solo en un campo `` puede dejar pasar un nombre que contenga exclusivamente espacios en blanco (`" "`)?

Porque en realidad esos campos en blanco se han completado y lo que exige es que lo completes o marques.


ACTIVIDAD PRACTICA en act4y5

------------------------------------------------------------------------------------------------------------------------------------


## PUNTO 6 Y 7 . El objeto validity (ValidityState) y mensajes de error con setCustomValidity

A) El objeto control.validity (ValidityState)
- Cuando campo.checkValidity() da false , podemos saber con exactitud matematica que regla fallo consultando las propiedades booleanas de campo.Validity:
  
  PROPIEDAD BOOLEANA    |   Cuando vale true                             |   Restriccion HTML asociada

  valueMissing              El campo esta vacio y era oblidatorio           required
  
  typeMismatch              El valor no coincide con la sintaxis tipo       type="email"/ type="url"

  patternMismatch           No cumple la expresion regular exigida          pattern=".."

  tooShort                  Tiene menos caracteres de los exigidos          minlength

  tooLong                   Supera el limite de caracteres                  maxlenght

  rangeUnderflow            El numero/fecha es menor que el minimo          min

  rangeOverflow             El numero/fecha es mayor que el maximo          max

  stepMismatch              No encaja en el salto numerico permitido        step

  customError               Se ha establecido un error manual con JS        setCustomValidity("mensaje")

  valid                     Cumple absolutamente todas las reglas           Todas


  B) control.setCustomValidity("mensaje")

  Permite inyectar un mensaje de error propio en la API nativa de validacion:

    - Si le pasas un texto no vacio:
      - campo.setCustomValidity("La contraseña debe incluir un numero");
        - El campo pasa a considerarse invalido de inmediato:
          - campo.validity.customError ; pasara a ser true
          - checkValidity(); devolvera false.
      - Una vez marcas un campo con setCustomValidity("error") , quedara marcado como invalido para siempre a menos que lo resetees manualmente.
        - Para volver a dejar el campo como valido debes invocarlo pasandole cadena vacia:
          - campo.setCustomValidity("");//Imprescindible para limpiar el error.
  

  ### Preguntas cortas de comprobación

1. Si un usuario deja en blanco un campo que tiene el atributo `required`, ¿qué propiedad de `campo.validity` valdrá `true`: `typeMismatch` o `valueMissing`?
   
    valueMissing. El otro es cuando el valor no coincide con la sintaxis tipo

2. Si ejecutas `campo.setCustomValidity("Formato erróneo");`, el usuario corrige el dato en pantalla y vuelve a enviar el formulario sin tocar tu código JavaScript, ¿por qué el formulario seguirá sin enviarse?
   
    Porque pasa automaticamente a marcarse ese dato como invalido a menos que le pases cadena vacia y lo resetees manualmente.


3. ¿Cómo se limpia exactamente el estado de error de un campo usando `setCustomValidity` cuando el dato introducido ya es válido?
pasandole cadena vacia.



ACTIVIDAD PRACTICA en act6y7

--------------------------------------------------------------------------------------------------------------------------------


## PUNTO 8. ENVIO Y EMPAQUETADO DE DATOS CON FormData

La API FormData permite recopilar automaticamente todas las parejas clave-valor de los controles de un formulario para prepararlas para su envio o inspeccion.

1. INSTACIACION:
   - const datos = newFormData(formulario);
 - Para que un control sea recogido por FormData, debe tener obligatoriamente el atributo name. Si un input solo tiene id , FormData lo ignorara por completo.
 - Tampoco incluye campos deshabilitados (disabled)
2. LECTURA Y MANIPULACION:
   - datos.get("clave"), devuelve el primer valor asociado a esa clave ( o null si no existe)
   - datos.getAll("clave"), devuelve un array con todos los valores asociados a esa clave (imprescindible cuando varios input type o select multiple comparten el mismo nombre)
   - datos.append("clave" , "valor"), añade un nuevo valor sin sobrescribir los que ya existieran para esa clave.
3. RECORRIDO DE DATOS
   - Se puede iterar comodamente con un bucle for ... of usando datos.entries():
 - 
for (const [clave, valor] of datos.entries()) {
  console.log(`${clave}: ${valor}`);
}

    - O convertirlo en un objeto plano de JScript :
    - const objetoDatos = Object.fromEntries(datos.entries());


### Preguntas cortas de comprobación

1. Si un campo de texto tiene `id="telefono"` pero carece del atributo `name`, ¿qué devolverá `new FormData(formulario).get("telefono")`?

nada , basicamente se ignorara, porque tiene que tener obligatoriamente el atributo name.

   
2. Si tienes tres checkboxes que comparten `name="aficiones"` y el usuario marca dos de ellos, ¿qué método de `FormData` debes usar para obtener ambos valores en un array: `.get("aficiones")` o `.getAll("aficiones")`?
   
Debes coger .getAll ya que es el que nos devuelve un array con los valores asociados a esa clave. De echo , .get solo nos da el primer valor que le llegue con esa clave.


3. ¿Cuál es la diferencia entre usar `datos.set("rol", "admin")` y `datos.append("rol", "admin")` si la clave `"rol"` ya existía previamente en el `FormData`?


.append añade un nuevo valor a la clave rol sin sobrescribir , pero .set le asigna una nueva a rol y sustituye la anterior por la nueva.


ACTIVIDAD PRACTICA en act8

---------------------------------------------------------------------------------------------------------


# TEMA 5B

## PUNTO 1 y 2 . Creacion de RegExp, modificadores (flags) y metodos de uso (test vs exec /match)

A) Las dos formas de crear una expresion regular

1. Notacion literal (entre barras /.../):
   - const regex = /abc/i;
   - Es la mas eficiente y recomendada cuando el patron es estatico y se conoce de antemano. Se complia al cargar el script.
2. Constructor new RegExp("patron", "flags"):
   - const regex = new RegExp = ("abc", "i")
   - Se utiliza cuando el patron debe ser dinamico (por ejemplo, si se construye a partir de una variable que introduce el usuario)
   - En el constructor con cadena de texto, la barra invertida es un caracter de escape de JScript, por lo que para escribir un digito \d hay que doblar la barra.

B) Modificadores (flags) principales

    - i (case-insensitive): No distingue entre mayusculas y minusculas.
    - g (global): Busca todas las coincidencias a lo largo de la cadena, no solo la primera.
    - m (multilinea): Hace que ^ y $ coincidan al principio y final de cada linea individual, no solo del texto completo.

C) Metodos de uso: RegExp.test() frente a exec/match

1. regex.test(cadena) El metodo de validacion por excelencia:
   - Pertenece al objeto RegExp.
   - Comprueba si la cadena cumple el patron y devuelve estrictamente un booleano
   - Es el mas rapido y el que siempre debes usar para validar formularios

2. regex.exec(cadena) / cadena.match(regex):
   - Se usan para extraer datos, grupos de captura o saber en que posicion exacta se encontro la coincidencia. Devuelven un array o null.

3. LA GRAN TRAMPA  de examen con la flag g en validaciones:
   - Nunca uses la flag g junto con .test() para validar un campo.
   - Con la flag g , la expresion regular guarda un estado interno con la propiedad lastIndex. Si ejecutas regex.test("texto") dos veces consecutivas con el mismo texto valido, la primera dara true, pero la segunda empezara a buscar donde se quedo y dara false.



### Preguntas cortas de comprobación

1. ¿Cuál es el método nativo de las expresiones regulares que debes usar si únicamente quieres verificar si un valor de formulario es válido o no con un resultado booleano (`true`/`false`)?

    regex.test(cadena); Es el metodo de validacion por excelencia y nos devolvera un valor booleano



2. ¿Por qué es un error grave incluir la flag `g` (global) en una expresión regular que se va a utilizar con `.test()` para validar un campo de entrada?


Por que si valido una entrada con el mismo texto en la primera me dara true pero en la segunda me buscara donde se quedo y dara false.



3. Si creas una expresión regular usando el constructor `new RegExp(...)` para buscar uno o más dígitos numéricos, ¿cómo debes escribir la barra invertida para que no dé error: `"\d+"` o `"\\d+"`?


sera "\\d+".


ACTIVIDAD PRACTICA en act1y2
----------------------------------------------------------------------------------------------------------------------------------

## PUNTO 3. Anclas obligatorias de examen ^ (inicio) y $ (fin)


Una de las preguntas teoricas y practicas mas recurrentes en examenes es la diferencia entre busqueda parcial y validacion completa:

1. Busqueda parcial sin anclas:
      - Si defines /abc/, la expresion regular buscara si la secuencia "abc" aparece en cualquier parte de la cadena
      - Si el usuario introduce "123abc456" , /abc/.test(...) devolvera true

2. Validacion completa de entrada (con anclas):
      - ^ , indica el inicio absoluto de la cadena de texto
      - $ , indica el final absoluto de la cadena de texto
      - Al combinar ambos , obligas a que toda la cadena de principio a fin coincida exactamente con el patron definido, sin caracteres extra por delante ni por detras
      - Diferencia clave con HTML , el atributo pattern de HTML5 ( <input pattern = "...">), el navegador asume por defecto que el patron debe encajar de principio a fin como en lo anterior. Sin embargo en JavaScript con RegExp.test() , si no escribes ^ y $ , la busqueda sera parcial y dejara pasar datos no validos.


### Preguntas cortas de comprobación

1. ¿Qué función cumplen respectivamente los símbolos `^` y `$` en una expresión regular?

    cumplen la funcion de inicio y fin de una expresion regular cadena de texto y obligas a que coincida con el patron definido.


2. Si defines la expresión regular `/hola/` y validas el texto `"¡hola a todos!"`, ¿qué devuelve `.test()`? ¿Qué deberías añadirle para que solo acepte exactamente la palabra `"hola"`?

Deberiamos dejarla asi : const regexExacta = /^hola$/; . De esta manera al realizar regexExata.test("hola"); nos dara true


3. ¿Por qué en un examen práctico de JavaScript para validar un campo de formulario (por ejemplo, un código postal de 5 dígitos) es obligatorio incluir `^` y `$`, mientras que en el atributo `pattern` de HTML suele omitirse?

Basicamente que en el pattern el navegador asume por defecto que el patron debe encajar y en JScript no , debes meter ^ y $ para que no deje para datos no validos y la busqueda no sea parcial.


ACTIVIDAD PRACTICA en act3

---------------------------------------------------------------------------------------------------------------------------


## PUNTO 4 y 5 . Clases de caracteres, atajos (\d, \w, \s) y cuantificadores (+,*,?,{n,m})

A) Clases de caracteres y conjuntos [...]

    - [0-9] Cualquier digito del 0 al 9 
    - [a-z] / [A/Z] Cualquier letra minuscula o mayuscula
    - [abc] Solo admite uno de los caracteres listados a,b,c
    - [^0-9] o [^abc] El acento dentro de los corchetes actua como negacion cualquier caracter que no sea uno de los de dentro del corchete

B) Atajos predefinidos

    - \d Cualquier digito equivalente entre 0-9 , su negacion es \D
    - \w Caracter alfanumerico ( letras, numeros , guion bajo)
    - \s Cualquier espacio en blanco ( espacio , tabulador, salto de linea), su negacion es \S
    - . Coincide con cualquier caracter individual y si quieres buscar el caracter . literalmente debes hacer \.


C) Cuantificadores , indican cuantas veces se repite el elemento anterior

    - + , 1 o mas veces 
    - * , 0 o mas veces
    - ? , 0 o 1 vez
    - {n}, Exactamente n veces 
    - {n,} Minimo n veces sin limite superior
    - {n,m}, Entre n y m veces ( ambos inclusive )


### Preguntas cortas de comprobación

1. ¿Cuál es la diferencia entre el cuantificador `+` y el cuantificador `*`?

    El + debe ser al menos 1 o mas veces y el * puede ser o ninguna o mas


2. ¿Qué diferencia de significado tiene el símbolo `^` cuando está al principio de la expresión regular (`/^abc/`) frente a cuando está dentro de unos corchetes (`/[^abc]/`)?

Dentro de los corchetes cualquier caracter efecto negacion a los que hay dentro del corchete haria que fuera valido. Pero si esta en la expresion regular solo representa el inicio absoluto


3. Si quieres validar un código de descuento que empiece por la letra `"D"`, seguida de **entre 3 y 6 dígitos numéricos**, ¿qué expresión regular completa (con anclas) usarías?

Seria : /^D[0-9]{3,6}$/


ACTIVIDAD PRACTICA EN act4y5

-------------------------------------------------------------------------------------------------------------------------

## PUNTO 6. Grupos y alternativas

A) La barra vertical | (Operador o alternativa)

    - Funciona como un OR logico : lunes|martes|miercoles coincide con cualquiera de esas tres palabras
    - La alternativa tiene baja prioridad. Si escribes /^casa|coche$ , coincidira con cadenas que empiecen por "casa" o terminen por "coche". Para limitar el alcance de la alternativa debes agruparla entre parentesis /^(casa|coche)$/

B) Parentesis de agrupacion ( )

 1. **Delimitar alternativas:**
  * Para prefijos telefónicos: `/^(\+34|0034)?[679]\d{8}$/` (permite opcionalmente `+34` o `0034`).
2. **Aplicar cuantificadores a secuencias completas:**
  * `/(ab)+/` exige que la secuencia `"ab"` se repita una o más veces (`"ab"`, `"abab"`, `"ababab"`). Sin paréntesis, `ab+` significaría la letra `'a'` seguida de una o más `'b'` (`"abbb"`).
3. **Grupos de no captura** **(?:...)** **:**
  * Si solo quieres agrupar para evaluar o cuantificar sin que el motor guarde ese fragmento en memoria para extracción, se añade `?:` al inicio del grupo.

#### Patrones clásicos de examen en España:

* **DNI (8 números y una letra):** `/^\d{8}[A-Z]$/`
* **NIE (X, Y o Z inicial, 7 números y letra final):** `/^[XYZ]\d{7}[A-Z]$/`
* **Teléfono español (empieza por 6, 7, 8 o 9 con 9 dígitos):** `/^[6789]\d{8}$/`
* **Código Postal (5 dígitos, del 01 al 52):** `/^(0[1-9]|[1-4]\d|5[0-2])\d{3}$/`


### Preguntas cortas de comprobación

1. ¿Cuál es la diferencia entre la expresión `/ab+/` y la expresión `/(ab)+/`?

Basicamente que sin parentesis solo aceptara a una unica a y el + coge una o mas b. Con el parentesis seria afectar al grupo de dentro del parentesis entero.

2. Si quieres que una expresión acepte las extensiones de archivo `".jpg"` o `".png"` (con el punto escapado `\.`), ¿por qué es necesario escribir `/\.(jpg|png)$/` en vez de `/\.jpg|png$/`?

Porque si lo haces con el parentesis limitas el alcance de la alternativa a esas dos , pero si lo haces sin parentesis entraran todos los que conicidan con jpg  o png.

3. En una expresión regular, ¿para qué sirve escribir `(?:...)` en lugar de unos paréntesis convencionales `(...)`?

Para no guardar en memoria y que simplemente coja la expresion regular y la evalue.

ACTIVIDAD PRACTICA en act6

-----------------------------------------------------------------------------------------------------------------------------------------------------------

