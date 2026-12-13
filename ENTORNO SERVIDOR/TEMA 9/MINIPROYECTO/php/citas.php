<?php
/*
 * Sección de CITAS / MIS CITAS (solo usuarios autenticados: Administrador o Socio/Cliente).
 * - Administrador: calendario completo del club, alta (sin fechas pasadas ni duplicados
 *   para el mismo socio), búsqueda por socio/servicio/fecha y cancelación de citas futuras.
 * - Socio / Cliente ("Mis citas"): mismo calendario mensual interactivo filtrado
 *   EXCLUSIVAMENTE a sus citas (mostrando servicio, fecha y hora). Solo lectura:
 *   nunca puede crear, modificar ni borrar citas.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
requerirAutenticacion($prefijoRuta);
$pdo = obtenerConexion();

$esAdministrador = esAdmin();
$usuario = usuarioActual();
$soloSocioId = $esAdministrador ? null : (int) $usuario['id'];

$hoy = date('Y-m-d');
$error = obtenerFlash('error');
$exito = obtenerFlash('exito') ?? ($_GET['ok'] ?? null);

// Mes y año a mostrar en el calendario
$mes = isset($_GET['mes']) ? (int) $_GET['mes'] : (int) date('n');
$anio = isset($_GET['anio']) ? (int) $_GET['anio'] : (int) date('Y');
if ($mes < 1 || $mes > 12) {
    $mes = (int) date('n');
}
if ($anio < 2000 || $anio > 2100) {
    $anio = (int) date('Y');
}

// Día seleccionado en el calendario
$diaSeleccionado = $_GET['dia'] ?? '';
if ($diaSeleccionado !== '' && !esFechaValida($diaSeleccionado)) {
    $diaSeleccionado = '';
}
if ($diaSeleccionado === '' && $mes === (int) date('n') && $anio === (int) date('Y')) {
    $diaSeleccionado = $hoy;
}

// Buscador (solo para Administrador)
$criterioBusqueda = $_GET['criterio'] ?? 'socio';
if (!in_array($criterioBusqueda, ['socio', 'servicio', 'fecha'], true)) {
    $criterioBusqueda = 'socio';
}
$valorBusqueda = $esAdministrador ? trim($_GET['q'] ?? '') : '';

// Acciones POST: estrictamente reservadas al Administrador
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$esAdministrador) {
        establecerFlash('error', 'Los socios solo pueden consultar sus citas; no está permitido crear, modificar ni cancelar reservas.');
        header('Location: citas.php?mes=' . $mes . '&anio=' . $anio);
        exit;
    }

    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $socioId = (int) ($_POST['socio'] ?? 0);
        $servicioId = (int) ($_POST['servicio'] ?? 0);
        $fecha = trim($_POST['fecha'] ?? '');
        $hora = trim($_POST['hora'] ?? '');

        if ($socioId <= 0 || $servicioId <= 0 || !esFechaValida($fecha) || !esHoraValida($hora)) {
            $error = 'Debes seleccionar socio, servicio, fecha válida y hora válida para crear la cita.';
        } elseif ($fecha < $hoy) {
            $error = 'No está permitido crear una cita en una fecha ya pasada.';
        } else {
            $horaNormalizada = strlen($hora) === 5 ? $hora . ':00' : $hora;
            $socioObj = obtenerSocioPorId($pdo, $socioId);
            $servicioObj = obtenerServicioPorId($pdo, $servicioId);

            if (!$socioObj || !$servicioObj) {
                $error = 'El socio o servicio seleccionado no es válido.';
            } else {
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

                    $fechaObj = new DateTime($fecha);
                    establecerFlash('exito', 'Cita registrada correctamente.');
                    header(
                        'Location: citas.php?mes=' . (int) $fechaObj->format('n')
                        . '&anio=' . (int) $fechaObj->format('Y')
                        . '&dia=' . urlencode($fecha)
                    );
                    exit;
                }
            }
        }
    } elseif ($accion === 'borrar') {
        $socioId = (int) ($_POST['socio'] ?? 0);
        $fecha = trim($_POST['fecha'] ?? '');
        $hora = trim($_POST['hora'] ?? '');

        if ($socioId <= 0 || !esFechaValida($fecha) || !esHoraValida($hora)) {
            $error = 'Datos de cita no válidos para realizar la cancelación.';
        } elseif ($fecha <= $hoy) {
            $error = 'Solo se pueden borrar citas de fechas futuras (no se permiten cancelaciones del día actual ni de fechas pasadas).';
        } else {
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
                $fechaObj = new DateTime($fecha);
                establecerFlash('exito', 'Cita cancelada y eliminada correctamente.');
                header(
                    'Location: citas.php?mes=' . (int) $fechaObj->format('n')
                    . '&anio=' . (int) $fechaObj->format('Y')
                    . '&dia=' . urlencode($fecha)
                );
                exit;
            }
            $error = 'No se pudo cancelar la cita (puede que ya no exista o no sea una fecha futura).';
        }
    }
}

$socios = $esAdministrador ? obtenerSocios($pdo) : [];
$servicios = $esAdministrador ? obtenerServicios($pdo) : [];
$citasDelMes = obtenerCitasDelMes($pdo, $anio, $mes, $soloSocioId);

// Agrupo las citas del mes por fecha
$citasPorDia = [];
foreach ($citasDelMes as $cita) {
    $citasPorDia[$cita['fecha']][] = $cita;
}

$citasDiaSeleccionado = $diaSeleccionado !== '' ? ($citasPorDia[$diaSeleccionado] ?? []) : [];
$resultadosBusqueda = ($esAdministrador && $valorBusqueda !== '')
    ? buscarCitas($pdo, $criterioBusqueda, $valorBusqueda)
    : [];

$primerDiaMes = new DateTime(sprintf('%04d-%02d-01', $anio, $mes));
$mesAnteriorObj = (clone $primerDiaMes)->modify('-1 month');
$mesSiguienteObj = (clone $primerDiaMes)->modify('+1 month');
$totalDiasMes = (int) $primerDiaMes->format('t');
$diaSemanaInicio = (int) $primerDiaMes->format('N');

// Tabla de citas para el Administrador (con socio, teléfono y cancelación de futuras)
function renderTablaCitasAdmin(array $listaCitas, string $hoy): void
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

// Tabla de citas de solo lectura para Socio/Cliente (servicio, fecha, hora y estado)
function renderTablaCitasSocio(array $listaCitas, string $hoy): void
{
    if (empty($listaCitas)) {
        echo '<p class="estado-vacio">No tienes citas registradas en este periodo.</p>';
        return;
    }
    ?>
    <div class="tabla-responsiva">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Servicio solicitado</th>
                    <th>Duración</th>
                    <th>Precio</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listaCitas as $cita): ?>
                    <tr>
                        <td><strong><?= e(formatearFecha($cita['fecha'])) ?></strong></td>
                        <td><span class="insignia-hora"><?= e(formatearHora($cita['hora'])) ?></span></td>
                        <td><strong><?= e($cita['servicio_nombre']) ?></strong></td>
                        <td><?= (int) $cita['duracion'] ?> min</td>
                        <td><?= number_format((float) $cita['precio'], 2, ',', '.') ?> &euro;</td>
                        <td>
                            <?php if ($cita['fecha'] > $hoy): ?>
                                <span class="estado-publicacion estado-publicada">Próxima</span>
                            <?php elseif ($cita['fecha'] === $hoy): ?>
                                <span class="estado-publicacion estado-programada">Hoy</span>
                            <?php else: ?>
                                <span class="etiqueta-bloqueo">Realizada</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

renderCabecera($esAdministrador ? 'Citas' : 'Mis citas', 'citas', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1><?= $esAdministrador ? 'Agenda y Calendario de Citas' : 'Mis Citas en el Club' ?></h1>
        <p>
            <?php if ($esAdministrador): ?>
                Consulta el calendario mensual, reserva citas en fechas actuales o futuras, busca citas y cancela reservas futuras con al menos un día de antelación.
            <?php else: ?>
                Consulta en tu calendario mensual todas las citas que has tenido o tienes reservadas (solo consulta; para cambios contacta con recepción).
            <?php endif; ?>
        </p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<?php if ($esAdministrador): ?>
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
                    <?php renderTablaCitasAdmin($resultadosBusqueda, $hoy); ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>

<!-- Calendario mensual interactivo (completo para Admin, solo sus citas para Socio) -->
<section class="panel calendario-panel">
    <div class="calendario-cabecera">
        <div>
            <h2><?= e(nombreMes($mes) . ' ' . $anio) ?></h2>
            <p class="subtitulo-seccion">
                <?= $esAdministrador ? 'Total de citas en este mes:' : 'Tus citas en este mes:' ?>
                <strong><?= count($citasDelMes) ?></strong>. Haz clic en un día para ver su detalle.
            </p>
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

        <?php for ($hueco = 1; $hueco < $diaSemanaInicio; $hueco++): ?>
            <div class="cal-celda cal-vacia"></div>
        <?php endfor; ?>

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
                            <li>
                                <?= e(formatearHora($c['hora'])) ?> &middot;
                                <?= e(resumirTexto($esAdministrador ? $c['socio_nombre'] : $c['servicio_nombre'], 15)) ?>
                            </li>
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
            <h2><?= $esAdministrador ? 'Citas del día ' : 'Tus citas del día ' ?><?= e(formatearFecha($diaSeleccionado)) ?></h2>
            <span class="insignia"><?= count($citasDiaSeleccionado) ?> citas</span>
        </div>
        <?php
        if ($esAdministrador) {
            renderTablaCitasAdmin($citasDiaSeleccionado, $hoy);
        } else {
            renderTablaCitasSocio($citasDiaSeleccionado, $hoy);
        }
        ?>
    <?php else: ?>
        <div class="barra-busqueda-panel">
            <h2><?= $esAdministrador ? 'Todas las citas de ' : 'Todas tus citas de ' ?><?= e(nombreMes($mes) . ' ' . $anio) ?></h2>
            <span class="insignia"><?= count($citasDelMes) ?> citas</span>
        </div>
        <?php
        if ($esAdministrador) {
            renderTablaCitasAdmin($citasDelMes, $hoy);
        } else {
            renderTablaCitasSocio($citasDelMes, $hoy);
        }
        ?>
    <?php endif; ?>
</section>

<?php if ($diaSeleccionado !== '' && !empty($citasDelMes)): ?>
    <section class="panel">
        <div class="barra-busqueda-panel">
            <h2><?= $esAdministrador ? 'Resumen completo de citas de ' : 'Resumen de tus citas de ' ?><?= e(nombreMes($mes) . ' ' . $anio) ?></h2>
            <span class="insignia"><?= count($citasDelMes) ?> en total</span>
        </div>
        <?php
        if ($esAdministrador) {
            renderTablaCitasAdmin($citasDelMes, $hoy);
        } else {
            renderTablaCitasSocio($citasDelMes, $hoy);
        }
        ?>
    </section>
<?php endif; ?>

<?php
renderPie($prefijoRuta);
