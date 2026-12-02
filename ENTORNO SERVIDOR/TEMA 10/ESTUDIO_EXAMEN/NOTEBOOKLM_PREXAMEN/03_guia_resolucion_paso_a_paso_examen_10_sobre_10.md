# Fuente Examen 3: Guía Paso a Paso y Soluciones Modelo 10/10 para `Examen.pdf`

Esta fuente explica **cómo resolver cada uno de los 10 ejercicios del examen** cumpliendo el 100 % de la rúbrica (funcionamiento, seguridad y ausencia de avisos), más las **4 plantillas mentales** que debes memorizar.

---

## Las 4 plantillas mentales que resuelven TODO el examen

1. **Patrón A — Lectura segura + escapado HTML (Ej 2, 3, 4, 5, 10):**
   ```php
   session_start();
   $valor = $_SESSION['clave'] ?? 'valor_por_defecto';
   echo htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
   ```
2. **Patrón B — Guardián de página privada (Ej 6, 9, 10):**
   ```php
   if (session_status() === PHP_SESSION_NONE) {
       session_start();
   }
   if (!isset($_SESSION['usuario_id'])) {
       header('Location: login.php');
       exit;
   }
   ```
3. **Patrón C — Login seguro (Ej 7):**
   - Validar credenciales -> `session_regenerate_id(true)` -> guardar datos mínimos (`usuario_id`, `nombre`, `ultimo_acceso`) -> `header('Location: panel.php'); exit;`.
   - En fallo -> `header('Location: login.php?error=1'); exit;`.
4. **Patrón D — Destrucción completa de sesión (Ej 8 y rama expirada de Ej 9):**
   ```php
   $_SESSION = [];
   if (ini_get('session.use_cookies')) {
       $p = session_get_cookie_params();
       setcookie(
           session_name(),
           '',
           time() - 42000,
           $p['path'],
           $p['domain'],
           $p['secure'],
           $p['httponly']
       );
   }
   session_destroy();
   ```

---

## Soluciones modelo comentadas de los ejercicios clave y corregidos

### Ej 1 (`inicio.php`) — 0.5 pts
```php
<?php
session_start();
$_SESSION['usuario'] = 'Lucía';
```
*(No hace falta imprimir nada a menos que quieras confirmar visualmente con un mensaje sencillo después de guardar).*

### Ej 2 (`perfil.php`) — 0.75 pts
```php
<?php
session_start();
$usuario = $_SESSION['usuario'] ?? 'Invitado';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Perfil</title>
</head>
<body>
    <p>Usuario: <?= htmlspecialchars($usuario, ENT_QUOTES, 'UTF-8') ?></p>
</body>
</html>
```

### Ej 6 (`privada.php`) — 1 punto (Corregido sobre el código de partida)
```php
<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
?>
<h1>Zona privada</h1>
```
**Por qué funciona:** Comprueba antes de cualquier salida HTML. Si no hay `usuario_id`, envía la cabecera `Location: login.php` y detiene el script con `exit;` para que nunca se envíe `<h1>Zona privada</h1>`.

### Ej 7 (`login.php` + `procesar_login.php`) — 1.25 puntos (Corregido)

**`login.php` (para probar el formulario):**
```php
<?php
$hayError = isset($_GET['error']);
$expirada = isset($_GET['expirada']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
</head>
<body>
    <?php if ($hayError): ?>
        <p>Usuario o clave incorrectos.</p>
    <?php endif; ?>
    <?php if ($expirada): ?>
        <p>Tu sesión ha caducado por inactividad.</p>
    <?php endif; ?>

    <form action="procesar_login.php" method="POST">
        <label for="usuario">Usuario:</label>
        <input type="text" id="usuario" name="usuario" required>

        <label for="clave">Clave:</label>
        <input type="password" id="clave" name="clave" required>

        <button type="submit">Entrar</button>
    </form>
</body>
</html>
```

