<?php
/*
 * Vista individual de una noticia.
 * Se llega desde los botones "Leer noticia completa" de la portada o del listado de noticias.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
requerirAutenticacion($prefijoRuta, ['admin', 'socio', 'normal']);
$pdo = obtenerConexion();

// Cojo el ID de la URL y busco esa noticia en la base de datos
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$noticia = $id > 0 ? obtenerNoticiaPorId($pdo, $id) : null;

renderCabecera($noticia ? $noticia['titulo'] : 'Noticia no encontrada', 'noticias', $prefijoRuta);
?>

<?php if (!$noticia): ?>
    <section class="panel">
        <h1>Noticia no encontrada</h1>
        <p>La noticia solicitada no existe o el enlace no es válido.</p>
        <div class="acciones-formulario">
            <a href="noticias.php" class="btn btn-primario">Volver a noticias</a>
            <a href="../index.php" class="btn btn-contorno">Ir al inicio</a>
        </div>
    </section>
<?php else: ?>
    <article class="panel noticia-detalle">
        <div class="noticia-detalle-cabecera">
            <span class="fecha-meta">Fecha de publicación: <?= e(formatearFecha($noticia['fecha_publicacion'])) ?></span>
            <h1><?= e($noticia['titulo']) ?></h1>
        </div>

        <div class="noticia-detalle-imagen">
            <img src="<?= e($prefijoRuta . $noticia['imagen']) ?>" alt="<?= e($noticia['titulo']) ?>">
        </div>

        <div class="noticia-detalle-cuerpo">
            <!-- nl2br respeta los saltos de línea del contenido al mostrarlo en HTML -->
            <p><?= nl2br(e($noticia['contenido'])) ?></p>
        </div>

        <div class="acciones-formulario">
            <a href="noticias.php" class="btn btn-primario">Volver al listado de noticias</a>
            <a href="../index.php" class="btn btn-contorno">Volver al inicio</a>
        </div>
    </article>
<?php endif; ?>

<?php
renderPie($prefijoRuta);
