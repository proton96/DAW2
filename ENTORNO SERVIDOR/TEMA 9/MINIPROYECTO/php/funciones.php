<?php
/*
 * Archivo central de funciones del proyecto.
 * Contiene utilidades de formato/validación, gestión de sesiones y autorización por roles
 * (anónimo, administrador id=0 y socio id>0), subida de imágenes, cabecera/pie dinámicos
 * y todas las consultas preparadas a la base de datos.
 */

// Arranca la sesión PHP solo si todavía no está activa
function iniciarSesion(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Guarda un mensaje flash en sesión para mostrarlo tras una redirección
function establecerFlash(string $tipo, string $mensaje): void
{
    iniciarSesion();
    $_SESSION['flash_' . $tipo] = $mensaje;
}

// Recupera y elimina un mensaje flash de la sesión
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

// Devuelve los datos del usuario conectado o null si es anónimo
function usuarioActual(): ?array
{
    iniciarSesion();
    if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
        return null;
    }
    return $_SESSION['usuario'];
}

function estaAutenticado(): bool
{
    return usuarioActual() !== null;
}

// El administrador tiene exactamente id = 0 y rol = 'admin'
function esAdmin(): bool
{
    $usuario = usuarioActual();
    return $usuario !== null && (int) ($usuario['id'] ?? -1) === 0 && ($usuario['rol'] ?? '') === 'admin';
}

// Un socio/cliente tiene id > 0 y rol = 'socio'
function esSocio(): bool
{
    $usuario = usuarioActual();
    return $usuario !== null && (int) ($usuario['id'] ?? 0) > 0 && ($usuario['rol'] ?? '') === 'socio';
}

// Exige estar autenticado (admin o socio); si es anónimo redirige a Acceder
function requerirAutenticacion(string $prefijoRuta = '../'): void
{
    iniciarSesion();
    if (!estaAutenticado()) {
        establecerFlash('error', 'Debes iniciar sesión para acceder a esa sección.');
        header('Location: ' . $prefijoRuta . 'php/acceder.php');
        exit;
    }
}

// Exige ser Administrador; bloquea a anónimos y socios
function requerirAdmin(string $prefijoRuta = '../'): void
{
    requerirAutenticacion($prefijoRuta);
    if (!esAdmin()) {
        establecerFlash('error', 'Acceso restringido: esta sección es exclusiva para el Administrador.');
        header('Location: ' . $prefijoRuta . 'index.php');
        exit;
    }
}

// Exige ser Socio/Cliente; bloquea a anónimos y al Administrador
function requerirSocio(string $prefijoRuta = '../'): void
{
    requerirAutenticacion($prefijoRuta);
    if (!esSocio()) {
        establecerFlash('error', 'El Administrador no puede consultar ni modificar su información de usuario.');
        header('Location: ' . $prefijoRuta . 'index.php');
        exit;
    }
}

// Limpia cualquier dato antes de pintarlo en HTML para evitar XSS
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Valida estrictamente una fecha AAAA-MM-DD (evita fechas imposibles como 2026-02-31)
function esFechaValida(string $fecha): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $fecha);
    return $dt !== false && $dt->format('Y-m-d') === $fecha;
}

// Valida estrictamente una hora HH:MM o HH:MM:SS
function esHoraValida(string $hora): bool
{
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $hora) === 1;
}

// Recorta el texto de las noticias en portada y en el listado
function resumirTexto(string $texto, int $limite = 140): string
{
    $textoLimpio = trim($texto);
    if (mb_strlen($textoLimpio, 'UTF-8') <= $limite) {
        return $textoLimpio;
    }

    $recorte = mb_substr($textoLimpio, 0, $limite, 'UTF-8');
    $ultimoEspacio = mb_strrpos($recorte, ' ', 0, 'UTF-8');
    if ($ultimoEspacio !== false && $ultimoEspacio > (int) ($limite * 0.6)) {
        $recorte = mb_substr($recorte, 0, $ultimoEspacio, 'UTF-8');
    }

    return $recorte . '...';
}

// Pasa las fechas de MySQL (AAAA-MM-DD) al formato español (DD/MM/AAAA)
function formatearFecha(string $fecha): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $fecha);
    return $dt ? $dt->format('d/m/Y') : $fecha;
}

// Quita los segundos de la hora (HH:MM:SS -> HH:MM)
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
 * Gestiona la subida de fotos de socios, noticias y productos usando rutas relativas.
 */
