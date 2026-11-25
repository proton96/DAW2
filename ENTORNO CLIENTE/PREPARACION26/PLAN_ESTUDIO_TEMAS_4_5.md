# Plan de estudio · DWEC · Temas 4 y 5

**Examen:** jueves 26 de noviembre de 2026.  
**Inicio:** sábado 21 de noviembre, a partir de las 19:00.  
**Preparación:** cinco sesiones, del 21 al 25, con apoyo de NotebookLM.  
**Tiempo previsto:** 14 h 30 min, más un repaso breve el día del examen.

## Objetivo

Resolver ejercicios de DOM y eventos, construir y validar formularios y escribir expresiones regulares. NotebookLM actuará como tutor: explicará las fuentes, propondrá ejercicios y corregirá tus intentos, sin sustituir la práctica en código.

## Recursos

Trabaja con los recursos que realmente estén disponibles en tu cuaderno:

- `DWEC_Tema4_Eventos_y_DOM.pdf`
- `DWEC_Tema5A_Formularios_y_validacion.pdf`
- `DWEC_Tema5B_Expresiones_regulares.pdf`
- Ejercicios y apuntes de clase que hayas incorporado.
- Este plan como guía de organización, no como fuente técnica.

Si falta algún recurso, pide a NotebookLM que lo indique y no invente su contenido. Las páginas y secciones deben comprobarse en los documentos disponibles.

## Instrucciones para NotebookLM

Copia este mensaje al empezar:

> Actúa como mi tutor de DWEC para el examen del 26 de noviembre. Usa los documentos disponibles en este cuaderno como fuentes técnicas; este plan solo organiza el estudio. Primero enumera las fuentes que tienes e indica si faltan materiales de DOM y eventos, formularios y validación o expresiones regulares. No inventes páginas, criterios de evaluación ni porcentajes del examen. Cita la fuente y la página o sección cuando estén disponibles. Si algo no está respaldado, indícalo. Trabaja conmigo por bloques: explicación breve, ejemplo mínimo, pregunta y ejercicio. Espera mi intento antes de mostrar soluciones. Al corregir, distingue errores conceptuales, de sintaxis y casos no contemplados. No des por ejecutado un código: propón pruebas para que yo las ejecute. Usa mis fallos para decidir el siguiente repaso.

## Reglas

- Escribe el código tú: no cuenta como dominado si solo lo has leído o copiado.
- Antes de pedir la solución, intenta el ejercicio durante 10 minutos.
- Cierra los apuntes y explica cada concepto con tus palabras.
- Empieza cada sesión repasando los errores y las tarjetas anteriores.
- Registra fallos con: entrada → esperado → observado → causa → corrección.
- Termina cada día con un entregable comprobable.
- Los tiempos siguientes incluyen descansos breves. Si te retrasas, elimina extras, no el simulacro.

## Carpetas

```text
ESTUDIO_T4_T5/
├── apuntes-t4.md
├── apuntes-t5.md
├── flashcards.md
├── errores.md
├── 01-lista-tareas/
├── 02-inscripcion/
├── 03-regex/
├── 04-simulacro/
└── 05-repaso-final/
```

En las prácticas web, separa `index.html`, `styles.css` y `script.js`.

## Calendario

| Fecha | Tiempo | Prioridad | Entregable |
|---|---:|---|---|
| Sábado 21 | 2 h 30 min | DOM, eventos y delegación | Lista de tareas |
| Domingo 22 | 3 h 30 min | Formularios y validación | Inscripción y pruebas |
| Lunes 23 | 2 h 30 min | Expresiones regulares | Patrones y casos de prueba |
| Martes 24 | 2 h 30 min | Integración y puntos débiles | Formulario ampliado y corregido |
| Miércoles 25 | 3 h | Simulacro y corrección | Simulacro y hoja de repaso |
| Jueves 26 | 10–15 min | Repaso previo | Sin contenido nuevo |

Los horarios de domingo a miércoles son relativos: elige la hora de inicio que te permita cumplir los bloques.

## Sábado 21 · DOM y eventos

**Horario propuesto: 19:00–21:30.** Si empiezas después, desplaza los bloques conservando su duración.

| Hora | Duración | Tarea |
|---|---:|---|
| 19:00–19:10 | 10 min | Preparar cuaderno y archivos; comprobar qué fuentes tiene NotebookLM |
| 19:10–19:40 | 30 min | DOM: selección, texto, clases, atributos, dataset y creación de elementos |
| 19:40–20:15 | 35 min | Eventos: target/currentTarget, propagación, cancelación y delegación |
| 20:15–20:25 | 10 min | Descanso |
| 20:25–21:20 | 55 min | Construir la lista de tareas y probarla |
| 21:20–21:30 | 10 min | Registrar fallos y crear 5–8 tarjetas |

### Contenido esencial

- `querySelector`, `querySelectorAll`, `getElementById`.
- `textContent` frente a `innerHTML`.
- `classList`, propiedades, atributos y `dataset`.
- `createElement`, `append`, `remove`, `children` y `childNodes`.
- `addEventListener`, `target`, `currentTarget`.
- Captura, destino y burbujeo.
- `preventDefault` frente a `stopPropagation`.
- Delegación con `closest`; referencia de función y `removeEventListener`.

