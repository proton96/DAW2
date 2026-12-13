<?php
/*
 * Sección de NOTICIAS (solo usuarios autenticados: Administrador y Socio/Cliente).
 * - Administrador: puede ver las noticias paginadas de 4 en 4 e insertar nuevas.
 * - Socio/Cliente: puede ver todas las noticias paginadas de 4 en 4, pero no añadir nuevas.
 * - Usuario anónimo: bloqueado (redirige a Acceder).
 */

require_once 'conexion.php';
require_once 'funciones.php';

$prefijoRuta = '../';
requerirAutenticacion($prefijoRuta);
$pdo = obtenerConexion();

$esAdministrador = esAdmin();
$error = obtenerFlash('error');
$exito = obtenerFlash('exito') ?? ($_GET['ok'] ?? null);

// Solo el Administrador puede dar de alta nuevas noticias
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$esAdministrador) {
        establecerFlash('error', 'Solo el Administrador puede publicar nuevas noticias.');
        header('Location: noticias.php');
        exit;
    }

    $titulo = trim($_POST['titulo'] ?? '');
    $contenido = trim($_POST['contenido'] ?? '');
    $fechaPublicacion = trim($_POST['fecha_publicacion'] ?? date('Y-m-d'));

    if ($titulo === '' || $contenido === '' || !esFechaValida($fechaPublicacion)) {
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

            establecerFlash('exito', 'Noticia guardada correctamente.');
            header('Location: noticias.php');
            exit;
        }
    }
}

// Paginación de 4 en 4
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
        <p>
            <?php if ($esAdministrador): ?>
                Publica nuevas noticias indicando su fecha de publicación y consulta el archivo paginado de 4 en 4.
            <?php else: ?>
                Consulta el archivo completo de noticias del club paginado de 4 en 4.
            <?php endif; ?>
        </p>
    </div>
</div>

<?php renderAlertas($exito, $error); ?>

<?php if ($esAdministrador): ?>
    <div class="layout-dos-columnas">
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
<?php else: ?>
    <!-- Vista de solo lectura paginada de 4 en 4 para Socio/Cliente -->
    <section class="panel">
        <div class="barra-busqueda-panel">
            <h2>Archivo de noticias (<?= $totalNoticias ?>)</h2>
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
                                    <?= $esProgramada ? 'Próxima publicación' : 'Publicada' ?>
                                </span>
                            </div>
                            <h3><?= e($noticia['titulo']) ?></h3>
                            <p><?= e(resumirTexto($noticia['contenido'], 170)) ?></p>
                            <a href="noticia.php?id=<?= (int) $noticia['id'] ?>" class="btn btn-primario btn-sm">Leer noticia completa</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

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
<?php endif; ?>

<?php
renderPie($prefijoRuta);
