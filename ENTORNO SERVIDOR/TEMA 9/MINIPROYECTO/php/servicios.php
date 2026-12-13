<?php
/*
 * Sección de SERVICIOS.
 * - Usuario anónimo y Socio/Cliente: solo pueden ver el listado de servicios ofertados.
 * - Administrador: puede dar de alta, modificar, buscar por nombre y ver el listado (sin borrar).
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
iniciarSesion();
$pdo = obtenerConexion();

$esAdministrador = esAdmin();
$error = obtenerFlash('error');
$exito = obtenerFlash('exito') ?? ($_GET['ok'] ?? null);
$busqueda = $esAdministrador ? trim($_GET['buscar'] ?? '') : '';
$editarId = ($esAdministrador && isset($_GET['editar'])) ? (int) $_GET['editar'] : 0;

// Protejo cualquier intento de escritura por POST para usuarios que no sean Administrador
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$esAdministrador) {
        establecerFlash('error', 'Solo el Administrador puede crear o modificar servicios.');
        header('Location: servicios.php');
        exit;
    }

    $accion = $_POST['accion'] ?? '';
    $descripcion = trim($_POST['descripcion'] ?? '');
    $duracion = (int) ($_POST['duracion'] ?? 0);
    $precio = (float) str_replace(',', '.', $_POST['precio'] ?? '0');

    if ($accion === 'crear') {
        if ($descripcion === '' || $duracion < 10 || $duracion > 480 || $precio < 0) {
            $error = 'Introduce una descripción válida, duración entre 10 y 480 minutos y precio correcto.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO servicio (descripcion, duracion, precio)
                 VALUES (:descripcion, :duracion, :precio)'
            );
            $stmt->execute([
                ':descripcion' => $descripcion,
                ':duracion'    => $duracion,
                ':precio'      => $precio,
            ]);

            establecerFlash('exito', 'Servicio añadido correctamente.');
            header('Location: servicios.php');
            exit;
        }
    } elseif ($accion === 'editar') {
        $idServicio = (int) ($_POST['id'] ?? 0);
        $editarId = $idServicio;
        $servicioActual = obtenerServicioPorId($pdo, $idServicio);

        if (!$servicioActual) {
            $error = 'El servicio seleccionado no existe.';
        } elseif ($descripcion === '' || $duracion < 10 || $duracion > 480 || $precio < 0) {
            $error = 'Todos los datos del servicio deben ser válidos.';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE servicio
                 SET descripcion = :descripcion, duracion = :duracion, precio = :precio
                 WHERE id = :id'
            );
            $stmt->execute([
                ':descripcion' => $descripcion,
                ':duracion'    => $duracion,
                ':precio'      => $precio,
                ':id'          => $idServicio,
            ]);

            establecerFlash('exito', 'Servicio actualizado correctamente.');
            header('Location: servicios.php');
            exit;
        }
    }
}

$servicioEdicion = ($esAdministrador && $editarId > 0) ? obtenerServicioPorId($pdo, $editarId) : null;
$servicios = obtenerServicios($pdo, $busqueda);

renderCabecera('Servicios', 'servicios', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Catálogo de Servicios</h1>
        <p>
            <?php if ($esAdministrador): ?>
                Servicios del club ordenados alfabéticamente. Puedes crear, modificar y buscar por nombre (no se permite eliminar servicios).
            <?php else: ?>
                Consulta todos los servicios deportivos, duraciones y tarifas disponibles en el Club Deportivo Atlántida.
            <?php endif; ?>
        </p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<?php if ($esAdministrador): ?>
    <div class="layout-dos-columnas">
        <section class="panel">
            <h2><?= $servicioEdicion ? 'Modificar servicio #' . (int) $servicioEdicion['id'] : 'Nuevo servicio' ?></h2>
            <form action="servicios.php<?= $servicioEdicion ? '?editar=' . (int) $servicioEdicion['id'] : '' ?>" method="post" class="formulario">
                <input type="hidden" name="accion" value="<?= $servicioEdicion ? 'editar' : 'crear' ?>">
                <?php if ($servicioEdicion): ?>
                    <input type="hidden" name="id" value="<?= (int) $servicioEdicion['id'] ?>">
                <?php endif; ?>

                <div class="campo">
                    <label for="descripcion">Nombre / Descripción del servicio</label>
                    <input type="text" id="descripcion" name="descripcion" required maxlength="180"
                           value="<?= e($_POST['descripcion'] ?? ($servicioEdicion['descripcion'] ?? '')) ?>">
                </div>

                <div class="fila-campos">
                    <div class="campo">
                        <label for="duracion">Duración (minutos)</label>
                        <input type="number" id="duracion" name="duracion" required min="10" max="480"
                               value="<?= e($_POST['duracion'] ?? ($servicioEdicion['duracion'] ?? '60')) ?>">
                    </div>
                    <div class="campo">
                        <label for="precio">Precio (&euro;)</label>
                        <input type="number" id="precio" name="precio" required min="0" step="0.01"
                               value="<?= e($_POST['precio'] ?? ($servicioEdicion['precio'] ?? '')) ?>">
                    </div>
                </div>

                <div class="acciones-formulario">
                    <button type="submit" class="btn btn-primario">
                        <?= $servicioEdicion ? 'Guardar cambios' : 'Añadir servicio' ?>
                    </button>
                    <?php if ($servicioEdicion): ?>
                        <a href="servicios.php" class="btn btn-contorno">Cancelar edición</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="barra-busqueda-panel">
                <h2>Servicios disponibles (<?= count($servicios) ?>)</h2>
                <form action="servicios.php" method="get" class="form-busqueda">
                    <input type="search" name="buscar" placeholder="Buscar por nombre del servicio..." value="<?= e($busqueda) ?>">
                    <button type="submit" class="btn btn-secundario btn-sm">Buscar</button>
                    <?php if ($busqueda !== ''): ?>
                        <a href="servicios.php" class="btn btn-contorno btn-sm">Limpiar</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (empty($servicios)): ?>
                <p class="estado-vacio">No hay servicios que coincidan con la búsqueda.</p>
            <?php else: ?>
                <div class="tabla-responsiva">
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Descripción</th>
                                <th>Duración</th>
                                <th>Precio</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($servicios as $servicio): ?>
                                <tr>
                                    <td>#<?= (int) $servicio['id'] ?></td>
                                    <td><strong><?= e($servicio['descripcion']) ?></strong></td>
                                    <td><?= (int) $servicio['duracion'] ?> min</td>
                                    <td><?= number_format((float) $servicio['precio'], 2, ',', '.') ?> &euro;</td>
                                    <td>
                                        <a href="servicios.php?editar=<?= (int) $servicio['id'] ?>" class="btn btn-contorno btn-sm">Modificar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
<?php else: ?>
    <!-- Vista de solo lectura para usuarios anónimos y socios -->
    <section class="panel">
        <div class="barra-busqueda-panel">
            <h2>Servicios ofertados (<?= count($servicios) ?>)</h2>
            <span class="insignia">Tarifas oficiales del club</span>
        </div>

        <?php if (empty($servicios)): ?>
            <p class="estado-vacio">Todavía no hay servicios registrados en el catálogo.</p>
        <?php else: ?>
            <div class="tabla-responsiva">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Descripción del servicio</th>
                            <th>Duración</th>
                            <th>Precio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($servicios as $servicio): ?>
                            <tr>
                                <td>#<?= (int) $servicio['id'] ?></td>
                                <td><strong><?= e($servicio['descripcion']) ?></strong></td>
                                <td><?= (int) $servicio['duracion'] ?> min</td>
                                <td><strong><?= number_format((float) $servicio['precio'], 2, ',', '.') ?> &euro;</strong></td>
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