### Entregable

Una lista que permita añadir, completar y borrar tareas, con resumen de totales actualizado y eventos delegados en el contenedor. Comprueba también tareas creadas después de cargar la página y clics sobre elementos interiores de los botones.

### Prompt del día

> Localiza en las fuentes los contenidos de DOM y eventos. Hazme primero cinco preguntas de diagnóstico, una a una. Después explica únicamente mis lagunas y guíame para crear una lista con añadir, completar, borrar y resumen actualizado, usando delegación. No me des el código completo. Al terminar, revisa mi código y propón cinco pruebas que deba ejecutar. Genera hasta ocho tarjetas basadas en mis errores.

## Domingo 22 · Formularios y validación

**Duración: 3 h 30 min.**

| Bloque | Duración | Tarea |
|---|---:|---|
| Repaso | 15 min | Tarjetas de DOM y escribir un listener delegado de memoria |
| Teoría aplicada | 40 min | Controles, lectura de valores y validación |
| Descanso | 10 min | Pausa |
| Proyecto | 90 min | Formulario de inscripción |
| Pruebas | 40 min | Matriz y corrección de fallos |
| Cierre | 15 min | Registro de errores y tarjetas |

### Contenido esencial

- `label`, `id`, `name`, `action`, `method` y agrupación de controles.
- `.value`, `.valueAsNumber`, `.checked`, selección de radios y `.files`.
- `required`, `type`, `minlength`, `min`, `max`, `step`, `pattern`.
- `submit`, `input`, `change`.
- `validity`, `checkValidity()`, `reportValidity()`, `setCustomValidity()`.
- `novalidate`, mensajes accesibles y `FormData`.

### Entregable

Formulario con nombre, correo, plazas, taller, imagen opcional y aceptación de condiciones. Toma las reglas concretas del proyecto del PDF; si aparecen las del plan original, practica nombre de 2–60 caracteres tras recortar espacios, plazas enteras de 1–5 e imagen JPEG/PNG de hasta 2.000.000 bytes.

Implementa una función `validar(campo)`, mensajes por campo, limpieza de errores anteriores, validación de todos los controles y foco en el primer inválido. Decide y explica cómo coordinarás validación nativa y personalizada.

Prueba 12 casos, incluidos vacíos, espacios, límites, formato incorrecto, número decimal, archivo no permitido, tamaño excesivo, condiciones sin marcar, corrección de un error y envío válido.

### Prompt del día

> Usando el Tema 5A disponible, ayúdame a construir el formulario de inscripción del material. Confirma sus reglas antes de empezar. Explica la lectura correcta de cada control y qué validaciones corresponden a HTML o JavaScript. Guíame por pasos sin resolverlo entero. Revisa especialmente setCustomValidity, novalidate, la validación de todos los campos y el foco. Crea una matriz de 12 pruebas con entrada, esperado y observado; deja observado vacío para que lo rellene yo.

## Lunes 23 · Expresiones regulares

**Duración: 2 h 30 min.**

| Bloque | Duración | Tarea |
|---|---:|---|
| Repaso | 15 min | Errores de formularios y esquema de validar(campo) |
| Teoría | 40 min | Anclas, clases, escapes, cuantificadores, grupos y banderas |
| Descanso | 10 min | Pausa |
| Ejercicios | 65 min | Escribir patrones y ejecutar pruebas |
| Cierre | 20 min | Corregir, explicar lastIndex y crear tarjetas |

### Contenido esencial

- Buscar una coincidencia frente a validar un formato completo.
- Anclas, clases, rangos, escapes y cuantificadores.
- Grupos, grupos sin captura y alternancia.
- Banderas y efecto de `g` sobre pruebas repetidas.
- Literal frente a constructor `RegExp`.
- `test`, `match`, `replace`, `split` y `pattern` en HTML.

### Entregable

Archivos `ejercicios.js` y `pruebas.js`, con casos válidos, inválidos, vacíos, límites y texto adicional alrededor.

Prioriza estos ejercicios del material: código AULA, alias, extensión, teléfono y modalidad. Después practica extracción de cantidades y normalización de espacios. Deja DNI como ampliación si falta tiempo.

Antes de escribir cada patrón, redacta exactamente qué debe aceptar y si está buscando una parte del texto o validando todo el valor.

### Prompt del día

> Localiza los ejercicios de expresiones regulares en mis fuentes. Enséñame anclas, clases, escapes, cuantificadores, grupos y banderas con preguntas breves. Después dame los ejercicios del material uno a uno, sin solución. Para cada uno confirma el formato exigido y pídeme pruebas válidas, inválidas y límite. Incluye una comprobación del problema de lastIndex con g y test. No cambies el formato del teléfono respecto al PDF sin avisarme.

## Martes 24 · Integración y reparación

**Duración: 2 h 30 min.**

