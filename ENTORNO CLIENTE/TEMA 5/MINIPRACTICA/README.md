# Club Deportivo Horizonte · Formularios Fiables (DWEC · Tema 5)

Aplicación web de gestión de un club deportivo compuesta por **cinco formularios independientes** (`socios`, `servicios`, `testimonios`, `noticias` y `citas`) con simulación de operaciones en cliente (sin backend, sin base de datos ni persistencia).

Se conservan las dos entregas ejecutables por separado:
- `parte1/`: Validación combinada HTML + JavaScript **sin expresiones regulares ni `pattern`** (Tema 5A).
- `parte2/`: Ampliación con expresiones regulares, normalización de texto, búsqueda global, separación de etiquetas, demostración `pattern` vs JS y pruebas automatizadas (Tema 5B).

---

## Cómo ejecutar el proyecto

### 1. En Docker / Podman (Nginx)

Desde la carpeta raíz del proyecto:

```bash
docker compose up -d --build
# o si utilizas Podman:
podman compose up -d --build
```

Accesos disponibles en el navegador:
- Portal principal: `http://localhost:8082/`
- Parte 1 (Tema 5A): `http://localhost:8082/parte1/`
- Parte 2 (Tema 5B): `http://localhost:8082/parte2/`

Para detener el contenedor:

```bash
docker compose down
```

### 2. Apertura directa sin servidor

También puedes abrir `parte1/index.html` o `parte2/index.html` directamente en el navegador (`file://`), ya que los scripts están organizados sin dependencias de red ni módulos ES bloqueados por CORS.

### 3. Ejecutar las pruebas automatizadas de la Parte 2

Requiere Node.js (probado en Node v20):

```bash
node parte2/pruebas.js
```

---

## Memoria técnica breve (Tema 5B)

### Explicación de cada patrón por partes y banderas elegidas

En todos los validadores de formato se omite la bandera global `g` para evitar que `lastIndex` altere el resultado en llamadas repetidas con `.test()`. Tampoco se usa `i` donde las mayúsculas o minúsculas son significativas (por ejemplo `DEP-` o `CITA-`/`RES-`).

1. **Nombre completo** (`/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?: [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/`, previa normalización y longitud 4..50):
   - `^` y `$`: exigen coincidencia del texto completo, sin aceptar subcadenas válidas dentro de un texto inválido.
   - `[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+`: primera palabra formada exclusivamente por letras ASCII o vocales acentuadas españolas, `ü` y `ñ`.
   - `(?: [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*`: cero o más palabras adicionales precedidas cada una por exactamente un espacio ASCII (` `).
   - Banderas: ninguna. Al listar explícitamente mayúsculas y minúsculas se garantiza control total sin depender de equivalencias Unicode externas.

2. **Usuario** (`/^[A-Za-z][A-Za-z0-9]{4,19}$/`):
   - `^` y `$`: anclaje completo.
   - `[A-Za-z]`: primer carácter obligatorio = letra ASCII.
   - `[A-Za-z0-9]{4,19}`: entre 4 y 19 caracteres siguientes de letras ASCII o cifras, lo que suma un total exacto de 5 a 20 caracteres sin espacios, tildes ni guiones bajos.
   - Banderas: ninguna.

3. **Contraseña** (`/^[A-Za-z][A-Za-z0-9_]{7,15}$/`):
   - `^` y `$`: anclaje completo. No se aplica `trim()` ni normalización.
   - `[A-Za-z]`: empieza por letra ASCII.
   - `[A-Za-z0-9_]{7,15}`: de 7 a 15 caracteres adicionales entre letras ASCII, cifras o guion bajo `_` (total 8 a 16 caracteres).
   - Banderas: ninguna.

4. **Teléfono** (`/^\+34 [6789][0-9]{2} [0-9]{3} [0-9]{3}$/`, tras `trim()` solo en extremos):
   - `^\+34 `: prefijo literal `+34` (`+` escapado porque es cuantificador) seguido de un espacio ASCII.
   - `[6789][0-9]{2}`: primer bloque de 3 cifras cuya primera cifra nacional es `6`, `7`, `8` o `9`.
   - ` [0-9]{3} [0-9]{3}$`: dos grupos adicionales de 3 cifras separados por un espacio ASCII.
   - Banderas: ninguna.

