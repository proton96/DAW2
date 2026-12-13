<?php
/*
 * Archivo central de funciones del proyecto.
 * Aquí tengo todo lo reutilizable: utilidades para fechas/textos, sesiones y control de acceso,
 * la subida de imágenes, las funciones que pintan la cabecera y el pie de página
 * y todas las consultas preparadas a la base de datos.
 */

// Arranca la sesión PHP solo si no estaba iniciada todavía
function iniciarSesion(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Guarda un mensaje temporal en sesión para mostrarlo tras una redirección
function establecerFlash(string $tipo, string $mensaje): void
{
    iniciarSesion();
    $_SESSION['flash_' . $tipo] = $mensaje;
}

// Recupera y borra un mensaje temporal guardado en sesión
function obtenerFlash(string $tipo): ?string
{
    iniciarSesion();
    $clave = 'flash_' . $tipo;
    if (!isset($_SESSION[$clave])) {
        return null;
    }
    $mensaje = (string) $_SESSION[$clave];
    unset($_SESSION[$clave]);
    return $mensaje;
}

// Devuelve los datos del usuario autenticado o null si es anónimo
function usuarioActual(): ?array
{
    iniciarSesion();
    if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
        return null;
    }
    return $_SESSION['usuario'];
}

// Indica si hay una sesión de usuario iniciada
function estaAutenticado(): bool
{
    return usuarioActual() !== null;
}

// Comprueba si el usuario autenticado tiene alguno de los tipos indicados
function esTipoUsuario(string ...$tipos): bool
{
    $usuario = usuarioActual();
    if (!$usuario) {
        return false;
    }
    return in_array($usuario['tipo'] ?? '', $tipos, true);
}

// Comprueba si el usuario actual puede acceder a la sección de Servicios (admin o socio, nunca normal)
function puedeAccederAServicios(): bool
{
    return esTipoUsuario('admin', 'socio');
}

// Protege una sección: obliga a iniciar sesión y comprueba si el tipo de usuario tiene permiso
function requerirAutenticacion(string $prefijoRuta = '../', array $tiposPermitidos = ['admin', 'socio', 'normal']): void
{
    iniciarSesion();
    $usuario = usuarioActual();

    if (!$usuario) {
        establecerFlash('error', 'Debes iniciar sesión para acceder a esa sección.');
        header('Location: ' . $prefijoRuta . 'php/login.php');
        exit;
    }

    if (!in_array($usuario['tipo'], $tiposPermitidos, true)) {
        establecerFlash('error', 'Tu tipo de usuario (' . $usuario['tipo'] . ') no tiene permiso para acceder a esa sección.');
        header('Location: ' . $prefijoRuta . 'index.php');
        exit;
    }
}

// Limpia cualquier dato antes de pintarlo en HTML para evitar problemas con comillas o etiquetas
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Recorta el texto de las noticias en portada y en el listado para que no salga el artículo entero
function resumirTexto(string $texto, int $limite = 140): string
{
    $textoLimpio = trim($texto);
    if (mb_strlen($textoLimpio, 'UTF-8') <= $limite) {
        return $textoLimpio;
    }

    // Corto al límite indicado y busco el último espacio para no partir una palabra por la mitad
    $recorte = mb_substr($textoLimpio, 0, $limite, 'UTF-8');
    $ultimoEspacio = mb_strrpos($recorte, ' ', 0, 'UTF-8');
    if ($ultimoEspacio !== false && $ultimoEspacio > (int) ($limite * 0.6)) {
        $recorte = mb_substr($recorte, 0, $ultimoEspacio, 'UTF-8');
    }

    return $recorte . '...';
}

// Pasa las fechas de MySQL (AAAA-MM-DD) al formato normal español (DD/MM/AAAA)
function formatearFecha(string $fecha): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $fecha);
    return $dt ? $dt->format('d/m/Y') : $fecha;
}

// Quita los segundos de la hora (HH:MM:SS -> HH:MM) para que quede más limpio en pantalla
function formatearHora(string $hora): string
{
    return substr($hora, 0, 5);
}

// Devuelve el nombre del mes en español para el calendario de citas
function nombreMes(int $mes): string
{
    $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
    ];
    return $meses[$mes] ?? '';
}

/*
 * Gestiona la subida de fotos de socios y noticias.
 * Uso siempre rutas relativas ($prefijoRuta) porque el enunciado prohíbe las rutas absolutas.
 * Si el usuario no sube ninguna imagen nueva, mantengo la que tenía o pongo una por defecto.
 */
