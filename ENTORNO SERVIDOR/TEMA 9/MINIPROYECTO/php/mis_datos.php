<?php
/*
 * Sección MIS DATOS PERSONALES (exclusiva para Socio/Cliente).
 * - El Administrador y los usuarios anónimos son redirigidos.
 * - El socio puede consultar todos los datos que el club guarda de él.
 * - Solo puede modificar: teléfono, foto y contraseña (cifrada con password_hash()).
 * - Nunca puede modificar DNI, nombre ni nombre de usuario (protegido en UI y servidor).
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
requerirSocio($prefijoRuta);

$pdo = obtenerConexion();
$usuarioSesion = usuarioActual();
$idSocio = (int) $usuarioSesion['id'];

$error = obtenerFlash('error');
$exito = obtenerFlash('exito');

$socio = obtenerSocioPorId($pdo, $idSocio);
if (!$socio) {
    establecerFlash('error', 'No se han encontrado los datos de tu cuenta.');
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $telefono = trim($_POST['telefono'] ?? '');
    $passwordNueva = $_POST['password_nueva'] ?? '';
    $passwordConfirmar = $_POST['password_confirmar'] ?? '';

    if ($telefono === '') {
        $error = 'El teléfono no puede quedar vacío.';
    } elseif ($passwordNueva !== '' && $passwordNueva !== $passwordConfirmar) {
        $error = 'La nueva contraseña y su confirmación no coinciden.';
    } elseif ($passwordNueva !== '' && strlen($passwordNueva) < 4) {
        $error = 'La nueva contraseña debe tener al menos 4 caracteres.';
    } else {
        $errorFoto = null;
        $rutaFoto = procesarSubidaImagen(
            $_FILES['foto'] ?? [],
            'socios',
            $prefijoRuta,
            $socio['foto'] ?: 'imagenes/socios/default.svg',
            $errorFoto
        );

        if ($errorFoto !== null) {
            $error = $errorFoto;
        } else {
            // En servidor solo se actualizan teléfono, foto y (opcionalmente) password.
            // DNI, nombre y nombre de usuario nunca se modifican.
            if ($passwordNueva !== '') {
                $hash = password_hash($passwordNueva, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    'UPDATE socio
                     SET telefono = :telefono, foto = :foto, password = :password
                     WHERE id = :id AND id <> 0'
                );
                $stmt->execute([
                    ':telefono' => $telefono,
                    ':foto'     => $rutaFoto,
                    ':password' => $hash,
                    ':id'       => $idSocio,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE socio
                     SET telefono = :telefono, foto = :foto
                     WHERE id = :id AND id <> 0'
                );
                $stmt->execute([
                    ':telefono' => $telefono,
                    ':foto'     => $rutaFoto,
                    ':id'       => $idSocio,
                ]);
            }

            // Mantengo la foto sincronizada en la sesión
            $_SESSION['usuario']['foto'] = $rutaFoto;

            establecerFlash('exito', 'Tus datos personales se han actualizado correctamente.');
            header('Location: mis_datos.php');
            exit;
        }
    }
}

renderCabecera('Mis datos personales', 'mis_datos', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Mis Datos Personales</h1>
        <p>Consulta la ficha que el club tiene registrada de ti. Puedes actualizar tu teléfono, tu foto de perfil y tu contraseña.</p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<div class="layout-dos-columnas">
    <!-- Ficha completa de solo lectura -->
    <section class="panel">
        <h2>Ficha de socio #<?= (int) $socio['id'] ?></h2>

        <div class="perfil-cabecera">
            <img src="<?= e($prefijoRuta . ($socio['foto'] ?: 'imagenes/socios/default.svg')) ?>"
                 alt="Foto de <?= e($socio['nombre']) ?>"
                 class="perfil-avatar-grande">
            <div>
                <h3><?= e($socio['nombre']) ?></h3>
                <p class="texto-tenue">Usuario: <code><?= e($socio['usuario']) ?></code></p>
                <span class="insignia">Socio activo</span>
            </div>
        </div>

        <dl class="ficha-datos-lista">
            <div class="ficha-dato-fila">
                <dt>DNI / NIE</dt>
                <dd><code><?= e($socio['dni'] ?: 'No registrado') ?></code></dd>
            </div>
            <div class="ficha-dato-fila">
                <dt>Nombre completo</dt>
                <dd><?= e($socio['nombre']) ?></dd>
            </div>
            <div class="ficha-dato-fila">
                <dt>Nombre de usuario</dt>
                <dd><code><?= e($socio['usuario']) ?></code></dd>
            </div>
            <div class="ficha-dato-fila">
                <dt>Edad</dt>
                <dd><?= $socio['edad'] !== null ? ((int) $socio['edad'] . ' años') : 'No indicada' ?></dd>
            </div>
            <div class="ficha-dato-fila">
                <dt>Teléfono</dt>
                <dd><strong><?= e($socio['telefono']) ?></strong></dd>
            </div>
            <div class="ficha-dato-fila">
                <dt>Correo electrónico</dt>
                <dd><?= e($socio['email'] ?: 'No indicado') ?></dd>
            </div>
            <div class="ficha-dato-fila">
                <dt>Dirección</dt>
                <dd><?= e($socio['direccion'] ?: 'No indicada') ?></dd>
            </div>
        </dl>

        <p class="nota-ayuda">Por seguridad, los campos <strong>DNI</strong>, <strong>Nombre</strong> y <strong>Nombre de usuario</strong> solo pueden ser modificados por el Administrador del club.</p>
    </section>

    <!-- Formulario de edición restringida (solo teléfono, foto y contraseña) -->
    <section class="panel">
        <h2>Actualizar mis datos permitidos</h2>
        <form action="mis_datos.php" method="post" enctype="multipart/form-data" class="formulario">
            <div class="fila-campos">
                <div class="campo">
                    <label for="dni_bloqueado">DNI (no editable)</label>
                    <input type="text" id="dni_bloqueado" value="<?= e($socio['dni']) ?>" disabled readonly>
                </div>
                <div class="campo">
                    <label for="usuario_bloqueado">Usuario (no editable)</label>
                    <input type="text" id="usuario_bloqueado" value="<?= e($socio['usuario']) ?>" disabled readonly>
                </div>
            </div>

            <div class="campo">
                <label for="nombre_bloqueado">Nombre completo (no editable)</label>
                <input type="text" id="nombre_bloqueado" value="<?= e($socio['nombre']) ?>" disabled readonly>
            </div>

            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono" required maxlength="20"
                       value="<?= e($_POST['telefono'] ?? $socio['telefono']) ?>">
            </div>

            <div class="campo">
                <label for="foto">Cambiar foto de perfil</label>
                <input type="file" id="foto" name="foto" accept="image/*" data-preview="preview-perfil">
                <img id="preview-perfil" class="miniatura-preview oculto" alt="Vista previa de nueva foto">
                <small class="nota-ayuda">Si no seleccionas ningún archivo, se mantendrá tu foto actual.</small>
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="password_nueva">Nueva contraseña (opcional)</label>
                    <input type="password" id="password_nueva" name="password_nueva" maxlength="100" autocomplete="new-password"
                           placeholder="Dejar vacío para mantener">
                </div>
                <div class="campo">
                    <label for="password_confirmar">Confirmar contraseña</label>
                    <input type="password" id="password_confirmar" name="password_confirmar" maxlength="100" autocomplete="new-password"
                           placeholder="Repite la nueva contraseña">
                </div>
            </div>

            <div class="acciones-formulario">
                <button type="submit" class="btn btn-primario">Guardar cambios</button>
                <a href="../index.php" class="btn btn-contorno">Volver al inicio</a>
            </div>
        </form>
    </section>
</div>

<?php
renderPie($prefijoRuta);
