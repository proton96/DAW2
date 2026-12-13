<?php
/*
 * Sección de SOCIOS.
 * Desde aquí puedo dar de alta socios nuevos, modificar cualquiera de la lista,
 * buscar por nombre o teléfono y ver el listado completo con su foto en miniatura.
 */

require_once 'conexion.php';
require_once 'funciones.php';

// Como este archivo está dentro de php/, subo un nivel para enlaces, CSS e imágenes
$prefijoRuta = '../';
requerirAutenticacion($prefijoRuta, ['admin', 'socio', 'normal']);
$pdo = obtenerConexion();

$error = null;
$exito = $_GET['ok'] ?? null;
$busqueda = trim($_GET['buscar'] ?? '');
$editarId = isset($_GET['editar']) ? (int) $_GET['editar'] : 0;

// Si llega un formulario por POST, miro si es para crear un socio nuevo o editar uno existente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $edad = (int) ($_POST['edad'] ?? 0);
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    $telefono = trim($_POST['telefono'] ?? '');

    if ($accion === 'crear') {
        if ($nombre === '' || $edad < 1 || $usuario === '' || $password === '' || $telefono === '') {
            $error = 'Debes completar todos los campos obligatorios para registrar al socio.';
        } else {
            // Antes de insertar, compruebo que ese nombre de usuario no lo tenga ya otro socio
            $stmtExiste = $pdo->prepare('SELECT id FROM socio WHERE usuario = :usuario');
            $stmtExiste->execute([':usuario' => $usuario]);
            if ($stmtExiste->fetch()) {
                $error = 'Ese nombre de usuario ya está en uso por otro socio.';
            } else {
                // Subo la foto (si no eligen ninguna, procesarSubidaImagen devuelve la de por defecto)
                $errorFoto = null;
                $rutaFoto = procesarSubidaImagen($_FILES['foto'] ?? [], 'socios', $prefijoRuta, null, $errorFoto);

                if ($errorFoto !== null) {
                    $error = $errorFoto;
                } else {
                    // Cifro la contraseña con password_hash para no guardarla en texto plano en la BD
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmtInsert = $pdo->prepare(
                        'INSERT INTO socio (nombre, edad, usuario, password, telefono, foto)
                         VALUES (:nombre, :edad, :usuario, :password, :telefono, :foto)'
                    );
                    $stmtInsert->execute([
                        ':nombre'   => $nombre,
                        ':edad'     => $edad,
                        ':usuario'  => $usuario,
                        ':password' => $hash,
                        ':telefono' => $telefono,
                        ':foto'     => $rutaFoto,
                    ]);

                    // Redirijo por GET para evitar que al recargar la página se vuelva a enviar el POST
                    header('Location: socios.php?ok=' . urlencode('Socio registrado correctamente.'));
                    exit;
                }
            }
        }
    } elseif ($accion === 'editar') {
        $idSocio = (int) ($_POST['id'] ?? 0);
        $editarId = $idSocio;
        $socioActual = obtenerSocioPorId($pdo, $idSocio);

        if (!$socioActual) {
            $error = 'El socio seleccionado no existe.';
        } elseif ($nombre === '' || $edad < 1 || $usuario === '' || $telefono === '') {
            $error = 'Nombre, edad, usuario y teléfono son obligatorios al modificar un socio.';
        } else {
            // Miro que el usuario nuevo no choque con el de otro socio distinto al que estoy editando
            $stmtExiste = $pdo->prepare('SELECT id FROM socio WHERE usuario = :usuario AND id <> :id');
            $stmtExiste->execute([':usuario' => $usuario, ':id' => $idSocio]);
            if ($stmtExiste->fetch()) {
                $error = 'Otro socio ya utiliza ese nombre de usuario.';
            } else {
                // Si no suben nueva foto, mantengo la ruta de $socioActual['foto']
                $errorFoto = null;
                $rutaFoto = procesarSubidaImagen(
                    $_FILES['foto'] ?? [],
                    'socios',
                    $prefijoRuta,
                    $socioActual['foto'],
                    $errorFoto
                );

                if ($errorFoto !== null) {
                    $error = $errorFoto;
                } else {
                    // Si escribieron una contraseña nueva la actualizo; si la dejaron en blanco, respeto la anterior
                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmtUpdate = $pdo->prepare(
                            'UPDATE socio
                             SET nombre = :nombre, edad = :edad, usuario = :usuario,
                                 password = :password, telefono = :telefono, foto = :foto
                             WHERE id = :id'
                        );
                        $stmtUpdate->execute([
                            ':nombre'   => $nombre,
                            ':edad'     => $edad,
                            ':usuario'  => $usuario,
                            ':password' => $hash,
                            ':telefono' => $telefono,
                            ':foto'     => $rutaFoto,
                            ':id'       => $idSocio,
                        ]);
                    } else {
                        $stmtUpdate = $pdo->prepare(
                            'UPDATE socio
                             SET nombre = :nombre, edad = :edad, usuario = :usuario,
                                 telefono = :telefono, foto = :foto
                             WHERE id = :id'
                        );
                        $stmtUpdate->execute([
                            ':nombre'   => $nombre,
                            ':edad'     => $edad,
                            ':usuario'  => $usuario,
                            ':telefono' => $telefono,
                            ':foto'     => $rutaFoto,
                            ':id'       => $idSocio,
                        ]);
                    }

                    header('Location: socios.php?ok=' . urlencode('Datos del socio actualizados correctamente.'));
                    exit;
                }
            }
        }
    }
}

