# Fuente Examen 2: Tu Código Actual (`PREXAMEN/ej1`–`ej10`) y Auditoría de Fallos vs `Examen.pdf`

Este documento recoge exactamente el código que has escrito en `ESTUDIO_EXAMEN/PREXAMEN/` y lo compara contra los requisitos y rúbrica de `Examen.pdf` para que NotebookLM te ayude a corregir **tus fallos reales**.

---

## Resumen de diagnóstico (Puntuación estimada si lo entregases así)
- **Correctos o casi perfectos:** `ej3`, `ej4`, `ej5`, `ej8` (y `ej1`, `ej2` con detalles mínimos de mayúsculas/tildes).
- **Con fallos graves o incompletos (donde pierdes ~4.5 puntos):**
  - **`ej6/privada.php`**: No protege el acceso ni comprueba `usuario_id` (es una copia de `ej5/panel.php`).
  - **`ej7/login.php` + `ej7/procesar_login.php`**: El `name="nombre"` del input no coincide con `$_POST['usuario']`, falta `exit;` en el `else`, sobra HTML vacío abajo y guarda `'ana'` en minúscula en vez de `'Ana'`.
  - **`ej9/comprobar_sesion.php`**: Tiene un error de sintaxis HTTP (`header('Location login.php?expirada=1')` sin `:`) y **falta `session_destroy()`**.
  - **`ej10/privada.php`**: Está sin hacer (solo tiene un comentario).

---

## Análisis ejercicio por ejercicio

### Ejercicio 1 (`ej1/inicio.php`) — 0.5 pts
**Tu código:**
```php
<?php 
session_start();

$_SESSION['usuario'] = 'Lucia';

echo "Sesión iniciada";

?>
```
- **Qué hace bien:** Inicia sesión y guarda la clave `'usuario'`.
- **Qué debes ajustar:** El enunciado pide `"Lucía"` con tilde (`'Lucía'`).

---

### Ejercicio 2 (`ej2/perfil.php`) — 0.75 pts
**Tu código:**
```php
<?php 
session_start();

$nombre = $_SESSION['usuario'] ?? 'invitado';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EJ 2 -Perfil</title>
</head>
<body>
    <p>Usuario: <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></p>
</body>
</html>
```
- **Qué hace bien:** Usa `session_start()`, operador de fusión nula `??` (evita *Undefined array key*) y escapa salida con `htmlspecialchars`.
- **Qué debes ajustar:** El enunciado pide `"Invitado"` con mayúscula inicial (`'Invitado'`).

---

### Ejercicio 3 (`ej3/contador.php`) — 0.75 pts
**Tu código:**
```php
<?php 
session_start();

$_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) +1;

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contador</title>
</head>
<body>
    <p>Has visitado esta página <?= $_SESSION['visitas']?> veces.</p>
</body>
</html>
```
- **Valoración:** **Correcto (0.75/0.75).** La primera visita muestra `1`, la segunda `2`, sin avisos de PHP.

---

### Ejercicio 4 (`ej4/tema.php`) — 0.75 pts
**Tu código:**
```php
<?php 
session_start();
$temasPermitidos = ['claro','oscuro'];
$temaRecibido = $_GET['tema'] ?? null;

if (in_array($temaRecibido, $temasPermitidos, true)){
    $_SESSION['tema'] =  $temaRecibido;
}

$temaActual = $_SESSION['tema'] ?? 'claro';

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tema</title>
</head>
<body>
    <p>Tema actual: <?= htmlspecialchars($temaActual, ENT_QUOTES, 'UTF-8') ?></p>
    <a href="?tema=claro">Tema claro</a>
    <a href="?tema=oscuro">Tema oscuro</a>

</body>
</html>
```
- **Valoración:** **Excelente (0.75/0.75).** Valida lista blanca estricta con `in_array(..., true)`, maneja valor por defecto `'claro'` y escapa salida HTML.

---

### Ejercicio 5 (`ej5/guardar.php` y `ej5/panel.php`) — 1 punto
**Tu código en `guardar.php`:**
```php
<?php 
session_start();

$_SESSION['nombre'] = "Mario";
$_SESSION['rol'] = 'alumno';

header('Location: panel.php');
exit;

?>
```
**Tu código en `panel.php`:**
```php
<?php 
session_start();

$nombre = $_SESSION['nombre'] ?? 'Desconocido';
$rol = $_SESSION['rol'] ?? 'Sin rol';

?>
<!DOCTYPE html>
...
<body>
    <p>Nombre: <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></p>
    <p>Rol: <?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?></p>
</body>
</html>
```
- **Valoración:** **Correcto (1.0/1.0).** Guarda ambos datos, redirige con `exit;` y los muestra de forma segura sin avisos.

---

### Ejercicio 6 (`ej6/privada.php`) — 1 punto [FALLO GRAVE]
**Tu código actual:**
```php
<?php 
session_start();

$nombre = $_SESSION['nombre'] ?? 'Desconocido';
$rol = $_SESSION['rol'] ?? 'Sin rol';

?>
<!DOCTYPE html>
...
<body>
    <p>Nombre: <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></p>
    <p>Rol: <?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?></p>
</body>
</html>
```
- **Qué pide `Examen.pdf`:** Partiendo de:
  ```php
  <?php
  // Completa aquí
  ?>
  <h1>Zona privada</h1>
  ```
  Debes comprobar si **no existe `usuario_id`** en `$_SESSION`; en ese caso **redirigir a `login.php` y detener la ejecución (`exit;`)**. Si existe, mostrar `"Zona privada"`.
