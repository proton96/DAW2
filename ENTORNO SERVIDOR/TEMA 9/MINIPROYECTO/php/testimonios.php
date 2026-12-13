<?php
/*
 * Sección de TESTIMONIOS.
 * - Usuario anónimo y Administrador: pueden ver la lista completa de testimonios.
 * - Socio/Cliente: además de verlos, puede publicar nuevos testimonios asociados
 *   automáticamente a su usuario en sesión.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
iniciarSesion();
$pdo = obtenerConexion();

$esCliente = esSocio();
$usuario = usuarioActual();
$error = obtenerFlash('error');
$exito = obtenerFlash('exito') ?? ($_GET['ok'] ?? null);

// Solo un socio autenticado puede enviar nuevos testimonios (asociado automáticamente a su sesión)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$esCliente || !$usuario) {
        establecerFlash('error', 'Solo los socios identificados pueden publicar testimonios.');
        header('Location: testimonios.php');
        exit;
    }

    $autor = (int) $usuario['id'];
    $contenido = trim($_POST['contenido'] ?? '');
    $fecha = trim($_POST['fecha'] ?? date('Y-m-d'));

    if ($contenido === '' || !esFechaValida($fecha)) {
        $error = 'Debes indicar una fecha válida y escribir el contenido del testimonio.';
    } else {
        $socioExiste = obtenerSocioPorId($pdo, $autor);
        if (!$socioExiste) {
            $error = 'No se ha podido verificar tu cuenta de socio.';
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

            establecerFlash('exito', 'Tu testimonio se ha publicado correctamente.');
            header('Location: testimonios.php');
            exit;
        }
    }
}

$testimonios = obtenerTestimonios($pdo);

renderCabecera('Testimonios', 'testimonios', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Testimonios de los Socios</h1>
        <p>
            <?php if ($esCliente): ?>
                Opiniones reales ordenadas de la más reciente a la más antigua. Comparte tu experiencia con tu cuenta de socio.
            <?php else: ?>
                Opiniones reales de nuestros socios ordenadas de la fecha más cercana a la más lejana.
            <?php endif; ?>
        </p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<?php if ($esCliente): ?>
    <div class="layout-dos-columnas">
        <section class="panel">
            <h2>Publicar mi testimonio</h2>
            <div class="autor-sesion-ficha">
                <img src="<?= e($prefijoRuta . ($usuario['foto'] ?: 'imagenes/socios/default.svg')) ?>"
                     alt="<?= e($usuario['nombre']) ?>"
                     class="avatar-mini">
                <div>
                    <strong><?= e($usuario['nombre']) ?></strong>
                    <div class="texto-tenue texto-xs">Se registrará automáticamente con tu usuario (<code><?= e($usuario['usuario']) ?></code>)</div>
                </div>
            </div>

            <form action="testimonios.php" method="post" class="formulario">
                <div class="campo">
                    <label for="fecha">Fecha del testimonio</label>
                    <input type="date" id="fecha" name="fecha" required
                           value="<?= e($_POST['fecha'] ?? date('Y-m-d')) ?>">
                </div>

                <div class="campo">
                    <label for="contenido">Tu experiencia en el club</label>
                    <textarea id="contenido" name="contenido" rows="5" required
                              placeholder="Cuéntanos qué te parecen las instalaciones, monitores o actividades..."><?= e($_POST['contenido'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primario">Publicar testimonio</button>
            </form>
        </section>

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
                                    <img src="<?= e($prefijoRuta . ($item['autor_foto'] ?: 'imagenes/socios/default.svg')) ?>"
                                         alt="<?= e($item['autor_nombre']) ?>"
                                         class="avatar-mini">
                                    <div>
                                        <strong><?= e($item['autor_nombre']) ?></strong>
                                        <span>Testimonio #<?= (int) $item['id'] ?></span>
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
<?php else: ?>
    <!-- Vista de solo lectura para anónimos y Administrador -->
    <section class="panel">
        <div class="barra-busqueda-panel">
            <h2>Todos los testimonios (<?= count($testimonios) ?>)</h2>
            <?php if (!$usuario): ?>
                <a href="acceder.php" class="btn btn-contorno btn-sm">Accede como socio para opinar</a>
            <?php else: ?>
                <span class="insignia">Vista completa</span>
            <?php endif; ?>
        </div>

        <?php if (empty($testimonios)): ?>
            <p class="estado-vacio">Todavía no hay testimonios registrados.</p>
        <?php else: ?>
            <div class="lista-testimonios">
                <?php foreach ($testimonios as $item): ?>
                    <article class="tarjeta-testimonio">
                        <div class="testimonio-cabecera">
                            <div class="testimonio-autor">
                                <img src="<?= e($prefijoRuta . ($item['autor_foto'] ?: 'imagenes/socios/default.svg')) ?>"
                                     alt="<?= e($item['autor_nombre']) ?>"
                                     class="avatar-mini">
                                <div>
                                    <strong><?= e($item['autor_nombre']) ?></strong>
                                    <span>Testimonio #<?= (int) $item['id'] ?></span>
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
<?php endif; ?>

<?php
renderPie($prefijoRuta);