function procesarSubidaImagen(
    array $archivo,
    string $subcarpeta,
    string $prefijoRuta,
    ?string $rutaActual = null,
    ?string &$error = null
): string {
    $rutaPorDefecto = "imagenes/{$subcarpeta}/default.svg";

    // Si no han seleccionado ningún archivo, no es error: devolvemos la foto actual o la de defecto
    if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return $rutaActual ?: $rutaPorDefecto;
    }

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        $error = 'Error al subir la imagen seleccionada.';
        return $rutaActual ?: $rutaPorDefecto;
    }

    // Limito el tamaño a 5 MB para evitar archivos demasiado pesados
    if ($archivo['size'] > 5 * 1024 * 1024) {
        $error = 'La imagen supera el tamaño máximo permitido (5 MB).';
        return $rutaActual ?: $rutaPorDefecto;
    }

    $extensionesPermitidas = [
        'image/jpeg'    => 'jpg',
        'image/png'     => 'png',
        'image/gif'     => 'gif',
        'image/webp'    => 'webp',
        'image/svg+xml' => 'svg',
    ];

    // Compruebo el tipo MIME real del archivo en vez de fiarme solo de la extensión del nombre
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $archivo['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!isset($extensionesPermitidas[$mime])) {
        $error = 'Formato de imagen no válido. Usa JPG, PNG, GIF, WEBP o SVG.';
        return $rutaActual ?: $rutaPorDefecto;
    }

    // Genero un nombre único con fecha y unos bytes aleatorios para no pisar fotos anteriores
    $extension = $extensionesPermitidas[$mime];
    $nombreUnico = $subcarpeta . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $rutaRelativaBD = "imagenes/{$subcarpeta}/{$nombreUnico}";
    $destinoRelativo = $prefijoRuta . $rutaRelativaBD;
    $carpetaDestino = $prefijoRuta . "imagenes/{$subcarpeta}";

    if (!is_dir($carpetaDestino)) {
        mkdir($carpetaDestino, 0775, true);
    }

    if (!move_uploaded_file($archivo['tmp_name'], $destinoRelativo)) {
        $error = 'No se pudo guardar la imagen en el servidor.';
        return $rutaActual ?: $rutaPorDefecto;
    }

    // En la base de datos guardo la ruta relativa desde la raíz (ej: imagenes/socios/archivo.jpg)
    return $rutaRelativaBD;
}

// Pinta los avisos verdes de confirmación o rojos de error arriba de cada sección
function renderAlertas(?string $exito = null, ?string $error = null): void
{
    if ($exito) {
        echo '<div class="alerta alerta-exito" role="status">' . e($exito) . '</div>';
    }
    if ($error) {
        echo '<div class="alerta alerta-error" role="alert">' . e($error) . '</div>';
    }
}

/*
 * Pinta la cabecera, el menú de navegación y abre el <main>.
 * Uso $prefijoRuta ('' desde index.php y '../' desde php/*.php) para que todas las rutas
 * de enlaces, CSS e imágenes sean relativas y funcionen desde cualquier carpeta.
 */
