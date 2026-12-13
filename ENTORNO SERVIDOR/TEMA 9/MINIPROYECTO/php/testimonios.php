<?php
/*
 * Sección de TESTIMONIOS.
 * Muestra todos los testimonios ordenados por fecha (de la más cercana a la más lejana)
 * y permite insertar nuevos testimonios asociándolos a un socio.
 * Según el enunciado, aquí no se puede buscar, editar ni borrar.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
requerirAutenticacion($prefijoRuta, ['admin', 'socio', 'normal']);
$pdo = obtenerConexion();

$error = null;
$exito = $_GET['ok'] ?? null;

// Alta de un nuevo testimonio
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $autor = (int) ($_POST['autor'] ?? 0);
    $contenido = trim($_POST['contenido'] ?? '');
    $fecha = trim($_POST['fecha'] ?? date('Y-m-d'));

    if ($autor <= 0 || $contenido === '' || !DateTime::createFromFormat('Y-m-d', $fecha)) {
        $error = 'Selecciona un socio válido, indica la fecha y escribe el contenido del testimonio.';
    } else {
        // Compruebo que el socio exista antes de insertar para respetar la clave foránea
        $socioExiste = obtenerSocioPorId($pdo, $autor);
        if (!$socioExiste) {
            $error = 'El socio seleccionado no existe.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO testimonio (autor, contenido, fecha)
                 VALUES (:autor, :contenido, :fecha)'
            );
            $stmt->execute([
                ':autor'     => $autor,
                ':contenido' => $contenido,
                ':fecha'     => $fecha,
            ]);

            header('Location: testimonios.php?ok=' . urlencode('Testimonio publicado correctamente.'));
            exit;
        }
    }
}

// Cargo los socios para el desplegable y todos los testimonios ordenados por fecha descendente
$socios = obtenerSocios($pdo);
$testimonios = obtenerTestimonios($pdo);

renderCabecera('Testimonios', 'testimonios', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Testimonios de los Socios</h1>
        <p>Opiniones reales ordenadas de la fecha más cercana a la más lejana. Puedes añadir nuevos testimonios.</p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<div class="layout-dos-columnas">
    <!-- Formulario para añadir un testimonio nuevo -->
    <section class="panel">
        <h2>Nuevo testimonio</h2>
        <form action="testimonios.php" method="post" class="formulario">
            <div class="campo">
                <label for="autor">Socio autor</label>
                <select id="autor" name="autor" required>
                    <option value="">-- Selecciona un socio --</option>
                    <?php foreach ($socios as $socio): ?>
                        <option value="<?= (int) $socio['id'] ?>"
                            <?= ((int) ($_POST['autor'] ?? 0) === (int) $socio['id']) ? 'selected' : '' ?>>
                            <?= e($socio['nombre']) ?> (#<?= (int) $socio['id'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label for="fecha">Fecha del testimonio</label>
                <input type="date" id="fecha" name="fecha" required
                       value="<?= e($_POST['fecha'] ?? date('Y-m-d')) ?>">
            </div>

            <div class="campo">
                <label for="contenido">Contenido del testimonio</label>
                <textarea id="contenido" name="contenido" rows="5" required
                          placeholder="Escribe aquí la experiencia del socio en el club..."><?= e($_POST['contenido'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primario">Publicar testimonio</button>
        </form>
    </section>

    <!-- Listado completo con todos los datos de cada testimonio -->
    <section class="panel">
        <h2>Todos los testimonios (<?= count($testimonios) ?>)</h2>

        <?php if (empty($testimonios)): ?>
            <p class="estado-vacio">Todavía no hay testimonios registrados.</p>
        <?php else: ?>
            <div class="lista-testimonios">
                <?php foreach ($testimonios as $item): ?>
                    <article class="tarjeta-testimonio">
                        <div class="testimonio-cabecera">
                            <div class="testimonio-autor">
                                <img src="<?= e($prefijoRuta . $item['autor_foto']) ?>"
                                     alt="<?= e($item['autor_nombre']) ?>"
                                     class="avatar-mini">
                                <div>
                                    <strong><?= e($item['autor_nombre']) ?></strong>
                                    <span>ID Testimonio #<?= (int) $item['id'] ?> &middot; Socio #<?= (int) $item['autor'] ?></span>
                                </div>
                            </div>
                            <span class="insignia"><?= e(formatearFecha($item['fecha'])) ?></span>
                        </div>
                        <p class="testimonio-cuerpo">&ldquo;<?= e($item['contenido']) ?>&rdquo;</p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php
renderPie($prefijoRuta);
