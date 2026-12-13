<?php
/*
 * Página de inicio (index.php).
 * Accesible para cualquier usuario (anónimo, Administrador o Socio/Cliente).
 * Muestra el menú adaptado al rol, las 3 últimas noticias ya publicadas,
 * 1 testimonio aleatorio diferente en cada visita y la zona de contacto informativa.
 */

require_once 'php/conexion.php';
require_once 'php/funciones.php';

iniciarSesion();

$prefijoRuta = '';
$pdo = obtenerConexion();
$usuario = usuarioActual();
$exito = obtenerFlash('exito');
$error = obtenerFlash('error');

// Cargo las 3 últimas noticias ya publicadas (fecha_publicacion <= hoy)
$ultimasNoticias = obtenerUltimasNoticiasPublicadas($pdo);

// Pido un testimonio aleatorio distinto al último guardado en sesión
$ultimoTestimonioId = isset($_SESSION['ultimo_testimonio_id']) ? (int) $_SESSION['ultimo_testimonio_id'] : null;
$testimonio = obtenerTestimonioAleatorio($pdo, $ultimoTestimonioId);
if ($testimonio) {
    $_SESSION['ultimo_testimonio_id'] = (int) $testimonio['id'];
}

renderCabecera('Inicio', 'inicio', $prefijoRuta);
renderAlertas($exito, $error);
?>

<!-- Bloque de bienvenida con accesos directos adaptados al tipo de usuario -->
<section class="hero">
    <div class="hero-texto">
        <span class="etiqueta-hero">
            <?php if (!$usuario): ?>
                Club Deportivo Atlántida
            <?php elseif (esAdmin()): ?>
                Panel de Administración
            <?php else: ?>
                Zona Privada de Socio &middot; <?= e($usuario['nombre']) ?>
            <?php endif; ?>
        </span>
        <h1>
            <?php if (!$usuario): ?>
                Bienvenido al Club Deportivo Atlántida
            <?php elseif (esAdmin()): ?>
                Panel de Gestión del Administrador
            <?php else: ?>
                Hola, <?= e($usuario['nombre']) ?>
            <?php endif; ?>
        </h1>
        <p>
            <?php if (!$usuario): ?>
                Descubre nuestros servicios deportivos, conoce la opinión de nuestros socios y accede a tu área privada para consultar tus citas, productos y datos personales.
            <?php elseif (esAdmin()): ?>
                Administra de forma integral los socios, el catálogo de servicios, las citas del calendario mensual, las noticias y el inventario de productos del club.
            <?php else: ?>
                Consulta tu calendario personal de citas, actualiza tus datos de contacto, comparte tu testimonio y explora los servicios y productos del club.
            <?php endif; ?>
        </p>
        <div class="hero-acciones">
            <?php if (!$usuario): ?>
                <a href="php/acceder.php" class="btn btn-primario">Acceder a mi cuenta</a>
                <a href="php/servicios.php" class="btn btn-secundario">Ver servicios del club</a>
            <?php elseif (esAdmin()): ?>
                <a href="php/citas.php" class="btn btn-primario">Ver calendario de citas</a>
                <a href="php/socios.php" class="btn btn-secundario">Gestionar socios</a>
            <?php else: ?>
                <a href="php/citas.php" class="btn btn-primario">Consultar mis citas</a>
                <a href="php/mis_datos.php" class="btn btn-secundario">Mis datos personales</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-accesos">
        <?php if (!$usuario): ?>
            <a href="php/servicios.php" class="acceso-rapido">
                <strong>Servicios</strong>
                <span>Actividades y tarifas</span>
            </a>
            <a href="php/testimonios.php" class="acceso-rapido">
                <strong>Testimonios</strong>
                <span>Opiniones de socios</span>
            </a>
            <a href="php/acceder.php" class="acceso-rapido">
                <strong>Acceder</strong>
                <span>Zona privada del club</span>
            </a>
            <a href="#contacto" class="acceso-rapido">
                <strong>Contacto</strong>
                <span>Información y horarios</span>
            </a>
        <?php elseif (esAdmin()): ?>
            <a href="php/socios.php" class="acceso-rapido">
                <strong>Socios</strong>
                <span>Altas, búsqueda y edición</span>
            </a>
            <a href="php/servicios.php" class="acceso-rapido">
                <strong>Servicios</strong>
                <span>Catálogo y tarifas</span>
            </a>
            <a href="php/citas.php" class="acceso-rapido">
                <strong>Agenda mensual</strong>
                <span>Calendario y reservas</span>
            </a>
            <a href="php/productos.php" class="acceso-rapido">
                <strong>Productos</strong>
                <span>Gestión de tienda (API)</span>
            </a>
        <?php else: ?>
            <a href="php/citas.php" class="acceso-rapido">
                <strong>Mis citas</strong>
                <span>Tu calendario personal</span>
            </a>
            <a href="php/mis_datos.php" class="acceso-rapido">
                <strong>Mis datos</strong>
                <span>Teléfono, foto y clave</span>
            </a>
            <a href="php/productos.php" class="acceso-rapido">
                <strong>Productos</strong>
                <span>Catálogo del club</span>
            </a>
            <a href="php/testimonios.php" class="acceso-rapido">
                <strong>Testimonios</strong>
                <span>Comparte tu opinión</span>
            </a>
        <?php endif; ?>
    </div>