function renderCabecera(string $titulo, string $seccionActiva, string $prefijoRuta = ''): void
{
    iniciarSesion();
    $usuario = usuarioActual();

    if (!$usuario) {
        // Sin sesión iniciada: portada, registro en Usuarios y acceso a Login
        $enlaces = [
            'inicio'   => ['texto' => 'Inicio',   'href' => $prefijoRuta . 'index.php'],
            'usuarios' => ['texto' => 'Usuarios', 'href' => $prefijoRuta . 'php/usuarios.php'],
        ];
    } else {
        $enlaces = [
            'inicio' => ['texto' => 'Inicio', 'href' => $prefijoRuta . 'index.php'],
            'socios' => ['texto' => 'Socios', 'href' => $prefijoRuta . 'php/socios.php'],
        ];

        // El usuario normal puede entrar en todas las secciones excepto Servicios; admin y socio sí pueden
        if (puedeAccederAServicios()) {
            $enlaces['servicios'] = ['texto' => 'Servicios', 'href' => $prefijoRuta . 'php/servicios.php'];
        }

        $enlaces['testimonios'] = ['texto' => 'Testimonios', 'href' => $prefijoRuta . 'php/testimonios.php'];
        $enlaces['noticias']    = ['texto' => 'Noticias',    'href' => $prefijoRuta . 'php/noticias.php'];
        $enlaces['citas']       = ['texto' => 'Citas',       'href' => $prefijoRuta . 'php/citas.php'];
        $enlaces['usuarios']    = ['texto' => 'Usuarios',    'href' => $prefijoRuta . 'php/usuarios.php'];
    }
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> | Club Deportivo Atlántida</title>
    <link rel="stylesheet" href="<?= e($prefijoRuta . 'estilos/estilos.css') ?>">
</head>
<body>
    <header class="cabecera">
        <div class="contenedor cabecera-contenido">
            <a href="<?= e($prefijoRuta . 'index.php') ?>" class="marca">
                <img src="<?= e($prefijoRuta . 'imagenes/logo.svg') ?>" alt="Logo Club Deportivo Atlántida" class="marca-logo">
                <div>
                    <span class="marca-titulo">Club Deportivo Atlántida</span>
                    <span class="marca-subtitulo">Gestión integral de socios, servicios y citas</span>
                </div>
            </a>
            <nav class="menu-principal" aria-label="Navegación principal">
                <ul>
                    <?php foreach ($enlaces as $clave => $item): ?>
                        <li>
                            <a href="<?= e($item['href']) ?>" class="<?= $seccionActiva === $clave ? 'activo' : '' ?>">
                                <?= e($item['texto']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <?php if ($usuario): ?>
                        <li class="menu-usuario-estado">
                            <span class="badge-usuario-nav" title="Sesión activa">
                                <?= e($usuario['login']) ?> (<?= e($usuario['tipo']) ?>)
                            </span>
                            <a href="<?= e($prefijoRuta . 'php/logout.php') ?>" class="btn-nav-sesion btn-nav-salir">
                                Cerrar sesión
                            </a>
                        </li>
                    <?php else: ?>
                        <li>
                            <a href="<?= e($prefijoRuta . 'php/login.php') ?>"
                               class="btn-nav-sesion <?= $seccionActiva === 'login' ? 'activo' : '' ?>">
                                Iniciar sesión
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="contenedor contenido-principal">
    <?php
}

// Cierra el <main>, pinta el footer común de toda la web y carga el JavaScript
function renderPie(string $prefijoRuta = ''): void
{
    $usuario = usuarioActual();
    ?>
    </main>

    <footer class="pie">
        <div class="contenedor pie-contenido">
            <div class="pie-col">
                <h3>Club Deportivo Atlántida</h3>
                <p>Instalaciones deportivas, entrenamiento personalizado, pádel, natación y fisioterapia en un solo espacio.</p>
            </div>
            <div class="pie-col">
                <h4>Secciones</h4>
                <ul class="pie-enlaces">
                    <li><a href="<?= e($prefijoRuta . 'index.php') ?>">Inicio</a></li>
                    <?php if ($usuario): ?>
                        <li><a href="<?= e($prefijoRuta . 'php/socios.php') ?>">Socios</a></li>
                        <?php if (puedeAccederAServicios()): ?>
                            <li><a href="<?= e($prefijoRuta . 'php/servicios.php') ?>">Servicios</a></li>
                        <?php endif; ?>
                        <li><a href="<?= e($prefijoRuta . 'php/testimonios.php') ?>">Testimonios</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/noticias.php') ?>">Noticias</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/citas.php') ?>">Citas</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/usuarios.php') ?>">Usuarios</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/logout.php') ?>">Cerrar sesión</a></li>
                    <?php else: ?>
                        <li><a href="<?= e($prefijoRuta . 'php/usuarios.php') ?>">Usuarios (Registro)</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/login.php') ?>">Iniciar sesión</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="pie-col">
                <h4>Horario del Club</h4>
                <p>Lunes a Viernes: 07:00 - 22:30</p>
                <p>Sábados y Domingos: 08:30 - 20:30</p>
                <p class="pie-copy">&copy; <?= date('Y') ?> Club Deportivo Atlántida &middot; DAW2 DWES</p>
            </div>
        </div>
    </footer>

    <script src="<?= e($prefijoRuta . 'javascript/app.js') ?>"></script>
</body>
</html>
    <?php
}

/* ==========================================================================
   CONSULTAS A LA BASE DE DATOS (TODAS CON CONSULTAS PREPARADAS)
   ========================================================================== */

