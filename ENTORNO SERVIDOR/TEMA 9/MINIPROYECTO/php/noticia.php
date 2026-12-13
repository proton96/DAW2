<?php
/*
 * Vista individual de una noticia.
 * - Usuarios autenticados (Admin o Socio): pueden abrir cualquier noticia desde el listado o portada.
 * - Usuarios anónimos: solo pueden abrir noticias ya publicadas (desde las 3 de portada);
 *   si intentan abrir una noticia programada/futura, se les redirige a Acceder.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
iniciarSesion();
$pdo = obtenerConexion();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$noticia = $id > 0 ? obtenerNoticiaPorId($pdo, $id) : null;
$autenticado = estaAutenticado();

if ($noticia && !$autenticado && $noticia['fecha_publicacion'] > date('Y-m-d')) {
    establecerFlash('error', 'Debes iniciar sesión para ver noticias aún no publicadas.');
    header('Location: acceder.php');
    exit;
}

renderCabecera($noticia ? $noticia['titulo'] : 'Noticia no encontrada', $autenticado ? 'noticias' : 'inicio', $prefijoRuta);
?>

<?php if (!$noticia): ?>
    <section class="panel">
        <h1>Noticia no encontrada</h1>
        <p>La noticia solicitada no existe o el enlace no es válido.</p>
        <div class="acciones-formulario">
            <?php if ($autenticado): ?>
                <a href="noticias.php" class="btn btn-primario">Volver a noticias</a>
            <?php endif; ?>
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
            <p><?= nl2br(e($noticia['contenido'])) ?></p>
        </div>

        <div class="acciones-formulario">
            <?php if ($autenticado): ?>
                <a href="noticias.php" class="btn btn-primario">Volver al listado de noticias</a>
            <?php endif; ?>
            <a href="../index.php" class="btn btn-contorno">Volver al inicio</a>
        </div>
    </article>
<?php endif; ?>

<?php
renderPie($prefijoRuta);