// Si han pulsado "Modificar" en algún socio, cargo sus datos para rellenar el formulario de la izquierda
$socioEdicion = $editarId > 0 ? obtenerSocioPorId($pdo, $editarId) : null;
$socios = obtenerSocios($pdo, $busqueda);

renderCabecera('Socios', 'socios', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Gestión de Socios</h1>
        <p>Consulta el listado completo, busca por nombre o teléfono, registra nuevos socios y actualiza sus datos.</p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<div class="layout-dos-columnas">
    <!-- Columna izquierda: formulario compartido tanto para crear como para editar un socio -->
    <section class="panel">
        <h2><?= $socioEdicion ? 'Modificar socio #' . (int) $socioEdicion['id'] : 'Nuevo socio' ?></h2>
        <form action="socios.php<?= $socioEdicion ? '?editar=' . (int) $socioEdicion['id'] : '' ?>" method="post" enctype="multipart/form-data" class="formulario">
            <input type="hidden" name="accion" value="<?= $socioEdicion ? 'editar' : 'crear' ?>">
            <?php if ($socioEdicion): ?>
                <input type="hidden" name="id" value="<?= (int) $socioEdicion['id'] ?>">
            <?php endif; ?>

            <div class="campo">
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" required maxlength="100"
                       value="<?= e($socioEdicion['nombre'] ?? ($_POST['nombre'] ?? '')) ?>">
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="edad">Edad</label>
                    <input type="number" id="edad" name="edad" required min="5" max="110"
                           value="<?= e($socioEdicion['edad'] ?? ($_POST['edad'] ?? '')) ?>">
                </div>
                <div class="campo">
                    <label for="telefono">Teléfono</label>
                    <input type="text" id="telefono" name="telefono" required maxlength="20"
                           value="<?= e($socioEdicion['telefono'] ?? ($_POST['telefono'] ?? '')) ?>">
                </div>
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="usuario">Usuario</label>
                    <input type="text" id="usuario" name="usuario" required maxlength="50"
                           value="<?= e($socioEdicion['usuario'] ?? ($_POST['usuario'] ?? '')) ?>">
                </div>
                <div class="campo">
                    <label for="password">
                        Contraseña <?= $socioEdicion ? '(dejar vacío para mantener)' : '' ?>
                    </label>
                    <input type="password" id="password" name="password" <?= $socioEdicion ? '' : 'required' ?> maxlength="100">
                </div>
            </div>

            <div class="campo">
                <label for="foto">Foto del socio</label>
                <?php if ($socioEdicion): ?>
                    <div class="vista-previa-actual">
                        <img src="<?= e($prefijoRuta . $socioEdicion['foto']) ?>" alt="Foto actual" class="miniatura-socio">
                        <span>Foto actual</span>
                    </div>
                <?php endif; ?>
                <input type="file" id="foto" name="foto" accept="image/*" data-preview="preview-socio">
                <img id="preview-socio" class="miniatura-preview oculto" alt="Vista previa de la foto">
            </div>

            <div class="acciones-formulario">
                <button type="submit" class="btn btn-primario">
                    <?= $socioEdicion ? 'Guardar cambios' : 'Registrar socio' ?>
                </button>
                <?php if ($socioEdicion): ?>
                    <a href="socios.php" class="btn btn-contorno">Cancelar edición</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- Columna derecha: buscador por nombre/teléfono y tabla con todos los socios -->
    <section class="panel">
        <div class="barra-busqueda-panel">
            <h2>Listado de socios (<?= count($socios) ?>)</h2>
            <form action="socios.php" method="get" class="form-busqueda">
                <input type="search" name="buscar" placeholder="Buscar por nombre o teléfono..." value="<?= e($busqueda) ?>">
                <button type="submit" class="btn btn-secundario btn-sm">Buscar</button>
                <?php if ($busqueda !== ''): ?>
                    <a href="socios.php" class="btn btn-contorno btn-sm">Limpiar</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($socios)): ?>
            <p class="estado-vacio">No se encontraron socios con los criterios indicados.</p>
        <?php else: ?>
            <div class="tabla-responsiva">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Edad</th>
                            <th>Usuario</th>
                            <th>Contraseña</th>
                            <th>Teléfono</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($socios as $socio): ?>
                            <tr>
                                <td>
                                    <img src="<?= e($prefijoRuta . $socio['foto']) ?>"
                                         alt="Foto de <?= e($socio['nombre']) ?>"
                                         class="miniatura-socio">
                                </td>
                                <td>#<?= (int) $socio['id'] ?></td>
                                <td><strong><?= e($socio['nombre']) ?></strong></td>
                                <td><?= (int) $socio['edad'] ?> años</td>
                                <td><code><?= e($socio['usuario']) ?></code></td>
                                <td><span class="texto-tenue" title="Contraseña cifrada en BD">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span></td>
                                <td><?= e($socio['telefono']) ?></td>
                                <td>
                                    <a href="socios.php?editar=<?= (int) $socio['id'] ?>" class="btn btn-contorno btn-sm">Modificar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php
renderPie($prefijoRuta);
