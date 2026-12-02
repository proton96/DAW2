# Práctica 3 — Reto Final (Diapositiva 19 + Ampliación)

Construye desde cero esta miniaplicación aplicando **todas** las buenas prácticas del PDF actualizado (`DWES_Unidad10_Manejo_de_Sesiones_Actualizada.pdf`).

## Requisitos mínimos
1. **`config_sesion.php`** (incluir al inicio de cada archivo antes de cualquier HTML):
   - Configura la cookie de sesión con `session_set_cookie_params([...])`:
     - `'lifetime' => 0`, `'path' => '/'`, `'httponly' => true`, `'samesite' => 'Lax'`
     - `'secure' => false` mientras pruebas en `http://localhost` (y ten claro que en producción HTTPS / examen va `'secure' => true`).
   - Inicia sesión de forma segura con `if (session_status() === PHP_SESSION_NONE) { session_start(); }`.
2. **`login.php`**:
   - Formulario `POST` con `usuario` y `password`.
   - Valida contra credenciales fijas (por ejemplo: `admin` / `1234` con rol `admin`, y `ana` / `1234` con rol `alumna`).
   - Si las credenciales son correctas:
     - `session_regenerate_id(true);`
     - Guarda `$_SESSION['usuario_id']`, `$_SESSION['nombre']`, `$_SESSION['rol']`, `$_SESSION['ultimo_acceso'] = time();`
     - Redirige a `panel.php` y ejecuta `exit;`.
   - Si son incorrectas, muestra un mensaje de error claro (escapado).
   - Si llega `?expirada=1`, muestra un aviso: *"Tu sesión ha caducado por inactividad."*
3. **`panel.php`** (zona privada):
   - Comprueba si existe `$_SESSION['usuario_id']`. Si no existe, redirige a `login.php` y `exit;`.
   - **Ampliación (caducidad):** Comprueba `$_SESSION['ultimo_acceso']`. Si han pasado más de 10 minutos (`10 * 60`, prueba primero con `10` segundos para verificarlo), limpia `$_SESSION = []`, borra la cookie, ejecuta `session_destroy()` y redirige a `login.php?expirada=1` + `exit;`. Si no ha caducado, actualiza `$_SESSION['ultimo_acceso'] = time();`.
   - Incrementa un contador de visitas en sesión (`$_SESSION['visitas']`).
   - Muestra `nombre`, `rol` y `visitas` escapando los datos con `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
   - Muestra un bloque extra solo si `$_SESSION['rol'] === 'admin'`.
   - Incluye enlace o botón `POST` hacia `logout.php`.
4. **`logout.php`**:
   - Cierre completo en 3 pasos: `$_SESSION = []`, eliminar cookie de sesión si `ini_get('session.use_cookies')`, `session_destroy()`.
   - Redirige a `login.php` y `exit;`.

## Cómo probarlo
```bash
php -S localhost:8000
```
Abre `http://localhost:8000/login.php` (y prueba acceder directamente a `panel.php` en una ventana de incógnito para confirmar que te redirige a `login.php`).