function procesarSubidaImagen(
    array $archivo,
    string $subcarpeta,
    string $prefijoRuta,
    ?string $rutaActual = null,
    ?string &$error = null
): string {
    $rutaPorDefecto = "imagenes/{$subcarpeta}/default.svg";

    if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return $rutaActual ?: $rutaPorDefecto;
    }

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        $error = 'Error al subir la imagen seleccionada.';
        return $rutaActual ?: $rutaPorDefecto;
    }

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

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $archivo['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!isset($extensionesPermitidas[$mime])) {
        $error = 'Formato de imagen no válido. Usa JPG, PNG, GIF, WEBP o SVG.';
        return $rutaActual ?: $rutaPorDefecto;
    }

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

    return $rutaRelativaBD;
}

// Pinta los avisos de confirmación o error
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
 * Pinta la cabecera y el menú dinámico adaptado al rol conectado:
 * - Anónimo: Inicio, Servicios, Testimonios y botón Acceder.
 * - Administrador: Inicio, Socios, Servicios, Testimonios, Noticias, Citas, Productos y "Cerrar sesión de Administrador".
 * - Socio/Cliente: Inicio, Servicios, Testimonios, Noticias, Productos, Mis citas, Mis datos personales y "Cerrar sesión de XXX".
 */
function renderCabecera(string $titulo, string $seccionActiva, string $prefijoRuta = ''): void
{
    iniciarSesion();
    $usuario = usuarioActual();

    if (!$usuario) {
        $enlaces = [
            'inicio'      => ['texto' => 'Inicio',      'href' => $prefijoRuta . 'index.php'],
            'servicios'   => ['texto' => 'Servicios',   'href' => $prefijoRuta . 'php/servicios.php'],
            'testimonios' => ['texto' => 'Testimonios', 'href' => $prefijoRuta . 'php/testimonios.php'],
        ];
    } elseif (esAdmin()) {
        $enlaces = [
            'inicio'      => ['texto' => 'Inicio',      'href' => $prefijoRuta . 'index.php'],
            'socios'      => ['texto' => 'Socios',      'href' => $prefijoRuta . 'php/socios.php'],
            'servicios'   => ['texto' => 'Servicios',   'href' => $prefijoRuta . 'php/servicios.php'],
            'testimonios' => ['texto' => 'Testimonios', 'href' => $prefijoRuta . 'php/testimonios.php'],
            'noticias'    => ['texto' => 'Noticias',    'href' => $prefijoRuta . 'php/noticias.php'],
            'citas'       => ['texto' => 'Citas',       'href' => $prefijoRuta . 'php/citas.php'],
            'productos'   => ['texto' => 'Productos',   'href' => $prefijoRuta . 'php/productos.php'],
        ];
    } else {
        $enlaces = [
            'inicio'      => ['texto' => 'Inicio',               'href' => $prefijoRuta . 'index.php'],
            'servicios'   => ['texto' => 'Servicios',            'href' => $prefijoRuta . 'php/servicios.php'],
            'testimonios' => ['texto' => 'Testimonios',          'href' => $prefijoRuta . 'php/testimonios.php'],
            'noticias'    => ['texto' => 'Noticias',             'href' => $prefijoRuta . 'php/noticias.php'],
            'productos'   => ['texto' => 'Productos',            'href' => $prefijoRuta . 'php/productos.php'],
            'citas'       => ['texto' => 'Mis citas',            'href' => $prefijoRuta . 'php/citas.php'],
            'mis_datos'   => ['texto' => 'Mis datos personales', 'href' => $prefijoRuta . 'php/mis_datos.php'],
        ];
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
                    <?php if (!$usuario): ?>
                        <li>
                            <a href="<?= e($prefijoRuta . 'php/acceder.php') ?>"
                               class="btn-nav-sesion <?= $seccionActiva === 'acceder' ? 'activo' : '' ?>">
                                Acceder
                            </a>
                        </li>
                    <?php elseif (esAdmin()): ?>
                        <li class="menu-usuario-estado">
                            <a href="<?= e($prefijoRuta . 'php/logout.php') ?>" class="btn-nav-sesion btn-nav-salir">
                                Cerrar sesión de Administrador
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="menu-usuario-estado">
                            <a href="<?= e($prefijoRuta . 'php/logout.php') ?>" class="btn-nav-sesion btn-nav-salir">
                                Cerrar sesión de <?= e($usuario['nombre']) ?>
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

// Cierra el <main>, pinta el footer común adaptado al rol y carga el JavaScript
function renderPie(string $prefijoRuta = ''): void
{
    $usuario = usuarioActual();
    ?>
    </main>

    <footer class="pie">
        <div class="contenedor pie-contenido">
            <div class="pie-col">
                <h3>Club Deportivo Atlántida</h3>
                <p>Instalaciones deportivas, entrenamiento personalizado, pádel, natación, fisioterapia y tienda deportiva.</p>
            </div>
            <div class="pie-col">
                <h4>Secciones</h4>
                <ul class="pie-enlaces">
                    <li><a href="<?= e($prefijoRuta . 'index.php') ?>">Inicio</a></li>
                    <li><a href="<?= e($prefijoRuta . 'php/servicios.php') ?>">Servicios</a></li>
                    <li><a href="<?= e($prefijoRuta . 'php/testimonios.php') ?>">Testimonios</a></li>
                    <?php if (!$usuario): ?>
                        <li><a href="<?= e($prefijoRuta . 'php/acceder.php') ?>">Acceder</a></li>
                    <?php elseif (esAdmin()): ?>
                        <li><a href="<?= e($prefijoRuta . 'php/socios.php') ?>">Socios</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/noticias.php') ?>">Noticias</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/citas.php') ?>">Citas</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/productos.php') ?>">Productos</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/logout.php') ?>">Cerrar sesión</a></li>
                    <?php else: ?>
                        <li><a href="<?= e($prefijoRuta . 'php/noticias.php') ?>">Noticias</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/productos.php') ?>">Productos</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/citas.php') ?>">Mis citas</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/mis_datos.php') ?>">Mis datos personales</a></li>
                        <li><a href="<?= e($prefijoRuta . 'php/logout.php') ?>">Cerrar sesión</a></li>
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

// Busca cualquier cuenta por nombre de usuario (incluye al Administrador id=0 para login)
function obtenerCuentaPorUsuario(PDO $pdo, string $usuario): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, dni, nombre, edad, usuario, password, telefono, email, direccion, foto
         FROM socio
         WHERE usuario = :usuario'
    );
    $stmt->execute([':usuario' => $usuario]);
    $cuenta = $stmt->fetch();
    return $cuenta ?: null;
}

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