// Saca únicamente las 3 últimas noticias cuya fecha de publicación ya haya llegado (<= hoy)
function obtenerUltimasNoticiasPublicadas(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        'SELECT id, titulo, contenido, imagen, fecha_publicacion
         FROM noticia
         WHERE fecha_publicacion <= CURDATE()
         ORDER BY fecha_publicacion DESC, id DESC
         LIMIT 3'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

// Saca un testimonio al azar, pero evitando repetir el mismo ID que salió la vez anterior en sesión
function obtenerTestimonioAleatorio(PDO $pdo, ?int $ultimoId = null): ?array
{
    if ($ultimoId !== null) {
        $stmt = $pdo->prepare(
            'SELECT t.id, t.contenido, t.fecha, s.nombre AS autor_nombre, s.foto AS autor_foto
             FROM testimonio t
             INNER JOIN socio s ON t.autor = s.id
             WHERE t.id <> :ultimo_id
             ORDER BY RAND()
             LIMIT 1'
        );
        $stmt->execute([':ultimo_id' => $ultimoId]);
        $testimonio = $stmt->fetch();
        if ($testimonio) {
            return $testimonio;
        }
    }

    // Plan B por si solo hubiera un testimonio guardado en toda la tabla
    $stmt = $pdo->prepare(
        'SELECT t.id, t.contenido, t.fecha, s.nombre AS autor_nombre, s.foto AS autor_foto
         FROM testimonio t
         INNER JOIN socio s ON t.autor = s.id
         ORDER BY RAND()
         LIMIT 1'
    );
    $stmt->execute();
    $resultado = $stmt->fetch();
    return $resultado ?: null;
}

// Lista todos los socios o filtra por nombre o teléfono cuando se usa el buscador
function obtenerSocios(PDO $pdo, string $busqueda = ''): array
{
    $busqueda = trim($busqueda);
    if ($busqueda !== '') {
        $patron = '%' . $busqueda . '%';
        $stmt = $pdo->prepare(
            'SELECT id, nombre, edad, usuario, telefono, foto
             FROM socio
             WHERE nombre LIKE :patron_nombre OR telefono LIKE :patron_telefono
             ORDER BY id DESC'
        );
        $stmt->execute([
            ':patron_nombre'   => $patron,
            ':patron_telefono' => $patron,
        ]);
        return $stmt->fetchAll();
    }

    $stmt = $pdo->prepare(
        'SELECT id, nombre, edad, usuario, telefono, foto
         FROM socio
         ORDER BY id DESC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

// Busca un socio concreto por su ID (lo uso para cargar el formulario de edición o validar FK)
function obtenerSocioPorId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, nombre, edad, usuario, telefono, foto
         FROM socio
         WHERE id = :id'
    );
    $stmt->execute([':id' => $id]);
    $socio = $stmt->fetch();
    return $socio ?: null;
}

// Lista los servicios ordenados alfabéticamente; si hay búsqueda, filtra solo por descripción/nombre
function obtenerServicios(PDO $pdo, string $busqueda = ''): array
{
    $busqueda = trim($busqueda);
    if ($busqueda !== '') {
        $stmt = $pdo->prepare(
            'SELECT id, descripcion, duracion, precio
             FROM servicio
             WHERE descripcion LIKE :patron
             ORDER BY descripcion ASC'
        );
        $stmt->execute([':patron' => '%' . $busqueda . '%']);
        return $stmt->fetchAll();
    }

    $stmt = $pdo->prepare(
        'SELECT id, descripcion, duracion, precio
         FROM servicio
         ORDER BY descripcion ASC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

// Busca un servicio por ID
function obtenerServicioPorId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, descripcion, duracion, precio
         FROM servicio
         WHERE id = :id'
    );
    $stmt->execute([':id' => $id]);
    $servicio = $stmt->fetch();
    return $servicio ?: null;
}

// Saca todos los testimonios ordenados del más reciente al más antiguo
function obtenerTestimonios(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        'SELECT t.id, t.autor, t.contenido, t.fecha, s.nombre AS autor_nombre, s.foto AS autor_foto
         FROM testimonio t
         INNER JOIN socio s ON t.autor = s.id
         ORDER BY t.fecha DESC, t.id DESC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

// Cuenta cuántas noticias hay en total para saber cuántas páginas salen (de 4 en 4)
function contarNoticias(PDO $pdo): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM noticia');
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

// Devuelve un bloque de noticias para la página actual usando LIMIT y OFFSET como enteros
function obtenerNoticiasPaginadas(PDO $pdo, int $limite, int $desplazamiento): array
{
    $stmt = $pdo->prepare(
        'SELECT id, titulo, contenido, imagen, fecha_publicacion
         FROM noticia
         ORDER BY fecha_publicacion DESC, id DESC
         LIMIT :limite OFFSET :desplazamiento'
    );
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Obtiene una noticia entera por ID para la página de detalle
function obtenerNoticiaPorId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, titulo, contenido, imagen, fecha_publicacion
         FROM noticia
         WHERE id = :id'
    );
    $stmt->execute([':id' => $id]);
    $noticia = $stmt->fetch();
    return $noticia ?: null;
}

// Saca todas las citas comprendidas entre el día 1 y el último día del mes pedido
function obtenerCitasDelMes(PDO $pdo, int $anio, int $mes): array
{
    $inicioMes = sprintf('%04d-%02d-01', $anio, $mes);
    $finMes = (new DateTime($inicioMes))->format('Y-m-t');

    $stmt = $pdo->prepare(
        'SELECT c.socio, c.servicio, c.fecha, c.hora,
                s.nombre AS socio_nombre, s.telefono AS socio_telefono,
                sv.descripcion AS servicio_nombre, sv.duracion, sv.precio
         FROM citas c
         INNER JOIN socio s ON c.socio = s.id
         INNER JOIN servicio sv ON c.servicio = sv.id
         WHERE c.fecha BETWEEN :inicio AND :fin
         ORDER BY c.fecha ASC, c.hora ASC'
    );
    $stmt->execute([
        ':inicio' => $inicioMes,
        ':fin'    => $finMes,
    ]);
    return $stmt->fetchAll();
}

// Busca citas por nombre de socio, nombre de servicio o fecha exacta
function buscarCitas(PDO $pdo, string $criterio, string $valor): array
{
    $valor = trim($valor);
    if ($valor === '') {
        return [];
    }

    $sqlBase = 'SELECT c.socio, c.servicio, c.fecha, c.hora,
                       s.nombre AS socio_nombre, s.telefono AS socio_telefono,
                       sv.descripcion AS servicio_nombre, sv.duracion, sv.precio
                FROM citas c
                INNER JOIN socio s ON c.socio = s.id
                INNER JOIN servicio sv ON c.servicio = sv.id ';

    if ($criterio === 'fecha') {
        $stmt = $pdo->prepare($sqlBase . 'WHERE c.fecha = :valor ORDER BY c.hora ASC');
        $stmt->execute([':valor' => $valor]);
        return $stmt->fetchAll();
    }

    if ($criterio === 'servicio') {
        $stmt = $pdo->prepare($sqlBase . 'WHERE sv.descripcion LIKE :valor ORDER BY c.fecha DESC, c.hora ASC');
        $stmt->execute([':valor' => '%' . $valor . '%']);
        return $stmt->fetchAll();
    }

    // Por defecto busco por el nombre del socio
    $stmt = $pdo->prepare($sqlBase . 'WHERE s.nombre LIKE :valor ORDER BY c.fecha DESC, c.hora ASC');
    $stmt->execute([':valor' => '%' . $valor . '%']);
    return $stmt->fetchAll();
}

/* ==========================================================================
   CONSULTAS DE LA TABLA USUARIOS (SESIONES Y CONTROL DE ACCESO)
   ========================================================================== */

// Busca un usuario por su login (incluye el hash de password para password_verify)
function obtenerUsuarioPorLogin(PDO $pdo, string $login): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, login, nombre_completo, password, tipo
         FROM usuarios
         WHERE login = :login'
    );
    $stmt->execute([':login' => $login]);
    $usuario = $stmt->fetch();
    return $usuario ?: null;
}

// Busca un usuario por su ID (sin exponer la contraseña)
function obtenerUsuarioPorId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, login, nombre_completo, tipo
         FROM usuarios
         WHERE id = :id'
    );
    $stmt->execute([':id' => $id]);
    $usuario = $stmt->fetch();
    return $usuario ?: null;
}

// Lista todos los usuarios registrados (para la vista del administrador)
function obtenerTodosLosUsuarios(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        'SELECT id, login, nombre_completo, tipo
         FROM usuarios
         ORDER BY FIELD(tipo, "admin", "socio", "normal"), id ASC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

// Comprueba si un login ya está registrado (opcionalmente excluyendo un ID al editar)
function existeLoginUsuario(PDO $pdo, string $login, ?int $excluirId = null): bool
{
    if ($excluirId !== null) {
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE login = :login AND id <> :id');
        $stmt->execute([':login' => $login, ':id' => $excluirId]);
    } else {
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE login = :login');
        $stmt->execute([':login' => $login]);
    }
    return (bool) $stmt->fetch();
}
