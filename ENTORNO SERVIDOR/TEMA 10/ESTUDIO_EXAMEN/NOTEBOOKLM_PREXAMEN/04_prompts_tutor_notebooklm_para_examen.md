# Fuente Examen 4: Prompts para Entrenar el Examen en NotebookLM

Copia y pega estos prompts en el chat de **NotebookLM** después de subir:
- `ESTUDIO_EXAMEN/PREXAMEN/Examen.pdf`
- `TEMARIO/DWES_Unidad10_Manejo_de_Sesiones_Actualizada.pdf`
- Los archivos de `ESTUDIO_EXAMEN/NOTEBOOKLM_PREXAMEN/` (`01`, `02`, `03` y este `04`).

---

## Prompt 1 — Entrenamiento guiado de mis fallos (Empieza por aquí)
> "Eres mi profesor particular de DWES preparándome para el examen de `Examen.pdf`. Revisa la Fuente `02_auditoria_de_tus_ejercicios_ej1_a_ej10.md` y NO me des directamente las soluciones corregidas. En su lugar, ve uno por uno por los ejercicios donde fallé (`ej1`, `ej2`, `ej6`, `ej7`, `ej9`, `ej10`), muéstrame mi código original y hazme preguntas para que yo mismo descubra el error y escriba la línea corregida. Evalúa cada respuesta mía según la rúbrica de `Examen.pdf` (70% funcionamiento, 20% sesiones/seguridad, 10% claridad y cero avisos)."

---

## Prompt 2 — Construir el Ejercicio 10 paso a paso sin mirar
> "Quiero construir `ej10/privada.php` desde cero para asegurar el 1.5/1.5 en el examen. Ve pidiéndome bloque a bloque lo que debo escribir (1. inicio y protección, 2. contador, 3. preferencia de tema por GET, 4. salida segura HTML y enlace logout). No me enseñes el código modelo hasta que yo te mande el mío y lo corrijas buscando fallos de seguridad, avisos PHP o nombres de claves."

---

## Prompt 3 — Simulador cronometrado de errores trampa (10 min)
> "Ponme 6 fragmentos cortos de PHP inspirados en los 10 ejercicios de `Examen.pdf` y en los errores frecuentes del temario, pero con 1 o 2 fallos ocultos en cada uno (por ejemplo falta de `: ` en `Location:`, falta de `exit;`, `session_start()` después de HTML, olvidar `session_destroy()`, desajuste `name` vs `$_POST`, o falta de `in_array` en GET). Dámelos de uno en uno para entrenarme a detectar bugs en segundos."

---

## Prompt 4 — Cómo conectar varios ejercicios en un flujo real
> "Explícame paso a paso qué ocurre en memoria, en las cookies del navegador y en el servidor cuando un usuario sigue este flujo completo usando los archivos de `Examen.pdf`: entra a `privada.php` (Ej 10) sin sesión -> es redirigido a `login.php` -> inicia sesión en `procesar_login.php` (Ej 7) -> entra a `privada.php` 2 veces y cambia el tema a oscuro -> pasan 11 minutos y `comprobar_sesion.php` (Ej 9) actúa -> o pulsa `logout.php` (Ej 8)."

---

## Prompt 5 — Personalización para el Audio Overview (Podcast de repaso rápido)
*(Pégalo en la opción "Personalizar" de Audio Overview en NotebookLM)*:
> "Crea un episodio de repaso intensivo centrado en resolver el examen práctico `Examen.pdf` de 10 ejercicios en 60 minutos. Explica las 4 plantillas clave (lectura segura con ??, guardián de página privada, login con regeneración de ID y logout en 3 pasos) y pon énfasis especial en evitar los fallos reales detectados en mis prácticas: no olvidar proteger `ej6`, asegurar que el `name` del formulario coincida con `$_POST` en `ej7`, poner `exit;` tras cada `header('Location: ...')` sin olvidar los dos puntos `:`, no olvidar `session_destroy()` en el timeout de `ej9`, e integrar todo limpiamente en `ej10/privada.php`."
