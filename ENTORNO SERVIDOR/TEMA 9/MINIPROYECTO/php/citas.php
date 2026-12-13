<?php
/*
 * Sección de CITAS y CALENDARIO.
 * - Al entrar enseña el calendario del mes actual, con botones para ir a meses pasados o futuros.
 * - Marca qué días tienen citas y al hacer clic en un día enseña sus citas exactas.
 * - Permite crear citas eligiendo socio, servicio, fecha y hora:
 *     * No deja crear citas en fechas pasadas.
 *     * No deja dar al mismo socio dos citas a la misma fecha y hora (pero sí a socios distintos).
 * - Permite buscar citas por nombre del socio, servicio contratado o fecha.
 * - Solo permite cancelar/borrar citas futuras (de mañana en adelante; ni de hoy ni pasadas).
 * - No permite modificar citas ya creadas.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
requerirAutenticacion($prefijoRuta, ['admin', 'socio', 'normal']);
$pdo = obtenerConexion();

$hoy = date('Y-m-d');
$error = null;
$exito = $_GET['ok'] ?? null;

// Calculo qué mes y año se van a pintar en el calendario (si no vienen por GET, cojo el actual)
$mes = isset($_GET['mes']) ? (int) $_GET['mes'] : (int) date('n');
$anio = isset($_GET['anio']) ? (int) $_GET['anio'] : (int) date('Y');
if ($mes < 1 || $mes > 12) {
    $mes = (int) date('n');
}
if ($anio < 2000 || $anio > 2100) {
    $anio = (int) date('Y');
}

// Día seleccionado al pinchar en una casilla del calendario (por defecto hoy si estamos en el mes actual)
$diaSeleccionado = $_GET['dia'] ?? '';
if ($diaSeleccionado !== '' && !DateTime::createFromFormat('Y-m-d', $diaSeleccionado)) {
    $diaSeleccionado = '';
}
if ($diaSeleccionado === '' && $mes === (int) date('n') && $anio === (int) date('Y')) {
    $diaSeleccionado = $hoy;
}

// Datos del buscador de citas
$criterioBusqueda = $_GET['criterio'] ?? 'socio';
if (!in_array($criterioBusqueda, ['socio', 'servicio', 'fecha'], true)) {
    $criterioBusqueda = 'socio';
}
$valorBusqueda = trim($_GET['q'] ?? '');

// Proceso las acciones POST: crear una cita nueva o borrar/cancelar una cita futura
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $socioId = (int) ($_POST['socio'] ?? 0);
        $servicioId = (int) ($_POST['servicio'] ?? 0);
        $fecha = trim($_POST['fecha'] ?? '');
        $hora = trim($_POST['hora'] ?? '');

        $fechaObj = DateTime::createFromFormat('Y-m-d', $fecha);
        if ($socioId <= 0 || $servicioId <= 0 || !$fechaObj || $fechaObj->format('Y-m-d') !== $fecha || $hora === '') {
            $error = 'Debes seleccionar socio, servicio, fecha válida y hora para crear la cita.';
        } elseif ($fecha < $hoy) {
            // Regla importante del enunciado: prohibido crear citas en fechas pasadas
            $error = 'No está permitido crear una cita en una fecha ya pasada.';
        } else {
            // El input time manda HH:MM, así que le añado :00 para igualarlo al formato TIME de MySQL
            $horaNormalizada = strlen($hora) === 5 ? $hora . ':00' : $hora;

            $socioObj = obtenerSocioPorId($pdo, $socioId);
            $servicioObj = obtenerServicioPorId($pdo, $servicioId);

            if (!$socioObj || !$servicioObj) {
                $error = 'El socio o servicio seleccionado no es válido.';
            } else {
                // Compruebo que ese mismo socio no tenga ya otra cita ese día a esa misma hora
                $stmtDup = $pdo->prepare(
                    'SELECT 1 FROM citas WHERE socio = :socio AND fecha = :fecha AND hora = :hora'
                );
                $stmtDup->execute([
                    ':socio' => $socioId,
                    ':fecha' => $fecha,
                    ':hora'  => $horaNormalizada,
                ]);

                if ($stmtDup->fetch()) {
                    $error = 'Este socio ya tiene una cita asignada en esa misma fecha y hora.';
                } else {
                    $stmtIns = $pdo->prepare(
                        'INSERT INTO citas (socio, servicio, fecha, hora)
                         VALUES (:socio, :servicio, :fecha, :hora)'
                    );
                    $stmtIns->execute([
                        ':socio'    => $socioId,
                        ':servicio' => $servicioId,
                        ':fecha'    => $fecha,
                        ':hora'     => $horaNormalizada,
                    ]);

                    // Redirijo directamente al mes y al día de la cita recién creada
                    $mesDestino = (int) $fechaObj->format('n');
                    $anioDestino = (int) $fechaObj->format('Y');
                    header(
                        'Location: citas.php?mes=' . $mesDestino
                        . '&anio=' . $anioDestino
                        . '&dia=' . urlencode($fecha)
                        . '&ok=' . urlencode('Cita registrada correctamente.')
                    );
                    exit;
                }
            }
        }
    } elseif ($accion === 'borrar') {
        $socioId = (int) ($_POST['socio'] ?? 0);
        $fecha = trim($_POST['fecha'] ?? '');
        $hora = trim($_POST['hora'] ?? '');

        if ($socioId <= 0 || $fecha === '' || $hora === '') {
            $error = 'Datos de cita no válidos para realizar la cancelación.';
        } elseif ($fecha <= $hoy) {
            // Solo se consideran cancelables las citas con antelación (a partir de mañana, nunca hoy ni antes)
            $error = 'Solo se pueden borrar citas de fechas futuras (no se permiten cancelaciones del día actual ni de fechas pasadas).';
        } else {
            // Refuerzo también en el WHERE SQL con fecha > CURDATE() para que nunca se borre histórico
            $stmtDel = $pdo->prepare(
                'DELETE FROM citas
                 WHERE socio = :socio AND fecha = :fecha AND hora = :hora AND fecha > CURDATE()'
            );
            $stmtDel->execute([
                ':socio' => $socioId,
                ':fecha' => $fecha,
                ':hora'  => $hora,
            ]);

            if ($stmtDel->rowCount() > 0) {
                $fechaObj = DateTime::createFromFormat('Y-m-d', $fecha);
                $mesDestino = $fechaObj ? (int) $fechaObj->format('n') : $mes;
                $anioDestino = $fechaObj ? (int) $fechaObj->format('Y') : $anio;
                header(
                    'Location: citas.php?mes=' . $mesDestino
                    . '&anio=' . $anioDestino
                    . '&dia=' . urlencode($fecha)
                    . '&ok=' . urlencode('Cita cancelada y eliminada correctamente.')
                );
                exit;
            }
            $error = 'No se pudo cancelar la cita (puede que ya no exista o no sea una fecha futura).';
        }
    }
}

// Cargo los desplegables del formulario y todas las citas del mes que estamos viendo
$socios = obtenerSocios($pdo);
$servicios = obtenerServicios($pdo);
$citasDelMes = obtenerCitasDelMes($pdo, $anio, $mes);

// Agrupo las citas del mes usando la fecha como clave para pintar rápido cada casilla del calendario
$citasPorDia = [];
foreach ($citasDelMes as $cita) {
    $citasPorDia[$cita['fecha']][] = $cita;
}

$citasDiaSeleccionado = $diaSeleccionado !== '' ? ($citasPorDia[$diaSeleccionado] ?? []) : [];
$resultadosBusqueda = $valorBusqueda !== '' ? buscarCitas($pdo, $criterioBusqueda, $valorBusqueda) : [];

// Datos auxiliares para dibujar la cuadrícula del calendario (huecos iniciales, total días, mes anterior/siguiente)
$primerDiaMes = new DateTime(sprintf('%04d-%02d-01', $anio, $mes));
$mesAnteriorObj = (clone $primerDiaMes)->modify('-1 month');
$mesSiguienteObj = (clone $primerDiaMes)->modify('+1 month');
$totalDiasMes = (int) $primerDiaMes->format('t');
$diaSemanaInicio = (int) $primerDiaMes->format('N'); // 1 es lunes y 7 es domingo

/*
 * Función local para pintar cualquier listado de citas (las del día, las del mes o las de búsqueda)
 * sin repetir la misma tabla HTML tres veces en el archivo.
 */