5. **Código de servicio** (`/^DEP-[0-9]{3}$/`):
   - `^DEP-`: prefijo literal exacto en mayúsculas.
   - `[0-9]{3}$`: exactamente 3 cifras hasta el final de la cadena.
   - Banderas: ninguna (no se usa `i` para rechazar `dep-007`).

6. **Referencia de cita** (`/^(?:CITA-[0-9]{4}|RES-[0-9]{4})$/`):
   - `^` y `$` envuelven al grupo no capturador `(?:...)` para que el anclaje completo afecte a **ambas** alternativas (`CITA-` + 4 cifras o `RES-` + 4 cifras). Sin paréntesis, `^CITA-[0-9]{4}|RES-[0-9]{4}$` permitiría prefijos inválidos antes de `RES-` o sufijos después de `CITA-`.
   - Banderas: ninguna.

7. **Normalización de espacios** (`texto.replace(/^\s+|\s+$/g, '').replace(/ {2,}/g, ' ')`):
   - Primera llamada: elimina espacios en los extremos; `g` permite eliminar inicio y fin en una sola pasada.
   - Segunda llamada: sustituye secuencias de dos o más espacios ASCII por un único espacio ASCII; `g` es necesario para limpiar todos los grupos internos.

8. **Extracción de cifras en testimonio** (`texto.match(/[0-9]+/g) || []`):
   - `[0-9]+`: una o más cifras consecutivas.
   - Bandera `g`: imprescindible en `match()` para devolver todas las coincidencias del texto en lugar de solo la primera; si no hay coincidencias se devuelve `[]`.

9. **Separación de etiquetas** (`texto.split(/,/)` + `.map(trim)` + `.filter(Boolean)`):
   - Divide por comas, limpia espacios exteriores de cada etiqueta y descarta las cadenas vacías.

### Formato frente a significado o existencia real

Que una cadena cumpla una expresión regular **solo garantiza su estructura sintáctica**, nunca su veracidad o existencia real:
- Un teléfono con formato `+34 612 345 678` puede no corresponder a ninguna línea activa.
- Un correo válido sintácticamente puede no existir o no pertenecer al usuario.
- Una referencia `CITA-0001` o un código `DEP-007` bien formados no garantizan que existan o estén disponibles en la base de datos del club.

### Límites de `pattern` frente a JavaScript y `required`

- `pattern` **no sustituye a `required`**: en HTML5, si un campo es opcional y está vacío (`""`), el navegador lo considera válido aunque tenga `pattern`.
- Tampoco resuelve reglas que requieren lógica de negocio o tipos complejos: tamaño máximo y MIME real de archivos (`files[0]`), enteros con `Number.isInteger()` (evitando truncados de `parseInt`), pasos decimales con `stepMismatch`, coincidencia entre contraseña y confirmación o comparación frente a la fecha/hora local actual en el momento del envío.

### Qué tendría que validar de nuevo el servidor

La validación en cliente ayuda a corregir errores al momento, pero es fácilmente eludible desde fuera del navegador. Un servidor real tendría que revalidar obligatoriamente: longitud y formato de todos los campos tras normalizar, tipos numéricos y rangos, vigencia real de fechas frente al reloj del servidor, existencia y permisos sobre socios/servicios seleccionados, *hashing* seguro de contraseñas y comprobación real de archivos subidos (límite de tamaño en petición, firma binaria / bytes mágicos JPEG, saneado/recompresión y almacenamiento seguro).

---

## Requisitos completados

- **Parte 1 (`parte1/`)**: 5 formularios completos e independientes, accesibilidad (`label`, `fieldset`/`legend`, `aria-describedby`, `aria-invalid`, foco al primer error), eventos `submit`/`input`/`change`/`reset`, `novalidate` + `setCustomValidity()` + `checkValidity()`, contador en testimonios, fechas locales sin `toISOString()`, validación de archivos JPEG <= 5.000.000 bytes, resumen seguro con `FormData`, captura con errores y memoria en `parte1/pruebas.md`.
- **Parte 2 (`parte2/`)**: validadores puros desacoplados del DOM en `parte2/js/validadores.js`, reglas de formato en socios, código de servicio y referencia de cita, normalización de nombre, búsqueda global de cifras, separación de etiquetas, comparativa interactiva `pattern` vs JavaScript, pruebas automatizadas (`parte2/pruebas.js`) e integración documentada en `parte2/pruebas.md`.
- **Docker**: `Dockerfile`, `compose.yaml` y portal raíz `index.html` sirviendo ambas versiones en `http://localhost:8082/`.
