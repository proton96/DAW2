<?php
/*
 * Sección de SOCIOS (exclusiva para el Administrador).
 * Permite dar de alta socios nuevos, modificar cualquiera de la lista,
 * buscar por nombre, teléfono o DNI y consultar el listado completo.
 * El registro del Administrador (id = 0) nunca se muestra ni puede modificarse.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
requerirAdmin($prefijoRuta);
$pdo = obtenerConexion();

$error = obtenerFlash('error');
$exito = obtenerFlash('exito') ?? ($_GET['ok'] ?? null);
$busqueda = trim($_GET['buscar'] ?? '');
$editarId = isset($_GET['editar']) ? (int) $_GET['editar'] : 0;

// Bloqueo explícito si se intenta acceder a editar el id = 0 (Administrador)
if (isset($_GET['editar']) && $editarId <= 0) {
    $error = 'No se puede consultar ni modificar la cuenta del Administrador.';
    $editarId = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $dni = strtoupper(trim($_POST['dni'] ?? ''));
    $nombre = trim($_POST['nombre'] ?? '');
    $edad = (int) ($_POST['edad'] ?? 0);
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    $telefono = trim($_POST['telefono'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');

    if ($accion === 'crear') {
        if ($dni === '' || $nombre === '' || $edad < 5 || $edad > 110 || $usuario === '' || $password === '' || $telefono === '') {
            $error = 'Debes completar DNI, nombre, edad válida (5-110), usuario, contraseña y teléfono.';
        } else {
            // Compruebo que ni el usuario ni el DNI estén ya registrados
            $stmtExiste = $pdo->prepare('SELECT id, usuario, dni FROM socio WHERE usuario = :usuario OR (dni = :dni AND dni <> "")');
            $stmtExiste->execute([':usuario' => $usuario, ':dni' => $dni]);
            $duplicado = $stmtExiste->fetch();

            if ($duplicado && strcasecmp($duplicado['usuario'], $usuario) === 0) {
                $error = 'Ese nombre de usuario ya está en uso.';
            } elseif ($duplicado) {
                $error = 'Ya existe un socio registrado con ese DNI.';
            } else {
                $errorFoto = null;
                $rutaFoto = procesarSubidaImagen($_FILES['foto'] ?? [], 'socios', $prefijoRuta, null, $errorFoto);

                if ($errorFoto !== null) {
                    $error = $errorFoto;
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmtInsert = $pdo->prepare(
                        'INSERT INTO socio (dni, nombre, edad, usuario, password, telefono, email, direccion, foto)
                         VALUES (:dni, :nombre, :edad, :usuario, :password, :telefono, :email, :direccion, :foto)'
                    );
                    $stmtInsert->execute([
                        ':dni'       => $dni,
                        ':nombre'    => $nombre,
                        ':edad'      => $edad,
                        ':usuario'   => $usuario,
                        ':password'  => $hash,
                        ':telefono'  => $telefono,
                        ':email'     => $email,
                        ':direccion' => $direccion,
                        ':foto'      => $rutaFoto,
                    ]);

                    establecerFlash('exito', 'Socio registrado correctamente.');
                    header('Location: socios.php');
                    exit;
                }
            }
        }
    } elseif ($accion === 'editar') {
        $idSocio = (int) ($_POST['id'] ?? 0);
        $editarId = $idSocio;

        // Nunca se permite editar el registro id = 0 (Administrador)
        if ($idSocio <= 0) {
            $error = 'No se puede modificar la información del Administrador.';
            $editarId = 0;
        } else {
            $socioActual = obtenerSocioPorId($pdo, $idSocio);

            if (!$socioActual) {
                $error = 'El socio seleccionado no existe.';
            } elseif ($dni === '' || $nombre === '' || $edad < 5 || $edad > 110 || $usuario === '' || $telefono === '') {
                $error = 'DNI, nombre, edad válida, usuario y teléfono son obligatorios al modificar un socio.';
            } else {
                $stmtExiste = $pdo->prepare(
                    'SELECT id, usuario, dni
                     FROM socio
                     WHERE (usuario = :usuario OR (dni = :dni AND dni <> "")) AND id <> :id'
                );
                $stmtExiste->execute([':usuario' => $usuario, ':dni' => $dni, ':id' => $idSocio]);
                $duplicado = $stmtExiste->fetch();

                if ($duplicado && strcasecmp($duplicado['usuario'], $usuario) === 0) {
                    $error = 'Otra cuenta ya utiliza ese nombre de usuario.';
                } elseif ($duplicado) {
                    $error = 'Otro socio ya tiene asignado ese DNI.';
                } else {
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
                        if ($password !== '') {
                            $hash = password_hash($password, PASSWORD_DEFAULT);
                            $stmtUpdate = $pdo->prepare(
                                'UPDATE socio
                                 SET dni = :dni, nombre = :nombre, edad = :edad, usuario = :usuario,
                                     password = :password, telefono = :telefono, email = :email,
                                     direccion = :direccion, foto = :foto
                                 WHERE id = :id AND id <> 0'
                            );
                            $stmtUpdate->execute([
                                ':dni'       => $dni,
                                ':nombre'    => $nombre,
                                ':edad'      => $edad,
                                ':usuario'   => $usuario,
                                ':password'  => $hash,
                                ':telefono'  => $telefono,
                                ':email'     => $email,
                                ':direccion' => $direccion,
                                ':foto'      => $rutaFoto,
                                ':id'        => $idSocio,
                            ]);
                        } else {
                            $stmtUpdate = $pdo->prepare(
                                'UPDATE socio
                                 SET dni = :dni, nombre = :nombre, edad = :edad, usuario = :usuario,
                                     telefono = :telefono, email = :email, direccion = :direccion, foto = :foto
                                 WHERE id = :id AND id <> 0'
                            );
                            $stmtUpdate->execute([
                                ':dni'       => $dni,
                                ':nombre'    => $nombre,
                                ':edad'      => $edad,
                                ':usuario'   => $usuario,
                                ':telefono'  => $telefono,
                                ':email'     => $email,
                                ':direccion' => $direccion,
                                ':foto'      => $rutaFoto,
                                ':id'        => $idSocio,
                            ]);
                        }

                        establecerFlash('exito', 'Datos del socio actualizados correctamente.');
                        header('Location: socios.php');
                        exit;
                    }
                }
            }
        }
    }
}

$socioEdicion = $editarId > 0 ? obtenerSocioPorId($pdo, $editarId) : null;
$socios = obtenerSocios($pdo, $busqueda);

renderCabecera('Socios', 'socios', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Gestión de Socios</h1>
        <p>Consulta el listado completo de clientes del club, busca por nombre, DNI o teléfono, registra nuevos socios y actualiza sus datos.</p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<div class="layout-dos-columnas">
    <section class="panel">
        <h2><?= $socioEdicion ? 'Modificar socio #' . (int) $socioEdicion['id'] : 'Nuevo socio' ?></h2>
        <form action="socios.php<?= $socioEdicion ? '?editar=' . (int) $socioEdicion['id'] : '' ?>" method="post" enctype="multipart/form-data" class="formulario">
            <input type="hidden" name="accion" value="<?= $socioEdicion ? 'editar' : 'crear' ?>">
            <?php if ($socioEdicion): ?>
                <input type="hidden" name="id" value="<?= (int) $socioEdicion['id'] ?>">
            <?php endif; ?>

            <div class="fila-campos">
                <div class="campo">
                    <label for="dni">DNI / NIE</label>
                    <input type="text" id="dni" name="dni" required maxlength="15" placeholder="Ej: 12345678A"
                           value="<?= e($_POST['dni'] ?? ($socioEdicion['dni'] ?? '')) ?>">
                </div>
                <div class="campo">
                    <label for="edad">Edad</label>
                    <input type="number" id="edad" name="edad" required min="5" max="110"
                           value="<?= e($_POST['edad'] ?? ($socioEdicion['edad'] ?? '')) ?>">
                </div>
            </div>

            <div class="campo">
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" required maxlength="100"
                       value="<?= e($_POST['nombre'] ?? ($socioEdicion['nombre'] ?? '')) ?>">
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="telefono">Teléfono</label>
                    <input type="text" id="telefono" name="telefono" required maxlength="20"
                           value="<?= e($_POST['telefono'] ?? ($socioEdicion['telefono'] ?? '')) ?>">
                </div>
                <div class="campo">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email" maxlength="120" placeholder="socio@correo.es"
                           value="<?= e($_POST['email'] ?? ($socioEdicion['email'] ?? '')) ?>">
                </div>
            </div>

            <div class="campo">
                <label for="direccion">Dirección</label>
                <input type="text" id="direccion" name="direccion" maxlength="180" placeholder="Calle, número y ciudad"
                       value="<?= e($_POST['direccion'] ?? ($socioEdicion['direccion'] ?? '')) ?>">
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="usuario">Usuario</label>
                    <input type="text" id="usuario" name="usuario" required maxlength="50"
                           value="<?= e($_POST['usuario'] ?? ($socioEdicion['usuario'] ?? '')) ?>">
                </div>
                <div class="campo">
                    <label for="password">
                        Contraseña <?= $socioEdicion ? '(vacío para mantener)' : '' ?>
                    </label>
                    <input type="password" id="password" name="password" <?= $socioEdicion ? '' : 'required' ?> maxlength="100">
                </div>
            </div>

            <div class="campo">
                <label for="foto">Foto del socio</label>
                <?php if ($socioEdicion && $socioEdicion['foto'] !== ''): ?>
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

    <section class="panel">
        <div class="barra-busqueda-panel">
            <h2>Listado de socios (<?= count($socios) ?>)</h2>
            <form action="socios.php" method="get" class="form-busqueda">
                <input type="search" name="buscar" placeholder="Buscar por nombre, DNI o teléfono..." value="<?= e($busqueda) ?>">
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
                            <th>DNI</th>
                            <th>Nombre</th>
                            <th>Edad</th>
                            <th>Usuario</th>
                            <th>Teléfono / Email</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($socios as $socio): ?>
                            <tr>
                                <td>
                                    <img src="<?= e($prefijoRuta . ($socio['foto'] ?: 'imagenes/socios/default.svg')) ?>"
                                         alt="Foto de <?= e($socio['nombre']) ?>"
                                         class="miniatura-socio">
                                </td>
                                <td><code><?= e($socio['dni']) ?></code></td>
                                <td>
                                    <strong><?= e($socio['nombre']) ?></strong>
                                    <?php if ($socio['direccion'] !== ''): ?>
                                        <div class="texto-tenue texto-xs"><?= e($socio['direccion']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int) $socio['edad'] ?> años</td>
                                <td><code><?= e($socio['usuario']) ?></code></td>
                                <td>
                                    <div><?= e($socio['telefono']) ?></div>
                                    <?php if ($socio['email'] !== ''): ?>
                                        <div class="texto-tenue texto-xs"><?= e($socio['email']) ?></div>
                                    <?php endif; ?>
                                </td>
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
