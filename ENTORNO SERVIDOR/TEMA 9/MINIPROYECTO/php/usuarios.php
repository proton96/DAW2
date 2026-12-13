<?php
/*
 * Sección de USUARIOS.
 * Su comportamiento depende del estado de sesión y del tipo de usuario:
 * 1. Sin iniciar sesión: formulario de registro (solo tipos "normal" o "socio", nunca "admin").
 * 2. Usuario "normal" o "socio": formulario relleno con sus datos para modificarlos
 *    (la contraseña nunca se muestra y el tipo de usuario no se puede modificar).
 * 3. Usuario "admin": listado completo de usuarios con botón para borrarlos.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
iniciarSesion();
$pdo = obtenerConexion();

$sesionUsuario = usuarioActual();
$error = obtenerFlash('error');
$exito = obtenerFlash('exito') ?? ($_GET['ok'] ?? null);

// Procesamiento de formularios POST según el estado/rol del usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // ------------------------------------------------------------------
    // CASO 1: REGISTRO DE NUEVO USUARIO (solo si NO ha iniciado sesión)
    // ------------------------------------------------------------------
    if ($accion === 'registrar' && !$sesionUsuario) {
        $login = trim($_POST['login'] ?? '');
        $nombreCompleto = trim($_POST['nombre_completo'] ?? '');
        $password = $_POST['password'] ?? '';
        $tipo = trim($_POST['tipo'] ?? '');

        // Validación estricta: no se permite crear usuarios admin desde el registro
        if ($login === '' || $nombreCompleto === '' || $password === '') {
            $error = 'Debes rellenar el login de usuario, el nombre completo y la contraseña.';
        } elseif (!in_array($tipo, ['normal', 'socio'], true)) {
            $error = 'Tipo de usuario no válido. Solo puedes registrarte como usuario "normal" o "socio".';
        } elseif (existeLoginUsuario($pdo, $login)) {
            $error = 'Ese login de usuario ya existe. Elige otro diferente.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (login, nombre_completo, password, tipo)
                 VALUES (:login, :nombre_completo, :password, :tipo)'
            );
            $stmt->execute([
                ':login'           => $login,
                ':nombre_completo' => $nombreCompleto,
                ':password'        => $hash,
                ':tipo'            => $tipo,
            ]);

            establecerFlash('exito', 'Usuario registrado correctamente. Ya puedes iniciar sesión.');
            header('Location: login.php');
            exit;
        }
    }

    // ------------------------------------------------------------------
    // CASO 2: MODIFICACIÓN DE DATOS PROPIOS (solo usuario normal o socio)
    // ------------------------------------------------------------------
    elseif ($accion === 'actualizar_perfil' && $sesionUsuario && in_array($sesionUsuario['tipo'], ['normal', 'socio'], true)) {
        $idUsuario = (int) $sesionUsuario['id'];
        $login = trim($_POST['login'] ?? '');
        $nombreCompleto = trim($_POST['nombre_completo'] ?? '');
        $passwordNueva = $_POST['password'] ?? '';

        if ($login === '' || $nombreCompleto === '') {
            $error = 'El login de usuario y el nombre completo son obligatorios.';
        } elseif (existeLoginUsuario($pdo, $login, $idUsuario)) {
            $error = 'Otro usuario ya está utilizando ese login. Elige uno distinto.';
        } else {
            // Nunca se modifica el campo "tipo" desde aquí
            if ($passwordNueva !== '') {
                $hash = password_hash($passwordNueva, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    'UPDATE usuarios
                     SET login = :login, nombre_completo = :nombre_completo, password = :password
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':login'           => $login,
                    ':nombre_completo' => $nombreCompleto,
                    ':password'        => $hash,
                    ':id'              => $idUsuario,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE usuarios
                     SET login = :login, nombre_completo = :nombre_completo
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':login'           => $login,
                    ':nombre_completo' => $nombreCompleto,
                    ':id'              => $idUsuario,
                ]);
            }

            // Actualizo los datos en la sesión activa
            $_SESSION['usuario']['login'] = $login;
            $_SESSION['usuario']['nombre_completo'] = $nombreCompleto;

            establecerFlash('exito', 'Tus datos de usuario se han actualizado correctamente.');
            header('Location: usuarios.php');
            exit;
        }
    }

    // ------------------------------------------------------------------
    // CASO 3: BORRADO DE USUARIOS (solo usuario admin)
    // ------------------------------------------------------------------
    elseif ($accion === 'borrar' && $sesionUsuario && $sesionUsuario['tipo'] === 'admin') {
        $idBorrar = (int) ($_POST['id'] ?? 0);

        if ($idBorrar <= 0) {
            $error = 'Usuario no válido para borrar.';
        } elseif ($idBorrar === (int) $sesionUsuario['id']) {
            $error = 'No puedes borrar tu propia cuenta de administrador.';
        } else {
            // Protejo también en SQL para que nunca se borre al único usuario admin
            $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = :id AND tipo <> "admin"');
            $stmt->execute([':id' => $idBorrar]);

            if ($stmt->rowCount() > 0) {
                establecerFlash('exito', 'Usuario eliminado correctamente.');
            } else {
                establecerFlash('error', 'No se pudo eliminar el usuario (no existe o es el administrador).');
            }
            header('Location: usuarios.php');
            exit;
        }
    } else {
        $error = 'Acción no permitida para tu sesión actual.';
    }
}

// Cargo los datos necesarios para la vista correspondiente
$datosPerfil = null;
$listaUsuarios = [];

if ($sesionUsuario && in_array($sesionUsuario['tipo'], ['normal', 'socio'], true)) {
    $datosPerfil = obtenerUsuarioPorId($pdo, (int) $sesionUsuario['id']);
} elseif ($sesionUsuario && $sesionUsuario['tipo'] === 'admin') {
    $listaUsuarios = obtenerTodosLosUsuarios($pdo);
}

renderCabecera('Usuarios', 'usuarios', $prefijoRuta);
?>

<?php if (!$sesionUsuario): ?>
    <!-- VISTA 1: USUARIO NO AUTENTICADO -> FORMULARIO DE REGISTRO -->
    <div class="cabecera-pagina">
        <div>
            <h1>Registro de Usuario</h1>
            <p>Crea tu cuenta eligiendo un login único y tu tipo de usuario (normal o socio).</p>
        </div>
    </div>

    <?php renderAlertas($exito, $error); ?>

    <div class="layout-dos-columnas layout-login">
        <section class="panel">
            <h2>Crear nueva cuenta</h2>
            <form action="usuarios.php" method="post" class="formulario">
                <input type="hidden" name="accion" value="registrar">

                <div class="campo">
                    <label for="login">Login de usuario</label>
                    <input type="text" id="login" name="login" required maxlength="50" autocomplete="username"
                           placeholder="Ej: ana.gomez"
                           value="<?= e($_POST['login'] ?? '') ?>">
                    <small class="nota-ayuda">Debe ser único: no puede haber dos usuarios con el mismo login.</small>
                </div>

                <div class="campo">
                    <label for="nombre_completo">Nombre completo</label>
                    <input type="text" id="nombre_completo" name="nombre_completo" required maxlength="120"
                           placeholder="Ej: Ana Gómez Pérez"
                           value="<?= e($_POST['nombre_completo'] ?? '') ?>">
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required maxlength="100" autocomplete="new-password"
                           placeholder="Introduce una contraseña segura">
                </div>

                <div class="campo">
                    <label for="tipo">Tipo de usuario</label>
                    <select id="tipo" name="tipo" required>
                        <option value="normal" <?= (($_POST['tipo'] ?? 'normal') === 'normal') ? 'selected' : '' ?>>
                            Normal (acceso a todas las secciones excepto Servicios)
                        </option>
                        <option value="socio" <?= (($_POST['tipo'] ?? '') === 'socio') ? 'selected' : '' ?>>
                            Socio (acceso a todas las secciones, incluyendo Servicios)
                        </option>
                    </select>
                    <small class="nota-ayuda">No se pueden registrar cuentas de administrador desde este formulario.</small>
                </div>

                <div class="acciones-formulario">
                    <button type="submit" class="btn btn-primario">Registrarme</button>
                    <a href="login.php" class="btn btn-contorno">Ya tengo cuenta (Iniciar sesión)</a>
                </div>
            </form>
        </section>

        <section class="panel panel-info-acceso">
            <h2>Información de registro</h2>
            <ul class="lista-permisos">
                <li>Tu contraseña se almacena cifrada en la base de datos mediante <code>password_hash()</code>.</li>
                <li>Solo existe una cuenta de tipo <strong>admin</strong> creada directamente en la base de datos (phpMyAdmin).</li>
                <li>Una vez registrado, podrás iniciar sesión y modificar tus propios datos desde esta misma sección.</li>
            </ul>
        </section>
    </div>

<?php elseif (in_array($sesionUsuario['tipo'], ['normal', 'socio'], true)): ?>
    <!-- VISTA 2: USUARIO NORMAL O SOCIO -> MODIFICAR SUS PROPIOS DATOS -->
    <div class="cabecera-pagina">
        <div>
            <h1>Mis Datos de Usuario</h1>
            <p>Consulta y actualiza tu información de cuenta. El tipo de usuario no se puede modificar y la contraseña actual nunca se muestra.</p>
        </div>
    </div>

    <?php renderAlertas($exito, $error); ?>

    <?php if ($datosPerfil): ?>
        <div class="layout-dos-columnas layout-login">
            <section class="panel">
                <h2>Editar mi perfil (#<?= (int) $datosPerfil['id'] ?>)</h2>
                <form action="usuarios.php" method="post" class="formulario">
                    <input type="hidden" name="accion" value="actualizar_perfil">

                    <div class="campo">
                        <label for="login">Login de usuario</label>
                        <input type="text" id="login" name="login" required maxlength="50"
                               value="<?= e($_POST['login'] ?? $datosPerfil['login']) ?>">
                    </div>

                    <div class="campo">
                        <label for="nombre_completo">Nombre completo</label>
                        <input type="text" id="nombre_completo" name="nombre_completo" required maxlength="120"
                               value="<?= e($_POST['nombre_completo'] ?? $datosPerfil['nombre_completo']) ?>">
                    </div>

                    <div class="campo">
                        <label for="password">Nueva contraseña (dejar vacío para mantener la actual)</label>
                        <input type="password" id="password" name="password" maxlength="100" autocomplete="new-password"
                               placeholder="•••••••• (oculta por seguridad)">
                    </div>

                    <div class="campo">
                        <label for="tipo_solo_lectura">Tipo de usuario (no modificable)</label>
                        <input type="text" id="tipo_solo_lectura" value="<?= e(ucfirst($datosPerfil['tipo'])) ?>" disabled readonly>
                    </div>

                    <div class="acciones-formulario">
                        <button type="submit" class="btn btn-primario">Guardar cambios</button>
                        <a href="../index.php" class="btn btn-contorno">Volver al inicio</a>
                    </div>
                </form>
            </section>

            <section class="panel panel-info-acceso">
                <h2>Resumen de permisos de tu cuenta</h2>
                <p>Has iniciado sesión como <strong><?= e($datosPerfil['nombre_completo']) ?></strong> con rol <span class="insignia"><?= e($datosPerfil['tipo']) ?></span>.</p>
                <ul class="lista-permisos">
                    <?php if ($datosPerfil['tipo'] === 'socio'): ?>
                        <li>Puedes acceder a <strong>todas las secciones</strong> del club, incluida <strong>Servicios</strong>.</li>
                    <?php else: ?>
                        <li>Puedes acceder a todas las secciones del club <strong>excepto Servicios</strong>.</li>
                    <?php endif; ?>
                    <li>Puedes cambiar tu login (si está libre), tu nombre completo y tu contraseña.</li>
                    <li>El tipo de usuario está bloqueado y no puede modificarse.</li>
                </ul>
            </section>
        </div>
    <?php else: ?>
        <section class="panel">
            <p class="estado-vacio">No se han encontrado los datos de tu cuenta en la base de datos.</p>
        </section>
    <?php endif; ?>

<?php else: ?>
    <!-- VISTA 3: USUARIO ADMIN -> LISTADO DE USUARIOS CON BOTÓN DE BORRADO -->
    <div class="cabecera-pagina">
        <div>
            <h1>Gestión de Usuarios (Administrador)</h1>
            <p>Listado completo de usuarios registrados en la aplicación. Puedes eliminar cuentas de tipo normal o socio.</p>
        </div>
    </div>

    <?php renderAlertas($exito, $error); ?>

    <section class="panel">
        <div class="barra-busqueda-panel">
            <h2>Usuarios registrados (<?= count($listaUsuarios) ?>)</h2>
            <span class="insignia">Panel de administrador</span>
        </div>

        <?php if (empty($listaUsuarios)): ?>
            <p class="estado-vacio">No hay usuarios registrados en la base de datos.</p>
        <?php else: ?>
            <div class="tabla-responsiva">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Login de usuario</th>
                            <th>Nombre completo</th>
                            <th>Contraseña</th>
                            <th>Tipo de usuario</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listaUsuarios as $u): ?>
                            <tr>
                                <td>#<?= (int) $u['id'] ?></td>
                                <td><code><?= e($u['login']) ?></code></td>
                                <td><strong><?= e($u['nombre_completo']) ?></strong></td>
                                <td><span class="texto-tenue" title="Contraseña cifrada con password_hash">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span></td>
                                <td>
                                    <span class="badge-tipo badge-tipo-<?= e($u['tipo']) ?>">
                                        <?= e(ucfirst($u['tipo'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['tipo'] === 'admin' || (int) $u['id'] === (int) $sesionUsuario['id']): ?>
                                        <span class="etiqueta-bloqueo">Administrador (protegido)</span>
                                    <?php else: ?>
                                        <form action="usuarios.php" method="post" class="form-inline-borrar"
                                              data-confirmar="¿Seguro que deseas borrar al usuario '<?= e($u['login']) ?>'?">
                                            <input type="hidden" name="accion" value="borrar">
                                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                            <button type="submit" class="btn btn-peligro btn-sm">Borrar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php
renderPie($prefijoRuta);