- **Por qué suspende este archivo:** No hay `if (!isset($_SESSION['usuario_id']))`, no hay `header('Location: login.php'); exit;`, y tampoco muestra `<h1>Zona privada</h1>`.

---

### Ejercicio 7 (`ej7/login.php` y `ej7/procesar_login.php`) — 1.25 puntos [BUGS CRÍTICOS]
**Tu código en `ej7/login.php`:**
```php
<?php 
$hayError = $_GET['error'] ?? '';
?>
...
    <?php if ($hayError):?>
        <p>Error login</p>
    <?php endif; ?>
    <form action="procesar_login.php" method="POST">
        <label for="usuario"></label>
        <input type="text" name="nombre" required>
        <label for="clave"></label>
        <input type="password" name="clave" required>
        <button type="submit">Enviar</button>
    </form>
```
**Tu código en `ej7/procesar_login.php`:**
```php
<?php 
session_start();

$usuario = $_POST['usuario'] ?? '';
$clave = $_POST['clave'] ?? '';

if ($usuario === 'ana' && $clave == '1234'){
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = 1;
    $_SESSION['nombre'] = 'ana';
    $_SESSION['ultimo_acceso'] = time();

    header('Location: panel.php');
    exit;
} else 

header('Location: login.php?error=1');
?>

<!DOCTYPE html>
... (HTML vacío innecesario debajo)
```
- **Errores detectados:**
  1. **Desajuste mortal entre formulario y PHP:** `login.php` envía `name="nombre"`, pero `procesar_login.php` lee `$_POST['usuario']`. Al probarlo juntos, `$usuario` siempre vale `''` y nunca hace login. (Deben coincidir en `usuario`, tal como pide el enunciado).
  2. **Comparación no estricta:** `$clave == '1234'` debe ser `$clave === '1234'`.
  3. **Valor de `nombre`:** El enunciado pide `nombre="Ana"` (con `A` mayúscula), y pusiste `'ana'`.
  4. **Falta de `{}` y `exit;` en el `else`:** Tras `header('Location: login.php?error=1');` falta `exit;`, y el `<!DOCTYPE html>...` debajo sobra completamente en un archivo de solo redirección.
  5. **Extra recomendable:** Verificar `if ($_SERVER['REQUEST_METHOD'] !== 'POST')` para rechazar peticiones GET directas a `procesar_login.php`, y en `login.php` contemplar `?expirada=1` para probar el Ej 9. *(Nota: guardar `$_SESSION['ultimo_acceso'] = time()` como hiciste está muy bien para conectarlo con el Ej 9).*

---

### Ejercicio 8 (`ej8/logout.php`) — 1.25 puntos
**Tu código:**
```php
<?php 
session_start();

$_SESSION = [];

if (ini_get('session.use_cookies')){
    $parametros = session_get_cookie_params();
    setcookie(session_name(),
    '',
    time() - 42000,
    $parametros['path'],
    $parametros['domain'],
    $parametros['secure'],
    $parametros['httponly']
    );
}
session_destroy();

header('Location: login.php');
exit;
?>
```
- **Valoración:** **Perfecto (1.25/1.25).** Cumple los 3 pasos completos + redirección + `exit`.

---

### Ejercicio 9 (`ej9/comprobar_sesion.php`) — 1.25 puntos [2 BUGS CRÍTICOS]
**Tu código:**
```php
<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
$tiempoMaximo = 10 * 60;
$ultimoAcceso = $_SESSION['ultimo_acceso'] ?? time();

if ((time() - $ultimoAcceso) > $tiempoMaximo) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parametros['path'],
            $parametros['domain'],
            $parametros['secure'],
            $parametros['httponly']
        );
    }
    header('Location login.php?expirada=1');
    exit;
}

$_SESSION['ultimo_acceso'] = time();
```
- **Errores detectados:**
  1. **Falta los dos puntos `:` en `header()` (línea 25):** Pusiste `'Location login.php?expirada=1'` en lugar de `'Location: login.php?expirada=1'`. Esto **rompe la redirección**.
  2. **Falta `session_destroy();` (antes del `header`):** Vaciaste `$_SESSION` y borraste la cookie, pero no destruiste la sesión en el servidor como exige el enunciado.
  3. **Buena práctica extra para reutilización:** Si `comprobar_sesion.php` se incluye desde otro archivo que ya hizo `session_start()`, usar `if (session_status() === PHP_SESSION_NONE) { session_start(); }` evita warnings.

---

### Ejercicio 10 (`ej10/privada.php`) — 1.5 puntos [PENDIENTE]
**Tu código actual:**
```php
<?php
// hacer todo lo anterior pero con los nuevos criterios puestos en el ejercicio.
```
- **Qué falta:** Construir todo el archivo `privada.php` integrando:
  1. `session_start()` (o `require_once 'comprobar_sesion.php'` si se integra con Ej 9).
  2. Comprobación de `$_SESSION['usuario_id']` (si no existe -> `header('Location: login.php'); exit;`).
  3. Incremento del contador de visitas en sesión (`$_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) + 1;`).
  4. Preferencia de tema por GET (`claro` / `oscuro`) validada con lista blanca y valor por defecto `claro`.
  5. Lectura segura de nombre (`$_SESSION['nombre'] ?? 'Usuario'`) y salida escapada con `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
  6. Enlace a `logout.php` (y enlaces `?tema=claro` / `?tema=oscuro`).