</section>

<!-- Bloque de últimas 3 noticias publicadas -->
<section class="bloque-seccion">
    <div class="seccion-cabecera">
        <div>
            <h2>Últimas noticias</h2>
            <p class="subtitulo-seccion">Las 3 publicaciones más recientes ya disponibles para los socios.</p>
        </div>
        <?php if ($usuario): ?>
            <a href="php/noticias.php" class="btn btn-contorno">Ver todas las noticias</a>
        <?php endif; ?>
    </div>

    <?php if (empty($ultimasNoticias)): ?>
        <p class="estado-vacio">Todavía no hay noticias publicadas hasta la fecha actual.</p>
    <?php else: ?>
        <div class="grid-noticias">
            <?php foreach ($ultimasNoticias as $noticia): ?>
                <article class="tarjeta-noticia">
                    <div class="tarjeta-imagen">
                        <img src="<?= e($prefijoRuta . $noticia['imagen']) ?>" alt="<?= e($noticia['titulo']) ?>">
                    </div>
                    <div class="tarjeta-cuerpo">
                        <span class="fecha-meta">Publicado el <?= e(formatearFecha($noticia['fecha_publicacion'])) ?></span>
                        <h3><?= e($noticia['titulo']) ?></h3>
                        <p><?= e(resumirTexto($noticia['contenido'], 135)) ?></p>
                        <a href="php/noticia.php?id=<?= (int) $noticia['id'] ?>" class="btn btn-primario btn-sm">Leer noticia completa</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Bloque inferior dividido entre el testimonio aleatorio y la zona de contacto -->
<section class="bloque-seccion bloque-testimonio-contacto">
    <div class="columna-testimonio">
        <div class="seccion-cabecera">
            <div>
                <h2>La voz de nuestros socios</h2>
                <p class="subtitulo-seccion">Testimonio aleatorio en cada visita a la portada.</p>
            </div>
            <a href="php/testimonios.php" class="btn btn-contorno btn-sm">Ver todos</a>
        </div>

        <?php if ($testimonio): ?>
            <blockquote class="tarjeta-testimonio-destacado">
                <p class="testimonio-cita">&ldquo;<?= e($testimonio['contenido']) ?>&rdquo;</p>
                <footer class="testimonio-autor">
                    <img src="<?= e($prefijoRuta . $testimonio['autor_foto']) ?>" alt="<?= e($testimonio['autor_nombre']) ?>" class="avatar-mini">
                    <div>
                        <strong><?= e($testimonio['autor_nombre']) ?></strong>
                        <span>Socio del club &middot; <?= e(formatearFecha($testimonio['fecha'])) ?></span>
                    </div>
                </footer>
            </blockquote>
        <?php else: ?>
            <p class="estado-vacio">Aún no hay testimonios registrados.</p>
        <?php endif; ?>
    </div>

    <!-- Zona de contacto puramente informativa -->
    <div class="columna-contacto" id="contacto">
        <div class="seccion-cabecera">
            <div>
                <h2>Zona de contacto</h2>
                <p class="subtitulo-seccion">Información para que los socios soliciten detalles del club.</p>
            </div>
        </div>
        <div class="tarjeta-contacto">
            <div class="contacto-datos">
                <p><strong>Dirección:</strong> Avda. del Deporte, 42 &middot; 41010 Sevilla</p>
                <p><strong>Teléfono:</strong> 954 123 456</p>
                <p><strong>Correo:</strong> info@clubatlantida.es</p>
            </div>
            <form class="formulario-contacto" action="#contacto" method="get">
                <div class="campo">
                    <label for="contacto-nombre">Nombre</label>
                    <input type="text" id="contacto-nombre" placeholder="Tu nombre completo">
                </div>
                <div class="campo">
                    <label for="contacto-email">Correo electrónico</label>
                    <input type="email" id="contacto-email" placeholder="nombre@ejemplo.com">
                </div>
                <div class="campo">
                    <label for="contacto-mensaje">Consulta</label>
                    <textarea id="contacto-mensaje" rows="3" placeholder="¿Sobre qué actividad o servicio deseas información?"></textarea>
                </div>
                <button type="button" class="btn btn-secundario" data-contacto-info="true">Solicitar información</button>
                <p class="nota-ayuda" id="contacto-aviso">Zona informativa de atención al socio (no gestionada en servidor).</p>
            </form>
        </div>
    </div>
</section>

<?php
renderPie($prefijoRuta);
