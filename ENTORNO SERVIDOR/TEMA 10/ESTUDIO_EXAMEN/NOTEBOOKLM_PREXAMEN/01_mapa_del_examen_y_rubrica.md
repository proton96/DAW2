# Fuente Examen 1: Mapa del Examen Práctico, Criterios de Corrección y Estrategia (60 min)

**Documento analizado:** `ESTUDIO_EXAMEN/PREXAMEN/Examen.pdf`
**Asignatura:** Desarrollo Web en Entorno Servidor (DWES · 2.º DAW · Antonio Martín León)
**Duración:** 60 minutos · **Puntuación máxima:** 10 puntos

---

## 1. Reglas generales del examen (Indicaciones oficiales)
- Entregar todos los archivos `.php` solicitados con el **nombre exacto** que pide cada enunciado.
- **Todo archivo que use `$_SESSION` debe iniciar o reanudar la sesión (`session_start()`).**
- **Criterios generales de corrección (rúbrica):**
  - **70 %** Funcionamiento y cumplimiento exacto de los requisitos.
  - **20 %** Uso correcto de sesiones y control de acceso.
  - **10 %** Claridad, nombres exactos y ausencia de avisos de PHP (*Warnings/Notices*).

---

## 2. Desglose de los 4 bloques y los 10 ejercicios (10 puntos)

| Bloque | Ej. | Archivo(s) pedido(s) | Qué evalúa exactamente | Puntos | Tiempo ideal |
|---|---|---|---|---:|---:|
| **Bloque 1** | **1** | `inicio.php` | Iniciar/reanudar sesión y guardar `$_SESSION['usuario'] = "Lucía"` | 0.50 | 3 min |
| **Bloque 1** | **2** | `perfil.php` | Leer `$_SESSION["usuario"]` con valor alternativo `"Invitado"` sin avisos PHP | 0.75 | 4 min |
| **Bloque 1** | **3** | `contador.php` | Contador en sesión (`$_SESSION['visitas']`), la 1.ª visita debe mostrar `1` | 0.75 | 4 min |
| **Bloque 2** | **4** | `tema.php` | Leer `$_GET['tema']` (solo `'claro'` o `'oscuro'`), guardar en sesión, mostrar actual (defecto `'claro'`) | 0.75 | 5 min |
| **Bloque 2** | **5** | `guardar.php`, `panel.php` | Guardar `nombre="Mario"` y `rol="alumno"`, redirigir con `header` + `exit` y mostrar ambos en `panel.php` | 1.00 | 5 min |
| **Bloque 2** | **6** | `privada.php` | Completar código de partida: si no existe `usuario_id` -> redirigir a `login.php` y `exit`; si existe -> mostrar `<h1>Zona privada</h1>` | 1.00 | 4 min |
| **Bloque 3** | **7** | `procesar_login.php` (+ `login.php` para probar) | POST `usuario` y `clave`: si `'ana'` y `'1234'` -> `session_regenerate_id(true)`, `usuario_id=1`, `nombre="Ana"`, ir a `panel.php`; si no -> `login.php?error=1` | 1.25 | 7 min |
| **Bloque 3** | **8** | `logout.php` | Cierre completo: `session_start()`, `$_SESSION = []`, borrar cookie si `use_cookies`, `session_destroy()`, redirigir a `login.php` + `exit` | 1.25 | 5 min |
| **Bloque 4** | **9** | `comprobar_sesion.php` | Caducidad por inactividad de 10 min (`600` s) con `ultimo_acceso`: si caduca -> destruir sesión y `login.php?expirada=1`; si no -> actualizar `ultimo_acceso` | 1.25 | 7 min |
| **Bloque 4** | **10** | `privada.php` | Integración completa: `session_start()`, comprobar `usuario_id`, contador de visitas, mostrar nombre y contador de forma segura, cambiar `tema` por GET (`claro`/`oscuro`), enlace a `logout.php` | 1.50 | 10 min |
| **Revisión** | — | Todos | Probar en navegador / revisar errores tontos (`Location:`, `exit;`, nombres exactos, sin warnings) | — | 6 min |

---

## 3. Cómo se conectan los ejercicios entre sí (La lógica oculta del examen)

El examen está diseñado de forma **progresiva e incremental**. Si entiendes los 4 bloques, el Bloque 4 se construye ensamblando piezas que ya hiciste en los Bloques 1, 2 y 3:

1. **Bloque 1 (Ej 1–3) = Piezas básicas:**
   - Abrir sesión -> escribir/leer con `??` -> incrementar contador.
2. **Bloque 2 (Ej 4–6) = Estado y control de acceso:**
   - Validar GET contra lista blanca (`in_array`) -> pasar datos entre archivos con redirección -> proteger una página comprobando `usuario_id` antes de imprimir HTML.
3. **Bloque 3 (Ej 7–8) = Autenticación segura y cierre completo:**
   - Login con `session_regenerate_id(true)` y redirecciones con `exit;`.
   - Logout en 3 pasos reales (memoria + cookie + servidor).
4. **Bloque 4 (Ej 9–10) = Integración real:**
   - **Ej 9** protege el tiempo de sesión (timeout).
   - **Ej 10** une **Ej 6** (proteger `usuario_id`) + **Ej 3** (contador) + **Ej 2** (lectura segura + `htmlspecialchars`) + **Ej 4** (tema por GET) + **Ej 8** (enlace a `logout.php`).

---

## 4. Detalles exactos de texto, claves y URLs que exige `Examen.pdf`

En un examen práctico, respetar los literales exactos evita perder décimas:
- **Ej 1 (`inicio.php`):** clave `usuario`, valor `"Lucía"` (con tilde).
- **Ej 2 (`perfil.php`):** lee `$_SESSION["usuario"]`, por defecto `"Invitado"` (I mayúscula).
- **Ej 3 (`contador.php`):** primera carga muestra `1`.
- **Ej 4 (`tema.php`):** parámetro GET `tema`, valores permitidos `claro` u `oscuro`, por defecto `claro`.
- **Ej 5 (`guardar.php` / `panel.php`):** `nombre="Mario"`, `rol="alumno"`, redirige a `panel.php`.
- **Ej 6 (`privada.php`):** comprueba `usuario_id`, redirige a `login.php` + detener ejecución, si existe muestra `<h1>Zona privada</h1>`.
- **Ej 7 (`procesar_login.php`):** recibe `usuario` y `clave` por POST; credenciales `ana` y `1234`; regenera ID; guarda `usuario_id = 1` y `nombre = "Ana"` (A mayúscula); redirige a `panel.php` o `login.php?error=1`.
- **Ej 8 (`logout.php`):** inicia sesión, vacía `$_SESSION`, elimina cookie si se usan cookies, destruye sesión, redirige a `login.php`.
- **Ej 9 (`comprobar_sesion.php`):** clave `ultimo_acceso`, tiempo `10 * 60` (`600`), si supera el tiempo destruye sesión y redirige a `login.php?expirada=1`; si no, actualiza `ultimo_acceso`.
- **Ej 10 (`privada.php`):** inicia sesión, comprueba `usuario_id`, contador de visitas, muestra de forma segura (`htmlspecialchars`) nombre y contador, cambia `tema` por GET (`claro`/`oscuro`), enlace a `logout.php`.