**`procesar_login.php`:**
```php
<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$usuario = $_POST['usuario'] ?? '';
$clave = $_POST['clave'] ?? '';

if ($usuario === 'ana' && $clave === '1234') {
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = 1;
    $_SESSION['nombre'] = 'Ana';
    $_SESSION['ultimo_acceso'] = time();

    header('Location: panel.php');
    exit;
} else {
    header('Location: login.php?error=1');
    exit;
}
```
**Puntos clave corregidos:** `name="usuario"` coincide con `$_POST['usuario']`, comparación estricta `===`, `nombre = 'Ana'`, llaves `{}` en el `else`, `exit;` en todas las redirecciones y cero HTML en `procesar_login.php`.

### Ej 9 (`comprobar_sesion.php`) — 1.25 puntos (Corregido)
```php
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$tiempoMaximo = 10 * 60; // 10 minutos

if (isset($_SESSION['ultimo_acceso']) && (time() - $_SESSION['ultimo_acceso']) > $tiempoMaximo) {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $p['path'],
            $p['domain'],
            $p['secure'],
            $p['httponly']
        );
    }

    session_destroy();
    header('Location: login.php?expirada=1');
    exit;
}

$_SESSION['ultimo_acceso'] = time();
```
**Puntos clave corregidos:** `Location:` con dos puntos, `session_destroy();` ejecutado antes de redirigir, y `session_status()` para poder usarlo con `require_once` dentro de otras páginas protegidas.

### Ej 10 (`privada.php`) — 1.5 puntos (Solución completa)
```php
<?php
session_start();

// 1. Control de acceso
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

// (Opcional si integras el Ej 9: puedes hacer require_once 'comprobar_sesion.php'; en lugar de las líneas anteriores)

// 2. Contador de visitas
$_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) + 1;

// 3. Preferencia de tema por GET (lista blanca)
$temasPermitidos = ['claro', 'oscuro'];
$temaGet = $_GET['tema'] ?? null;
if (in_array($temaGet, $temasPermitidos, true)) {
    $_SESSION['tema'] = $temaGet;
}
$tema = $_SESSION['tema'] ?? 'claro';

// 4. Datos seguros para mostrar en HTML
$nombre = htmlspecialchars($_SESSION['nombre'] ?? 'Usuario', ENT_QUOTES, 'UTF-8');
$visitas = (int) $_SESSION['visitas'];
$temaSeguro = htmlspecialchars($tema, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Zona privada</title>
</head>
<body>
    <h1>Zona privada</h1>
    <p>Bienvenida, <?= $nombre ?></p>
    <p>Visitas en esta sesión: <?= $visitas ?></p>
    <p>Tema actual: <?= $temaSeguro ?></p>

    <p>
        Cambiar tema:
        <a href="?tema=claro">Claro</a> |
        <a href="?tema=oscuro">Oscuro</a>
    </p>

    <p><a href="logout.php">Cerrar sesión</a></p>
</body>
</html>
```

---

## Checklist final de últimos 5 minutos en el examen
1. ¿Todos los archivos con `$_SESSION` llaman a `session_start()` **antes** de cualquier HTML o espacio en blanco?
2. ¿Cada `header('Location: ...')` lleva sus dos puntos `:` y va seguido de `exit;`?
3. ¿Los atributos `name=""` de los formularios coinciden exactamente con las claves de `$_POST[...]`?
4. ¿En `logout.php` y en el timeout haces los 3 pasos (`$_SESSION = []`, `setcookie`, `session_destroy()`)?
5. ¿Has usado `isset()` o `??` para evitar *Undefined array key*?
6. ¿Has escapado las variables impresas en HTML con `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`?
7. ¿Los textos/claves literales coinciden exactamente (`"Lucía"`, `"Invitado"`, `"Ana"`, `usuario_id`, `ultimo_acceso`, `login.php?error=1`, `login.php?expirada=1`)?