| Bloque | Duración | Tarea |
|---|---:|---|
| Repaso | 20 min | Tarjetas falladas y dos patrones de memoria |
| Revisión técnica | 25 min | pattern, métodos y diferencias entre formato y significado |
| Integración | 55 min | Alias y teléfono en el formulario |
| Descanso | 10 min | Pausa |
| Pruebas y reparación | 30 min | Seis casos y corrección del registro de fallos |
| Cierre | 10 min | Seleccionar puntos débiles para el simulacro |

### Entregable

Formulario ampliado con alias mediante `pattern` y teléfono opcional mediante JavaScript, siguiendo los formatos del material. Documenta seis pruebas de los campos nuevos y vuelve a ejecutar las principales pruebas anteriores.

No dediques este bloque a mejorar el diseño visual: prioriza funcionamiento, comprensión y errores.

### Prompt del día

> Voy a pegar mi formulario y mi registro de errores. Revisa si las reglas coinciden con los PDFs. Ayúdame a integrar alias con pattern y teléfono opcional con JavaScript. No reescribas todo: identifica el fallo, explica su causa y dame una pista para corregirlo. Propón seis pruebas nuevas y pruebas de regresión. Al final, selecciona mis cinco debilidades para repasar mañana.

## Miércoles 25 · Simulacro y repaso

**Duración: 3 h. No recortes esta sesión.**

| Bloque | Duración | Tarea |
|---|---:|---|
| Recuperación | 20 min | Tarjetas y explicación de los errores repetidos |
| Simulacro | 75 min | Sin apuntes ni consola |
| Descanso | 10 min | Pausa |
| Corrección | 45 min | Contrastar con fuentes y rehacer fallos |
| Hoja final | 30 min | Una página con sintaxis y errores personales |

### Simulacro

- 12 preguntas breves sobre DOM, eventos, lectura de controles, validación y regex.
- Ejercicio A: delegación y modificación del DOM.
- Ejercicio B: función de validación con mensajes por campo.
- Ejercicio C: patrones y casos de prueba.

Hazlo en papel o en un editor sin ayudas. Después comprueba el código en el navegador. La nota de NotebookLM será orientativa: no equivale a la rúbrica real del profesor.

### Prompt del día

> Prepara un simulacro basado únicamente en los contenidos de mis fuentes y mis errores registrados: 12 preguntas breves y tres ejercicios de código sobre delegación, validación y regex. Duración total: 75 minutos. No muestres soluciones hasta que entregue todo. Después corrige con referencias al material y una rúbrica orientativa, sin presentarla como la del profesor. Distingue fallos conceptuales, sintácticos y casos sin cubrir. Pídeme rehacer los apartados fallados y prepara una hoja de repaso de una página.

### Hoja de repaso

Incluye selección y creación de elementos, delegación, lectura de controles, secuencia de validación, métodos esenciales, patrones del material y tus errores más repetidos. Es para repasar antes del examen, no para usar durante él salvo autorización.

## Jueves 26 · Antes del examen

Dedica 10–15 minutos a la hoja final. No abras temas nuevos. Repasa los mecanismos que confundas y escribe un listener delegado y un patrón breve si te ayuda.

Al responder, ajusta el código a lo que pide el enunciado: en regex distingue búsqueda de validación completa; en formularios indica cómo combinas reglas HTML y JavaScript.

## Checklist de preparación

### Tema 4

- [ ] Selecciono elementos y compruebo posibles null.
- [ ] Distingo texto, HTML, clases, propiedades y atributos.
- [ ] Creo y elimino elementos sin copiar.
- [ ] Explico target y currentTarget con un ejemplo.
- [ ] Distingo propagación y acción predeterminada.
- [ ] Escribo delegación válida para elementos nuevos.
- [ ] Explico cómo retirar un listener.

### Tema 5A

- [ ] Leo correctamente texto, número, radio, checkbox y archivo.
- [ ] Elijo reglas HTML y reglas JavaScript justificadamente.
- [ ] Limpio y actualizo errores personalizados.
- [ ] Distingo checkValidity, reportValidity y setCustomValidity.
- [ ] Explico novalidate y el flujo de submit.
- [ ] Valido todos los campos y enfoco el primer error.
- [ ] Explico cómo se construye FormData según las fuentes.
- [ ] He ejecutado la matriz de pruebas.

### Tema 5B

- [ ] Distingo buscar de validar.
- [ ] Escribo anclas, escapes, grupos y cuantificadores.
- [ ] Agrupo correctamente alternativas.
- [ ] Explico el efecto de g y lastIndex.
- [ ] Uso pattern según el material y pruebo el campo vacío.
- [ ] Sé cuándo hace falta una regla adicional a la regex.
- [ ] Pruebo válidos, inválidos y límites.

## Si falta tiempo

Prioridad de este plan, no ponderación oficial del examen:

1. Lista funcional con delegación.
2. Formulario con validación y pruebas.
3. Regex esenciales y casos de prueba.
4. Simulacro con corrección.

Recorta estética, apuntes extensos, ejercicios repetidos y DNI si no es central en tus fuentes. No sacrifiques las pruebas ni la corrección del simulacro.

## Registro diario

```text
Fecha:
Tiempo realizado:
Entregable terminado:
Qué puedo explicar sin consultar:
Errores pendientes:
Tres preguntas para el próximo repaso:
```
