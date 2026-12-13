<?php
/*
 * Página de inicio (index.php).
 * Está en la raíz del proyecto fuera de cualquier carpeta como pide el enunciado.
 * Enseña las 3 últimas noticias ya publicadas, 1 testimonio aleatorio diferente en cada visita
 * y una zona de contacto informativa.
 */

// Arranco la sesión para gestionar autenticación, avisos y el último testimonio mostrado
require_once 'php/conexion.php';
require_once 'php/funciones.php';

iniciarSesion();

// Como estamos en la raíz, el prefijo para las rutas relativas es vacío
$prefijoRuta = '';
$pdo = obtenerConexion();
$usuario = usuarioActual();
$exito = obtenerFlash('exito');
$error = obtenerFlash('error');

// Cargo solo las 3 últimas noticias cuya fecha de publicación ya haya pasado (o sea hoy)
$ultimasNoticias = obtenerUltimasNoticiasPublicadas($pdo);

// Pido un testimonio distinto al último guardado en sesión y actualizo la sesión con el nuevo
$ultimoTestimonioId = isset($_SESSION['ultimo_testimonio_id']) ? (int) $_SESSION['ultimo_testimonio_id'] : null;
$testimonio = obtenerTestimonioAleatorio($pdo, $ultimoTestimonioId);
if ($testimonio) {
    $_SESSION['ultimo_testimonio_id'] = (int) $testimonio['id'];
}

// Pinto la cabecera y el menú común
renderCabecera('Inicio', 'inicio', $prefijoRuta);
renderAlertas($exito, $error);
?>

<!-- Bloque de bienvenida con accesos directos adaptados a la sesión actual -->
<section class="hero">
    <div class="hero-texto">
        <span class="etiqueta-hero">
            <?= $usuario ? 'Sesión activa: ' . e($usuario['nombre_completo']) . ' (' . e($usuario['tipo']) . ')' : 'Gestión del Club Deportivo' ?>
        </span>
        <h1>Bienvenido al Panel de Gestión del Club</h1>
        <p>Administra de forma ágil los socios, el catálogo de servicios, las citas del calendario mensual, los testimonios y las noticias publicadas para tu comunidad deportiva.</p>
        <div class="hero-acciones">
            <?php if ($usuario): ?>
                <a href="php/citas.php" class="btn btn-primario">Ver calendario de citas</a>
                <a href="php/usuarios.php" class="btn btn-secundario">
                    <?= $usuario['tipo'] === 'admin' ? 'Gestionar usuarios' : 'Mis datos de usuario' ?>
                </a>
            <?php else: ?>
                <a href="php/login.php" class="btn btn-primario">Iniciar sesión</a>
                <a href="php/usuarios.php" class="btn btn-secundario">Crear cuenta de usuario</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-accesos">
        <?php if ($usuario): ?>
            <a href="php/socios.php" class="acceso-rapido">
                <strong>Socios</strong>
                <span>Altas, búsqueda y edición</span>
            </a>
            <?php if (puedeAccederAServicios()): ?>
                <a href="php/servicios.php" class="acceso-rapido">
                    <strong>Servicios</strong>
                    <span>Catálogo y tarifas</span>
                </a>
            <?php endif; ?>
            <a href="php/citas.php" class="acceso-rapido">
                <strong>Agenda mensual</strong>
                <span>Calendario y reservas</span>
            </a>
            <a href="php/usuarios.php" class="acceso-rapido">
                <strong>Usuarios</strong>
                <span><?= $usuario['tipo'] === 'admin' ? 'Listado y borrado' : 'Editar mi perfil' ?></span>
            </a>
        <?php else: ?>
            <a href="php/login.php" class="acceso-rapido">
                <strong>Iniciar sesión</strong>
                <span>Accede con tu login</span>
            </a>
            <a href="php/usuarios.php" class="acceso-rapido">
                <strong>Registro</strong>
                <span>Crea tu cuenta (normal o socio)</span>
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
        <a href="php/noticias.php" class="btn btn-contorno">Ver todas las noticias</a>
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
                        <!-- Muestro solo los primeros caracteres del cuerpo y un botón para abrirla entera -->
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

    <!-- Zona de contacto puramente informativa (el enunciado indica que no se gestiona en servidor) -->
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
// Cierro el main y pinto el pie de página común
renderPie($prefijoRuta);
