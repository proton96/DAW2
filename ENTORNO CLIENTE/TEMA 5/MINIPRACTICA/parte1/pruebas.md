# Pruebas y documentación · Parte 1 (Tema 5A)

## Instrucciones para abrir la aplicación

1. **Con Docker / Podman (recomendado)**:
   - Desde la carpeta raíz del proyecto ejecuta `docker compose up -d --build` (o `podman compose up -d --build`).
   - Abre `http://localhost:8082/parte1/` en tu navegador.
2. **Directamente desde archivo local**:
   - Abre `parte1/index.html` directamente en el navegador (los scripts se cargan sin módulos ES para evitar restricciones CORS en `file://`).

## Captura con varios errores visibles

Captura tomada tras enviar el formulario de **Alta de socios** con varios campos erróneos simultáneamente (el foco se sitúa en el primer campo inválido, `Nombre completo`):

![Captura del formulario de socios con varios errores visibles](captura-errores.png)

---

## Registro de pruebas mínimas (Parte 1)

### 1. Obligatoriedad y textos

| Caso | Entrada | Resultado esperado | Resultado obtenido | Corrección |
| :--- | :--- | :--- | :--- | :--- |
| Formulario vacío (Socios) | Todos los campos vacíos y sin marcar | Muestra error en todos los campos obligatorios y enfoca `#socio-nombre` | Cumplido: 10 mensajes mostrados y foco en `#socio-nombre` | No requerida |
| Solo espacios | Nombre `"     "`, Usuario `"     "` | Tras `trim()` quedan vacíos; error de obligatoriedad | Cumplido: rechazados como obligatorios | No requerida |
| Nombre justo por debajo | `"Ana"` (3 caracteres) | Rechazado (mínimo 4 tras `trim()`) | Cumplido: mensaje de longitud 4..50 | No requerida |
| Nombre en el límite inferior | `"Juan"` (4 caracteres) / `"  Juan  "` | Aceptado tras `trim()` | Cumplido | No requerida |
| Nombre en el límite superior | 50 caracteres | Aceptado | Cumplido | No requerida |
| Nombre por encima | 51 caracteres | Rechazado (atributo `maxlength="50"` impide teclear más y JS valida `<= 50`) | Cumplido | No requerida |
| Testimonio y contador | `"Instalaciones muy limpias y cuidadas"` (36 chars) | Contador en tiempo real `36 / 500`, válido si >= 10 tras `trim()` | Cumplido | No requerida |
| Testimonio privado | Casilla de publicación desmarcada | Testimonio válido indicando que queda privado | Cumplido: `Visibilidad: Privado (sin autorización de publicación)` | No requerida |
| Contraseña con espacios | `"  clave123  "` (12 chars con espacios) | No se aplica `trim()`; debe coincidir exactamente en confirmación | Cumplido | No requerida |

### 2. Números

| Caso | Entrada | Resultado esperado | Resultado obtenido | Corrección |
| :--- | :--- | :--- | :--- | :--- |
| Edad vacía | `""` | Error de campo obligatorio (no se interpreta como 0) | Cumplido | No requerida |
| Edad por debajo | `17` | Rechazada (mínimo 18) | Cumplido | No requerida |
| Edad en el límite | `18` | Aceptada | Cumplido | No requerida |
| Edad decimal | `18.5` | Rechazada (`Number.isInteger(18.5)` es `false`; sin `parseInt`) | Cumplido: `"El campo Edad debe ser un número entero (sin decimales)."` | No requerida |
| Edad por encima | `101` | Rechazada (máximo 100) | Cumplido | No requerida |
| Duración 14 | `14` | Rechazada (mínimo 15) | Cumplido | No requerida |
| Duración 15 | `15` | Aceptada | Cumplido | No requerida |
| Duración 20 | `20` | Rechazada (no múltiplo de 15) | Cumplido: `"El campo Duración debe ser múltiplo de 15."` | No requerida |
| Duración 30 | `30` | Aceptada | Cumplido | No requerida |
| Precio vacío | `""` | Error de campo obligatorio | Cumplido | No requerida |
| Precio negativo | `-1` | Rechazado (mínimo 0) | Cumplido | No requerida |
| Precio cero | `0` | Aceptado | Cumplido: `0,00 €` | No requerida |
| Precio con tres decimales | `10.123` | Rechazado (`validity.stepMismatch` con `step="0.01"`) | Cumplido: `"admite como máximo dos decimales (paso 0,01)."` | No requerida |

### 3. Archivos

Archivos ficticios generados para las pruebas:
- `prueba.png`: tipo MIME `image/png`, tamaño `67 bytes`.
- `foto_limite_5mb.jpg`: tipo MIME `image/jpeg`, tamaño exacto `5.000.000 bytes`.
- `foto_exceso.jpg`: tipo MIME `image/jpeg`, tamaño `5.000.001 bytes`.

