# Pruebas y resultados · Parte 2 (Tema 5B)

## 1. Pruebas automatizadas de validadores (`parte2/pruebas.js`)

Ejecución realizada con Node.js (`node parte2/pruebas.js`), comprobando cada función pura sin acceso al DOM y repitiendo cada caso de formato dos veces para garantizar ausencia de estado residual (sin bandera `g` en validadores `.test()`):

- **Resultado**: `9/9` bloques de prueba superados (`exit code 0`).
  - `[OK] Normalización de espacios exteriores e interiores`
  - `[OK] Validación de nombre completo (incluye tildes, ñ, ü y límites 4..50)`
  - `[OK] Validación de usuario (5..20, empieza por letra ASCII, repetido dos veces)`
  - `[OK] Validación de contraseña (8..16, sin trim ni normalización, repetido dos veces)`
  - `[OK] Validación de teléfono español (+34 6/7/8/9XX XXX XXX con trim solo en extremos)`
  - `[OK] Validación de código de servicio (DEP-XXX)`
  - `[OK] Validación de referencia de cita (CITA-XXXX o RES-XXXX completos)`
  - `[OK] Extracción global de cifras con match()`
  - `[OK] Separación y limpieza de etiquetas con split()`

---

## 2. Registro de pruebas mínimas e integración en navegador (`http://localhost:8082/parte2/`)

### Nombre y normalización

| Caso | Entrada | Resultado esperado | Resultado obtenido |
| :--- | :--- | :--- | :--- |
| Espacios exteriores e interiores | `"  Ana  López  "` | Se normaliza a `"Ana López"`, pasa validación y se muestra normalizado en resumen | Cumplido: resumen mostró `Ana López` |
| Cifras en nombre | `"Ana2 López"` | Rechazado (`aria-invalid="true"`) | Cumplido |
| Límite inferior y superior | `"Juan"` (4), `"Ana"` (3), 50 letras, 51 letras | 4 y 50 válidos; 3 y 51 inválidos | Cumplido en `pruebas.js` |

### Usuario y contraseña (comprobados dos veces)

| Caso | Entrada | Resultado esperado | Resultado obtenido |
| :--- | :--- | :--- | :--- |
| Usuario válido | `"ana77"` | Válido en dos llamadas consecutivas | Cumplido |
| Usuario con dígito inicial | `"7ana7"` | Inválido en dos llamadas | Cumplido |
| Usuario con guion bajo | `"ana_7"` | Inválido en dos llamadas | Cumplido |
| Longitudes límite usuario | 4 chars (`"a123"`), 5 chars (`"a1234"`), 20 chars, 21 chars | 5 y 20 válidos; 4 y 21 inválidos | Cumplido |
| Contraseña válida | `"Clave_12"` | Válida en dos llamadas | Cumplido |
| Contraseña con dígito inicial | `"1Clave_2"` | Inválida en dos llamadas | Cumplido |
| Contraseña con guion medio | `"Clave-12"` | Inválida en dos llamadas | Cumplido |
| Contraseña con espacios | `" Clave_12"` | Inválida (no se normaliza ni recorta) | Cumplido |
| Longitudes límite contraseña | 7 chars, 8 chars, 16 chars, 17 chars | 8 y 16 válidos; 7 y 17 inválidos | Cumplido |

### Teléfono y códigos

| Caso | Entrada | Resultado esperado | Resultado obtenido |
| :--- | :--- | :--- | :--- |
| Teléfono válido | `"+34 612 345 678"` y `" +34 612 345 678 "` | Válido (`trim()` solo en extremos) | Cumplido |
| Teléfono sin `+` | `"34 612 345 678"` | Inválido | Cumplido |
| Teléfono sin espacios | `"+34612345678"` | Inválido | Cumplido |
| Primera cifra nacional `5` | `"+34 512 345 678"` | Inválido | Cumplido |
| Una cifra de más | `"+34 612 345 6789"` | Inválido | Cumplido |
| Código servicio válido / inválidos | `"DEP-007"` válido; `"dep-007"`, `"DEP-07"`, `"XDEP-007"` inválidos | Validación exacta | Cumplido |
| Referencia cita válida / inválidas | `"CITA-0001"` y `"RES-0001"` válidos; `"XCITA-0001"`, `"RES-001"` inválidos | Validación exacta con ambas alternativas ancladas | Cumplido |

### Métodos de texto

| Caso | Entrada | Resultado esperado | Resultado obtenido |
| :--- | :--- | :--- | :--- |
| Extracción de cifras | `"Hay 12 clases y 3 pistas"` | `["12", "3"]` mostrado con `textContent` | Cumplido: `Cifras encontradas: ["12","3"]` |
| Texto sin cifras | `"Excelente trato en recepción"` | `[]` | Cumplido |
| Etiquetas con huecos y espacios | `"club, salud, , verano"` | `["club", "salud", "verano"]` (3 etiquetas) | Cumplido en integración y `pruebas.js` |
| Etiquetas vacías o solo comas/espacios | `""` y `" ,  ,   , "` | `[]` | Cumplido |

### Integración general y comparativa `pattern`

- Una expresión regular correcta en el nombre o usuario **no** permite saltarse las reglas de Parte 1 (longitud, edad entera 18..100, JPEG <= 5.000.000 bytes, confirmación de contraseña, fechas futuras locales o casillas obligatorias).
- Al corregir un campo erróneo tras el primer intento de envío, su error y `aria-invalid` desaparecen en `input`/`change`.
- La demostración `#form-demo-pattern` valida nativamente con `required` y `pattern="DEP-[0-9]{3}"` y compara su comportamiento frente a `validarCodigoServicio()` con **0 errores de consola**.
