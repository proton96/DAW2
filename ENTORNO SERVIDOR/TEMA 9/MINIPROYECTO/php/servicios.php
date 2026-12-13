<?php
/*
 * Sección de SERVICIOS.
 * Permite dar de alta servicios nuevos, modificarlos, ver el listado completo ordenado
 * alfabéticamente y buscar exclusivamente por el nombre del servicio.
 * Ojo: el enunciado prohíbe borrar servicios, así que no hay ningún botón ni acción de borrado.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
// Solo admin y socio pueden entrar en Servicios (el usuario normal no tiene acceso)
requerirAutenticacion($prefijoRuta, ['admin', 'socio']);
$pdo = obtenerConexion();

$error = null;
$exito = $_GET['ok'] ?? null;
$busqueda = trim($_GET['buscar'] ?? '');
$editarId = isset($_GET['editar']) ? (int) $_GET['editar'] : 0;

// Proceso el alta o la edición cuando envían el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $descripcion = trim($_POST['descripcion'] ?? '');
    $duracion = (int) ($_POST['duracion'] ?? 0);
    // Cambio coma por punto por si alguien escribe el precio con coma decimal (ej: 22,50)
    $precio = (float) str_replace(',', '.', $_POST['precio'] ?? '0');

    if ($accion === 'crear') {
        if ($descripcion === '' || $duracion <= 0 || $precio < 0) {
            $error = 'Introduce una descripción válida, duración positiva y precio correcto.';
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

            header('Location: servicios.php?ok=' . urlencode('Servicio añadido correctamente.'));
            exit;
        }
    } elseif ($accion === 'editar') {
        $idServicio = (int) ($_POST['id'] ?? 0);
        $editarId = $idServicio;
        $servicioActual = obtenerServicioPorId($pdo, $idServicio);

        if (!$servicioActual) {
            $error = 'El servicio seleccionado no existe.';
        } elseif ($descripcion === '' || $duracion <= 0 || $precio < 0) {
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

            header('Location: servicios.php?ok=' . urlencode('Servicio actualizado correctamente.'));
            exit;
        }
    }
}

$servicioEdicion = $editarId > 0 ? obtenerServicioPorId($pdo, $editarId) : null;
$servicios = obtenerServicios($pdo, $busqueda);

renderCabecera('Servicios', 'servicios', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Catálogo de Servicios</h1>
        <p>Servicios del club ordenados alfabéticamente. Puedes crear, modificar y buscar por nombre (no se permite eliminar servicios).</p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<div class="layout-dos-columnas">
    <!-- Formulario de creación o edición de servicio -->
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
                       value="<?= e($servicioEdicion['descripcion'] ?? ($_POST['descripcion'] ?? '')) ?>">
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="duracion">Duración (minutos)</label>
                    <input type="number" id="duracion" name="duracion" required min="10" max="480"
                           value="<?= e($servicioEdicion['duracion'] ?? ($_POST['duracion'] ?? '60')) ?>">
                </div>
                <div class="campo">
                    <label for="precio">Precio (&euro;)</label>
                    <input type="number" id="precio" name="precio" required min="0" step="0.01"
                           value="<?= e($servicioEdicion['precio'] ?? ($_POST['precio'] ?? '')) ?>">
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

    <!-- Listado y búsqueda exclusiva por el nombre del servicio -->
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

<?php
renderPie($prefijoRuta);
