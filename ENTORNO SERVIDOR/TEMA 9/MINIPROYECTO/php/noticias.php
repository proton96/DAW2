<?php
/*
 * Sección de NOTICIAS.
 * Aquí el dueño del club puede subir noticias nuevas indicando a partir de qué fecha se publican,
 * y ver todas las que ya ha subido paginadas de 4 en 4.
 * Igual que en testimonios, no se pueden buscar, modificar ni borrar.
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
requerirAutenticacion($prefijoRuta, ['admin', 'socio', 'normal']);
$pdo = obtenerConexion();

$error = null;
$exito = $_GET['ok'] ?? null;

// Guardado de una noticia nueva
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $contenido = trim($_POST['contenido'] ?? '');
    $fechaPublicacion = trim($_POST['fecha_publicacion'] ?? date('Y-m-d'));

    if ($titulo === '' || $contenido === '' || !DateTime::createFromFormat('Y-m-d', $fechaPublicacion)) {
        $error = 'Debes indicar un título, un contenido y una fecha de publicación válida.';
    } else {
        $errorImagen = null;
        $rutaImagen = procesarSubidaImagen($_FILES['imagen'] ?? [], 'noticias', $prefijoRuta, null, $errorImagen);

        if ($errorImagen !== null) {
            $error = $errorImagen;
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO noticia (titulo, contenido, imagen, fecha_publicacion)
                 VALUES (:titulo, :contenido, :imagen, :fecha_publicacion)'
            );
            $stmt->execute([
                ':titulo'            => $titulo,
                ':contenido'         => $contenido,
                ':imagen'            => $rutaImagen,
                ':fecha_publicacion' => $fechaPublicacion,
            ]);

            header('Location: noticias.php?ok=' . urlencode('Noticia guardada correctamente.'));
            exit;
        }
    }
}

// Calculo la paginación mostrando exactamente 4 noticias por página
$porPagina = 4;
$totalNoticias = contarNoticias($pdo);
$totalPaginas = max(1, (int) ceil($totalNoticias / $porPagina));
$paginaActual = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
$paginaActual = max(1, min($totalPaginas, $paginaActual));
$desplazamiento = ($paginaActual - 1) * $porPagina;

$noticias = obtenerNoticiasPaginadas($pdo, $porPagina, $desplazamiento);
$hoy = date('Y-m-d');

renderCabecera('Noticias', 'noticias', $prefijoRuta);
?>

<div class="cabecera-pagina">
    <div>
        <h1>Noticias del Club</h1>
        <p>Publica nuevas noticias indicando su fecha de publicación y consulta el archivo paginado de 4 en 4.</p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<div class="layout-dos-columnas">
    <!-- Formulario de alta de noticia -->
    <section class="panel">
        <h2>Nueva noticia</h2>
        <form action="noticias.php" method="post" enctype="multipart/form-data" class="formulario">
            <div class="campo">
                <label for="titulo">Título de la noticia</label>
                <input type="text" id="titulo" name="titulo" required maxlength="200"
                       value="<?= e($_POST['titulo'] ?? '') ?>">
            </div>

            <div class="campo">
                <label for="fecha_publicacion">Fecha de publicación</label>
                <input type="date" id="fecha_publicacion" name="fecha_publicacion" required
                       value="<?= e($_POST['fecha_publicacion'] ?? date('Y-m-d')) ?>">
                <small class="nota-ayuda">Las noticias con fecha futura no aparecerán en la portada hasta ese día.</small>
            </div>

            <div class="campo">
                <label for="imagen">Imagen asociada</label>
                <input type="file" id="imagen" name="imagen" accept="image/*" data-preview="preview-noticia">
                <img id="preview-noticia" class="miniatura-preview oculto" alt="Vista previa de la noticia">
            </div>

            <div class="campo">
                <label for="contenido">Contenido completo</label>
                <textarea id="contenido" name="contenido" rows="6" required
                          placeholder="Redacta el cuerpo completo de la noticia..."><?= e($_POST['contenido'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primario">Guardar noticia</button>
        </form>
    </section>

    <!-- Listado paginado de 4 en 4 con foto, título, resumen y botón a noticia completa -->
    <section class="panel">
        <div class="barra-busqueda-panel">
            <h2>Listado de noticias (<?= $totalNoticias ?>)</h2>
            <span class="insignia">Página <?= $paginaActual ?> de <?= $totalPaginas ?></span>
        </div>

        <?php if (empty($noticias)): ?>
            <p class="estado-vacio">Todavía no hay noticias registradas en la aplicación.</p>
        <?php else: ?>
            <div class="lista-noticias-paginada">
                <?php foreach ($noticias as $noticia): ?>
                    <?php $esProgramada = $noticia['fecha_publicacion'] > $hoy; ?>
                    <article class="item-noticia-lista">
                        <img src="<?= e($prefijoRuta . $noticia['imagen']) ?>"
                             alt="<?= e($noticia['titulo']) ?>"
                             class="thumb-noticia">
                        <div class="item-noticia-info">
                            <div class="noticia-meta-fila">
                                <span class="fecha-meta">Publicación: <?= e(formatearFecha($noticia['fecha_publicacion'])) ?></span>
                                <span class="estado-publicacion <?= $esProgramada ? 'estado-programada' : 'estado-publicada' ?>">
                                    <?= $esProgramada ? 'Programada' : 'Publicada' ?>
                                </span>
                            </div>
                            <h3><?= e($noticia['titulo']) ?></h3>
                            <p><?= e(resumirTexto($noticia['contenido'], 150)) ?></p>
                            <a href="noticia.php?id=<?= (int) $noticia['id'] ?>" class="btn btn-primario btn-sm">Ver noticia completa</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Controles de paginación -->
            <?php if ($totalPaginas > 1): ?>
                <nav class="paginacion" aria-label="Paginación de noticias">
                    <?php if ($paginaActual > 1): ?>
                        <a href="noticias.php?pagina=<?= $paginaActual - 1 ?>" class="btn btn-contorno btn-sm">&laquo; Anterior</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                        <a href="noticias.php?pagina=<?= $i ?>"
                           class="btn btn-sm <?= $i === $paginaActual ? 'btn-primario' : 'btn-contorno' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($paginaActual < $totalPaginas): ?>
                        <a href="noticias.php?pagina=<?= $paginaActual + 1 ?>" class="btn btn-contorno btn-sm">Siguiente &raquo;</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<?php
renderPie($prefijoRuta);
