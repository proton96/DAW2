<?php
/*
 * Sección ACCEDER.
 * Permite autenticarse en la aplicación tanto al Administrador (id = 0, usuario = admin)
 * como a los socios/clientes (id > 0) verificando la contraseña con password_verify().
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
iniciarSesion();

// Si ya tiene sesión iniciada, lo redirijo directamente a Inicio
if (estaAutenticado()) {
    header('Location: ../index.php');
    exit;
}

$pdo = obtenerConexion();
$error = obtenerFlash('error');
$exito = obtenerFlash('exito');
$usuarioIntroducido = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioIntroducido = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuarioIntroducido === '' || $password === '') {
        $error = 'Introduce tu nombre de usuario y tu contraseña para acceder.';
    } else {
        $cuenta = obtenerCuentaPorUsuario($pdo, $usuarioIntroducido);

        if (!$cuenta || !password_verify($password, $cuenta['password'])) {
            $error = 'El nombre de usuario o la contraseña no son correctos.';
        } else {
            // Regenero el ID de sesión al autenticar por seguridad
            session_regenerate_id(true);

            $esAdministrador = ((int) $cuenta['id'] === 0);
            $_SESSION['usuario'] = [
                'id'      => (int) $cuenta['id'],
                'nombre'  => $cuenta['nombre'],
                'usuario' => $cuenta['usuario'],
                'rol'     => $esAdministrador ? 'admin' : 'socio',
                'foto'    => $cuenta['foto'],
            ];

            if ($esAdministrador) {
                establecerFlash('exito', 'Has accedido como Administrador del club.');
            } else {
                establecerFlash('exito', '¡Bienvenido/a de nuevo, ' . $cuenta['nombre'] . '!');
            }

            header('Location: ../index.php');
            exit;
        }
    }
}

renderCabecera('Acceder', 'acceder', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Acceder a tu zona privada</h1>
        <p>Identifícate con tu nombre de usuario y contraseña para gestionar el club o consultar tus citas y datos personales.</p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<div class="layout-dos-columnas layout-login">
    <section class="panel">
        <h2>Inicio de sesión</h2>
        <form action="acceder.php" method="post" class="formulario">
            <div class="campo">
                <label for="usuario">Nombre de usuario</label>
                <input type="text" id="usuario" name="usuario" required maxlength="50" autocomplete="username"
                       placeholder="Ej: admin o laura.m"
                       value="<?= e($usuarioIntroducido) ?>">
            </div>

            <div class="campo">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required autocomplete="current-password"
                       placeholder="Introduce tu contraseña">
            </div>

            <div class="acciones-formulario">
                <button type="submit" class="btn btn-primario">Acceder</button>
                <a href="../index.php" class="btn btn-contorno">Volver al inicio</a>
            </div>
        </form>
    </section>

    <section class="panel panel-info-acceso">
        <h2>Perfiles de acceso</h2>
        <ul class="lista-permisos">
            <li><strong>Administrador:</strong> gestión completa de socios, servicios, noticias, citas y productos, más lectura de testimonios.</li>
            <li><strong>Socio / Cliente:</strong> consulta de servicios, noticias, catálogo de productos, calendario de <em>Mis citas</em>, publicación de testimonios y edición de <em>Mis datos personales</em>.</li>
        </ul>
        <div class="caja-credenciales">
            <h3>Credenciales de prueba</h3>
            <p><strong>Administrador:</strong> <code>admin</code> / <code>admin</code></p>
            <p><strong>Socio de ejemplo:</strong> <code>laura.m</code> / <code>club1234</code></p>
            <p><strong>Otros socios:</strong> <code>carlos.r</code>, <code>elena.t</code>, <code>javier.m</code>, <code>sofia.h</code>, <code>miguel.c</code> (clave: <code>club1234</code>)</p>
        </div>
    </section>
</div>

<?php
renderPie($prefijoRuta);
