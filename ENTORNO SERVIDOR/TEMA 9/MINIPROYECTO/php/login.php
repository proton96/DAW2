<?php
/*
 * Sección de INICIO DE SESIÓN.
 * Verifica el login de usuario y la contraseña contra la tabla usuarios
 * utilizando password_verify() sobre los hashes guardados con password_hash().
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
iniciarSesion();

// Si ya tiene sesión iniciada, lo mando directamente a la portada
if (estaAutenticado()) {
    header('Location: ../index.php');
    exit;
}

$pdo = obtenerConexion();
$error = obtenerFlash('error');
$exito = obtenerFlash('exito') ?? ($_GET['ok'] ?? null);
$loginIntroducido = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginIntroducido = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($loginIntroducido === '' || $password === '') {
        $error = 'Introduce tu login de usuario y tu contraseña.';
    } else {
        $usuario = obtenerUsuarioPorLogin($pdo, $loginIntroducido);

        if (!$usuario || !password_verify($password, $usuario['password'])) {
            $error = 'Login de usuario o contraseña incorrectos.';
        } else {
            // Regenero el ID de sesión al autenticar por seguridad
            session_regenerate_id(true);
            $_SESSION['usuario'] = [
                'id'              => (int) $usuario['id'],
                'login'           => $usuario['login'],
                'nombre_completo' => $usuario['nombre_completo'],
                'tipo'            => $usuario['tipo'],
            ];

            establecerFlash(
                'exito',
                'Bienvenido, ' . $usuario['nombre_completo'] . ' (sesión iniciada como ' . $usuario['tipo'] . ').'
            );
            header('Location: ../index.php');
            exit;
        }
    }
}

renderCabecera('Iniciar sesión', 'login', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Iniciar sesión</h1>
        <p>Accede con tu cuenta de usuario para utilizar las secciones del club según tus permisos.</p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<div class="layout-dos-columnas layout-login">
    <section class="panel">
        <h2>Acceso de usuarios</h2>
        <form action="login.php" method="post" class="formulario">
            <div class="campo">
                <label for="login">Login de usuario</label>
                <input type="text" id="login" name="login" required maxlength="50" autocomplete="username"
                       placeholder="Ej: admin, socio1 o normal1"
                       value="<?= e($loginIntroducido) ?>">
            </div>

            <div class="campo">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required autocomplete="current-password"
                       placeholder="Introduce tu contraseña">
            </div>

            <div class="acciones-formulario">
                <button type="submit" class="btn btn-primario">Entrar</button>
                <a href="usuarios.php" class="btn btn-contorno">¿No tienes cuenta? Regístrate</a>
            </div>
        </form>
    </section>

    <section class="panel panel-info-acceso">
        <h2>Permisos por tipo de usuario</h2>
        <ul class="lista-permisos">
            <li><strong>admin</strong>: acceso completo a todas las secciones y gestión/borrado de usuarios en la sección Usuarios.</li>
            <li><strong>socio</strong>: acceso a todas las secciones (incluyendo <em>Servicios</em>) y edición de sus propios datos en Usuarios.</li>
            <li><strong>normal</strong>: acceso a todas las secciones <strong>excepto Servicios</strong> y edición de sus propios datos en Usuarios.</li>
        </ul>
        <div class="caja-credenciales">
            <h3>Usuarios de prueba precargados</h3>
            <p><code>admin</code> / <code>admin</code> (tipo <strong>admin</strong>)</p>
            <p><code>socio1</code> / <code>1234</code> (tipo <strong>socio</strong>)</p>
            <p><code>normal1</code> / <code>1234</code> (tipo <strong>normal</strong>)</p>
        </div>
    </section>
</div>

<?php
renderPie($prefijoRuta);