// Saca un testimonio al azar evitando repetir el último ID mostrado en sesión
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

// Lista socios reales (siempre excluye al Administrador id = 0) y filtra por nombre, teléfono o DNI
function obtenerSocios(PDO $pdo, string $busqueda = ''): array
{
    $busqueda = trim($busqueda);
    if ($busqueda !== '') {
        $patron = '%' . $busqueda . '%';
        $stmt = $pdo->prepare(
            'SELECT id, dni, nombre, edad, usuario, telefono, email, direccion, foto
             FROM socio
             WHERE id <> 0
               AND (nombre LIKE :patron_nombre OR telefono LIKE :patron_telefono OR dni LIKE :patron_dni)
             ORDER BY id DESC'
        );
        $stmt->execute([
            ':patron_nombre'   => $patron,
            ':patron_telefono' => $patron,
            ':patron_dni'      => $patron,
        ]);
        return $stmt->fetchAll();
    }

    $stmt = $pdo->prepare(
        'SELECT id, dni, nombre, edad, usuario, telefono, email, direccion, foto
         FROM socio
         WHERE id <> 0
         ORDER BY id DESC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

// Busca un socio concreto por ID (excluye siempre id = 0 para que el admin no pueda verse ni editarse)
function obtenerSocioPorId(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, dni, nombre, edad, usuario, telefono, email, direccion, foto
         FROM socio
         WHERE id = :id AND id <> 0'
    );
    $stmt->execute([':id' => $id]);
    $socio = $stmt->fetch();
    return $socio ?: null;
}

// Lista los servicios ordenados alfabéticamente; si hay búsqueda, filtra solo por descripción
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

// Cuenta cuántas noticias hay en total
function contarNoticias(PDO $pdo): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM noticia');
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

// Devuelve un bloque de noticias paginadas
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

// Obtiene una noticia entera por ID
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

// Saca las citas de un mes (todas para el admin, o filtradas a un socio concreto en "Mis citas")
function obtenerCitasDelMes(PDO $pdo, int $anio, int $mes, ?int $soloSocioId = null): array
{
    $inicioMes = sprintf('%04d-%02d-01', $anio, $mes);
    $finMes = (new DateTime($inicioMes))->format('Y-m-t');

    $sql = 'SELECT c.socio, c.servicio, c.fecha, c.hora,
                   s.nombre AS socio_nombre, s.telefono AS socio_telefono,
                   sv.descripcion AS servicio_nombre, sv.duracion, sv.precio
            FROM citas c
            INNER JOIN socio s ON c.socio = s.id
            INNER JOIN servicio sv ON c.servicio = sv.id
            WHERE c.fecha BETWEEN :inicio AND :fin';
    $params = [
        ':inicio' => $inicioMes,
        ':fin'    => $finMes,
    ];

    if ($soloSocioId !== null) {
        $sql .= ' AND c.socio = :socio_id';
        $params[':socio_id'] = $soloSocioId;
    }

    $sql .= ' ORDER BY c.fecha ASC, c.hora ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Busca citas por socio, servicio o fecha (opcionalmente acotadas a un socio concreto)
function buscarCitas(PDO $pdo, string $criterio, string $valor, ?int $soloSocioId = null): array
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

    $filtroSocio = $soloSocioId !== null ? ' AND c.socio = :socio_id' : '';
    $params = [];
    if ($soloSocioId !== null) {
        $params[':socio_id'] = $soloSocioId;
    }

    if ($criterio === 'fecha') {
        $stmt = $pdo->prepare($sqlBase . 'WHERE c.fecha = :valor' . $filtroSocio . ' ORDER BY c.hora ASC');
        $params[':valor'] = $valor;
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    if ($criterio === 'servicio') {
        $stmt = $pdo->prepare($sqlBase . 'WHERE sv.descripcion LIKE :valor' . $filtroSocio . ' ORDER BY c.fecha DESC, c.hora ASC');
        $params[':valor'] = '%' . $valor . '%';
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    $stmt = $pdo->prepare($sqlBase . 'WHERE s.nombre LIKE :valor' . $filtroSocio . ' ORDER BY c.fecha DESC, c.hora ASC');
    $params[':valor'] = '%' . $valor . '%';
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/* ==========================================================================
   CONSULTAS DE PRODUCTOS (API REST Y CATÁLOGO)
   ========================================================================== */

// Lista productos con filtros opcionales de texto, categoría y ordenación
function obtenerProductos(
    PDO $pdo,
    string $busqueda = '',
    string $categoria = '',
    string $orden = 'nombre_asc'
): array {
    $condiciones = [];
    $params = [];

    $busqueda = trim($busqueda);
    if ($busqueda !== '') {
        $condiciones[] = '(nombre LIKE :q_nombre OR descripcion LIKE :q_desc OR categoria LIKE :q_cat)';
        $patron = '%' . $busqueda . '%';
        $params[':q_nombre'] = $patron;
        $params[':q_desc']   = $patron;
        $params[':q_cat']    = $patron;
    }

    $categoria = trim($categoria);
    if ($categoria !== '') {
        $condiciones[] = 'categoria = :categoria';
        $params[':categoria'] = $categoria;
    }

    $ordenMapa = [
        'nombre_asc'  => 'nombre ASC',
        'nombre_desc' => 'nombre DESC',
        'precio_asc'  => 'precio ASC, nombre ASC',
        'precio_desc' => 'precio DESC, nombre ASC',
        'recientes'   => 'id DESC',
    ];
    $orderBy = $ordenMapa[$orden] ?? 'nombre ASC';

    $sql = 'SELECT id, nombre, descripcion, categoria, precio, stock, imagen FROM producto';
    if (!empty($condiciones)) {
        $sql .= ' WHERE ' . implode(' AND ', $condiciones);
    }
    $sql .= ' ORDER BY ' . $orderBy;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Busca un producto concreto por ID
function obtenerProductoPorId(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT id, nombre, descripcion, categoria, precio, stock, imagen
         FROM producto
         WHERE id = :id'
    );
    $stmt->execute([':id' => $id]);
    $producto = $stmt->fetch();
    return $producto ?: null;
}

// Devuelve la lista única de categorías existentes para el filtro de productos
function obtenerCategoriasProductos(PDO $pdo): array
{
    $stmt = $pdo->prepare('SELECT DISTINCT categoria FROM producto ORDER BY categoria ASC');
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