| Caso | Entrada | Resultado esperado | Resultado obtenido | Corrección |
| :--- | :--- | :--- | :--- | :--- |
| Sin archivo | Ningún archivo adjunto | Error obligatorio | Cumplido | No requerida |
| Archivo PNG | `prueba.png` (`image/png`, 67 bytes) | Rechazado por MIME distinto de `image/jpeg` | Cumplido | No requerida |
| JPEG en el límite exacto | `foto_limite_5mb.jpg` (`image/jpeg`, 5.000.000 bytes) | Aceptado (límite inclusive) | Cumplido en Socios y Noticias | No requerida |
| JPEG sobre el límite | `foto_exceso.jpg` (`image/jpeg`, 5.000.001 bytes) | Rechazado por superar 5.000.000 bytes | Cumplido | No requerida |

### 4. Fechas y selecciones

| Caso | Entrada | Resultado esperado | Resultado obtenido | Corrección |
| :--- | :--- | :--- | :--- | :--- |
| Noticia para ayer | Fecha de ayer (calendario local) | Rechazada | Cumplido | No requerida |
| Noticia para hoy | `2026-11-29` (día actual local) | Rechazada (hoy no es válido) | Cumplido | No requerida |
| Noticia para mañana | `2026-11-30` (mañana local) | Aceptada | Cumplido | No requerida |
| Cita pasada | Fecha-hora anterior al reloj actual | Rechazada | Cumplido | No requerida |
| Cita futura | `2026-11-30T12:00` | Aceptada | Cumplido | No requerida |
| Selects sin cambiar | Opción inicial `value=""` en categoría, socio o servicio | Rechazados como obligatorios | Cumplido | No requerida |
| Condiciones/Confirmación sin marcar | Checkbox sin marcar | Rechazados comprobando `.checked` | Cumplido | No requerida |

### 5. Errores y eventos

| Caso | Entrada / Acción | Resultado esperado | Resultado obtenido | Corrección |
| :--- | :--- | :--- | :--- | :--- |
| Varios campos incorrectos a la vez | Enviar Socios con múltiples errores | Muestra todos los errores simultáneos y enfoca el primero | Cumplido | No requerida |
| Corrección posterior (`input`/`change`) | Corregir un campo tras el primer envío | Limpia el error del campo inmediatamente al corregirlo | Cumplido | No requerida |
| Envío con `Intro` | Pulsar tecla Enter dentro de un input | Dispara `submit`, cancela recarga y valida igual que el botón | Cumplido | No requerida |
| Cambio de contraseña tras confirmarla | Editar `#socio-password` cuando ya coincidía con confirmación | Revalida `#socio-confirm-password` y marca error si dejan de coincidir | Cumplido mediante `dependeDe: ['socio-password']` | No requerida |
| Cambio de datos tras confirmación válida | Editar cualquier campo tras aparecer el resumen simulado | El panel de resumen desaparece para evitar confirmaciones desactualizadas | Cumplido (`ocultarResumen(resumen)` en `input`/`change`) | No requerida |

---

## Seguridad: qué tendría que validar de nuevo el servidor

La validación en cliente mejora la usabilidad y evita errores accidentales, pero **nunca garantiza la seguridad**, ya que cualquier usuario puede desactivar JavaScript, manipular el DOM o enviar peticiones HTTP directas con herramientas como `curl`. En una aplicación real, el servidor debe revalidar de forma independiente:

1. **Obligatoriedad, tipos, rangos y longitudes**: comprobar todos los campos recibidos (tras aplicar las mismas normalizaciones), verificar que edad y duración son enteros en rango, que el precio es decimal válido y no negativo, que las opciones de `select` y `radio` existen en el catálogo real y que las fechas futuras superan la hora del servidor.
2. **Integridad referencial y autorización**: confirmar que el socio y el servicio elegidos en una cita existen, están activos y que el usuario autenticado tiene permiso para realizar la operación (control de sesión y protección CSRF).
3. **Contraseñas**: validar longitud/reglas en servidor y almacenarlas únicamente con un algoritmo de *hash* seguro con sal (por ejemplo, Argon2id o bcrypt), nunca en texto plano ni devolviéndolas en respuestas.
4. **Archivos subidos**: no confiar en el atributo `accept` ni en la cabecera `Content-Type` ni en la extensión declarada por el navegador (`file.type` puede falsificarse). El servidor debe limitar el tamaño máximo de carga antes de guardar en disco, inspeccionar los **bytes mágicos** reales del archivo (cabecera JPEG `FF D8 FF`), recomprimir/reprocesar la imagen para eliminar metadatos o código incrustado, generar nombres aleatorios y almacenarlos fuera de la raíz pública ejecutable.