function renderTablaCitas(array $listaCitas, string $hoy): void
{
    if (empty($listaCitas)) {
        echo '<p class="estado-vacio">No hay citas para mostrar.</p>';
        return;
    }
    ?>
    <div class="tabla-responsiva">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Día</th>
                    <th>Hora</th>
                    <th>Socio</th>
                    <th>Teléfono</th>
                    <th>Servicio</th>
                    <th>Estado / Cancelación</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listaCitas as $cita): ?>
                    <?php $esCancelable = $cita['fecha'] > $hoy; ?>
                    <tr>
                        <td><strong><?= e(formatearFecha($cita['fecha'])) ?></strong></td>
                        <td><span class="insignia-hora"><?= e(formatearHora($cita['hora'])) ?></span></td>
                        <td><?= e($cita['socio_nombre']) ?></td>
                        <td><?= e($cita['socio_telefono']) ?></td>
                        <td><?= e($cita['servicio_nombre']) ?></td>
                        <td>
                            <?php if ($esCancelable): ?>
                                <!-- Como la clave primaria de citas es (socio, fecha, hora), mando esos 3 datos ocultos -->
                                <form action="citas.php" method="post" class="form-inline-borrar"
                                      data-confirmar="¿Seguro que deseas cancelar y borrar esta cita futura?">
                                    <input type="hidden" name="accion" value="borrar">
                                    <input type="hidden" name="socio" value="<?= (int) $cita['socio'] ?>">
                                    <input type="hidden" name="fecha" value="<?= e($cita['fecha']) ?>">
                                    <input type="hidden" name="hora" value="<?= e($cita['hora']) ?>">
                                    <button type="submit" class="btn btn-peligro btn-sm">Cancelar cita</button>
                                </form>
                            <?php elseif ($cita['fecha'] === $hoy): ?>
                                <span class="etiqueta-bloqueo">Hoy (sin antelación)</span>
                            <?php else: ?>
                                <span class="etiqueta-bloqueo">Histórico (pasada)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

renderCabecera('Citas', 'citas', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Agenda y Calendario de Citas</h1>
        <p>Consulta el calendario mensual, reserva citas en fechas actuales o futuras, busca citas y cancela reservas futuras con al menos un día de antelación.</p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<!-- Bloque superior: formulario de nueva cita a la izquierda y buscador de citas a la derecha -->
<div class="layout-citas-superior">
    <section class="panel">
        <h2>Nueva cita</h2>
        <form action="citas.php?mes=<?= $mes ?>&anio=<?= $anio ?>" method="post" class="formulario">
            <input type="hidden" name="accion" value="crear">

            <div class="campo">
                <label for="socio">Socio</label>
                <select id="socio" name="socio" required>
                    <option value="">-- Selecciona un socio --</option>
                    <?php foreach ($socios as $socio): ?>
                        <option value="<?= (int) $socio['id'] ?>"
                            <?= ((int) ($_POST['socio'] ?? 0) === (int) $socio['id']) ? 'selected' : '' ?>>
                            <?= e($socio['nombre']) ?> (<?= e($socio['telefono']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label for="servicio">Servicio contratado</label>
                <select id="servicio" name="servicio" required>
                    <option value="">-- Selecciona un servicio --</option>
                    <?php foreach ($servicios as $servicio): ?>
                        <option value="<?= (int) $servicio['id'] ?>"
                            <?= ((int) ($_POST['servicio'] ?? 0) === (int) $servicio['id']) ? 'selected' : '' ?>>
                            <?= e($servicio['descripcion']) ?> (<?= (int) $servicio['duracion'] ?> min &middot; <?= number_format((float) $servicio['precio'], 2, ',', '.') ?> &euro;)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="fecha">Fecha de la cita</label>
                    <input type="date" id="fecha" name="fecha" required min="<?= e($hoy) ?>"
                           value="<?= e($_POST['fecha'] ?? ($diaSeleccionado >= $hoy ? $diaSeleccionado : $hoy)) ?>">
                </div>
                <div class="campo">
                    <label for="hora">Hora</label>
                    <input type="time" id="hora" name="hora" required
                           value="<?= e($_POST['hora'] ?? '10:00') ?>">
                </div>
            </div>

            <button type="submit" class="btn btn-primario">Asignar cita</button>
            <small class="nota-ayuda">No se permiten fechas pasadas ni dos citas a la misma hora para el mismo socio.</small>
        </form>
    </section>

    <section class="panel">
        <h2>Buscar cita</h2>
        <form action="citas.php" method="get" class="formulario">
            <input type="hidden" name="mes" value="<?= $mes ?>">
            <input type="hidden" name="anio" value="<?= $anio ?>">

            <div class="campo">
                <label for="criterio">Criterio de búsqueda</label>
                <select id="criterio" name="criterio">
                    <option value="socio" <?= $criterioBusqueda === 'socio' ? 'selected' : '' ?>>Nombre del socio</option>
                    <option value="servicio" <?= $criterioBusqueda === 'servicio' ? 'selected' : '' ?>>Servicio contratado</option>
                    <option value="fecha" <?= $criterioBusqueda === 'fecha' ? 'selected' : '' ?>>Fecha (AAAA-MM-DD)</option>
                </select>
            </div>

            <div class="campo">
                <label for="q">Valor a buscar</label>
                <input type="text" id="q" name="q"
                       placeholder="Ej: Laura, Pádel o <?= e($hoy) ?>"
                       value="<?= e($valorBusqueda) ?>">
            </div>

            <div class="acciones-formulario">
                <button type="submit" class="btn btn-secundario">Buscar citas</button>
                <?php if ($valorBusqueda !== ''): ?>
                    <a href="citas.php?mes=<?= $mes ?>&anio=<?= $anio ?>" class="btn btn-contorno">Limpiar búsqueda</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($valorBusqueda !== ''): ?>
            <div class="bloque-resultados-busqueda">
                <h3>Resultados de búsqueda (<?= count($resultadosBusqueda) ?>)</h3>
                <?php renderTablaCitas($resultadosBusqueda, $hoy); ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<!-- Calendario mensual interactivo -->
<section class="panel calendario-panel">
    <div class="calendario-cabecera">
        <div>
            <h2><?= e(nombreMes($mes) . ' ' . $anio) ?></h2>
            <p class="subtitulo-seccion">Total de citas en este mes: <strong><?= count($citasDelMes) ?></strong>. Haz clic en un día para ver su detalle.</p>
        </div>
        <div class="calendario-controles">
            <a href="citas.php?mes=<?= (int) $mesAnteriorObj->format('n') ?>&anio=<?= (int) $mesAnteriorObj->format('Y') ?>"
               class="btn btn-contorno btn-sm">&laquo; <?= e(nombreMes((int) $mesAnteriorObj->format('n'))) ?></a>
            <a href="citas.php" class="btn btn-secundario btn-sm">Mes actual</a>
            <a href="citas.php?mes=<?= (int) $mesSiguienteObj->format('n') ?>&anio=<?= (int) $mesSiguienteObj->format('Y') ?>"
               class="btn btn-contorno btn-sm"><?= e(nombreMes((int) $mesSiguienteObj->format('n'))) ?> &raquo;</a>
        </div>
    </div>

    <div class="calendario-grid" role="grid" aria-label="Calendario mensual de citas">
        <div class="cal-dia-semana">Lun</div>
        <div class="cal-dia-semana">Mar</div>
        <div class="cal-dia-semana">Mié</div>
        <div class="cal-dia-semana">Jue</div>
        <div class="cal-dia-semana">Vie</div>
        <div class="cal-dia-semana">Sáb</div>
        <div class="cal-dia-semana">Dom</div>

        <!-- Dejo celdas vacías antes del día 1 según en qué día de la semana empiece el mes -->
        <?php for ($hueco = 1; $hueco < $diaSemanaInicio; $hueco++): ?>
            <div class="cal-celda cal-vacia"></div>
        <?php endfor; ?>

        <!-- Pinto cada día del mes marcando si es hoy, si está seleccionado y cuántas citas tiene -->
        <?php for ($diaNum = 1; $diaNum <= $totalDiasMes; $diaNum++): ?>
            <?php
            $fechaCelda = sprintf('%04d-%02d-%02d', $anio, $mes, $diaNum);
            $citasDia = $citasPorDia[$fechaCelda] ?? [];
            $numCitas = count($citasDia);
            $esHoy = $fechaCelda === $hoy;
            $estaSeleccionado = $fechaCelda === $diaSeleccionado;
            $clases = 'cal-celda';
            if ($numCitas > 0) {
                $clases .= ' cal-con-citas';
            }
            if ($esHoy) {
                $clases .= ' cal-hoy';
            }
            if ($estaSeleccionado) {
                $clases .= ' cal-seleccionado';
            }
            ?>
            <a href="citas.php?mes=<?= $mes ?>&anio=<?= $anio ?>&dia=<?= e($fechaCelda) ?>#detalle-dia" class="<?= $clases ?>">
                <div class="cal-numero-fila">
                    <span class="cal-numero"><?= $diaNum ?></span>
                    <?php if ($numCitas > 0): ?>
                        <span class="cal-contador"><?= $numCitas ?> <?= $numCitas === 1 ? 'cita' : 'citas' ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($numCitas > 0): ?>
                    <ul class="cal-resumen-lista">
                        <?php foreach (array_slice($citasDia, 0, 2) as $c): ?>
                            <li><?= e(formatearHora($c['hora'])) ?> &middot; <?= e(resumirTexto($c['socio_nombre'], 15)) ?></li>
                        <?php endforeach; ?>
                        <?php if ($numCitas > 2): ?>
                            <li class="cal-mas">+<?= $numCitas - 2 ?> más</li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </a>
        <?php endfor; ?>
    </div>
</section>

<!-- Detalle de las citas del día seleccionado -->
<section class="panel" id="detalle-dia">
    <?php if ($diaSeleccionado !== ''): ?>
        <div class="barra-busqueda-panel">
            <h2>Citas del día <?= e(formatearFecha($diaSeleccionado)) ?></h2>
            <span class="insignia"><?= count($citasDiaSeleccionado) ?> citas</span>
        </div>
        <?php renderTablaCitas($citasDiaSeleccionado, $hoy); ?>
    <?php else: ?>
        <div class="barra-busqueda-panel">
            <h2>Todas las citas de <?= e(nombreMes($mes) . ' ' . $anio) ?></h2>
            <span class="insignia"><?= count($citasDelMes) ?> citas</span>
        </div>
        <?php renderTablaCitas($citasDelMes, $hoy); ?>
    <?php endif; ?>
</section>

<!-- Debajo muestro también el listado general del mes completo para tenerlo siempre a mano -->
<?php if ($diaSeleccionado !== '' && !empty($citasDelMes)): ?>
    <section class="panel">
        <div class="barra-busqueda-panel">
            <h2>Resumen completo de citas de <?= e(nombreMes($mes) . ' ' . $anio) ?></h2>
            <span class="insignia"><?= count($citasDelMes) ?> en total</span>
        </div>
        <?php renderTablaCitas($citasDelMes, $hoy); ?>
    </section>
<?php endif; ?>

<?php
renderPie($prefijoRuta);
