<?php
/*
 * API REST JSON para la sección PRODUCTOS.
 * - Acceso restringido a usuarios autenticados (401 si es anónimo).
 * - GET: disponible para Administrador y Socio/Cliente (listado filtrado o detalle por id).
 * - POST / PUT / DELETE: exclusivos del Administrador (403 Forbidden si es Socio/Cliente).
 */

require_once 'conexion.php';
require_once 'funciones.php';

header('Content-Type: application/json; charset=utf-8');
iniciarSesion();

function responderJson(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!estaAutenticado()) {
    responderJson(401, ['ok' => false, 'error' => 'Debes iniciar sesión para consultar los productos.']);
}

$pdo = obtenerConexion();
$prefijoRuta = '../';

// Soporte para sobrescritura de método HTTP (POST + _method=PUT/DELETE) útil con FormData e imágenes
$metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($metodo === 'POST' && isset($_POST['_method'])) {
    $metodoOverride = strtoupper(trim((string) $_POST['_method']));
    if (in_array($metodoOverride, ['PUT', 'DELETE'], true)) {
        $metodo = $metodoOverride;
    }
}

// =========================================================================
// GET: Consulta de listado (con filtros) o de un producto por ID
// =========================================================================
if ($metodo === 'GET') {
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $producto = obtenerProductoPorId($pdo, $id);
        if (!$producto) {
            responderJson(404, ['ok' => false, 'error' => 'Producto no encontrado.']);
        }
        responderJson(200, ['ok' => true, 'producto' => $producto]);
    }

    $busqueda = trim((string) ($_GET['q'] ?? ''));
    $categoria = trim((string) ($_GET['categoria'] ?? ''));
    $orden = trim((string) ($_GET['orden'] ?? 'nombre_asc'));

    $productos = obtenerProductos($pdo, $busqueda, $categoria, $orden);
    $categorias = obtenerCategoriasProductos($pdo);

    responderJson(200, [
        'ok'         => true,
        'total'      => count($productos),
        'categorias' => $categorias,
        'productos'  => $productos,
    ]);
}

// A partir de aquí solo el Administrador puede crear, modificar o eliminar
if (!esAdmin()) {
    responderJson(403, ['ok' => false, 'error' => 'Acceso denegado: solo el Administrador puede gestionar productos.']);
}

// Leo entrada JSON cuando no llega como multipart/form-data
$entrada = $_POST;
if (empty($entrada)) {
    $raw = file_get_contents('php://input');
    $json = $raw ? json_decode($raw, true) : null;
    if (is_array($json)) {
        $entrada = $json;
    }
}

// =========================================================================
// POST: Crear nuevo producto
// =========================================================================
if ($metodo === 'POST') {
    $nombre = trim((string) ($entrada['nombre'] ?? ''));
    $descripcion = trim((string) ($entrada['descripcion'] ?? ''));
    $categoria = trim((string) ($entrada['categoria'] ?? ''));
    $precio = (float) str_replace(',', '.', (string) ($entrada['precio'] ?? '-1'));
    $stock = (int) ($entrada['stock'] ?? 0);

    if ($nombre === '' || $descripcion === '' || $categoria === '' || $precio < 0 || $stock < 0) {
        responderJson(400, ['ok' => false, 'error' => 'Completa nombre, descripción, categoría, precio (>= 0) y stock (>= 0).']);
    }

    $errorImg = null;
    $rutaImagen = procesarSubidaImagen($_FILES['imagen'] ?? [], 'productos', $prefijoRuta, null, $errorImg);
    if ($errorImg !== null) {
        responderJson(400, ['ok' => false, 'error' => $errorImg]);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO producto (nombre, descripcion, categoria, precio, stock, imagen)
         VALUES (:nombre, :descripcion, :categoria, :precio, :stock, :imagen)'
    );
    $stmt->execute([
        ':nombre'      => $nombre,
        ':descripcion' => $descripcion,
        ':categoria'   => $categoria,
        ':precio'      => $precio,
        ':stock'       => $stock,
        ':imagen'      => $rutaImagen,
    ]);

    $nuevoId = (int) $pdo->lastInsertId();
    $productoCreado = obtenerProductoPorId($pdo, $nuevoId);

    responderJson(201, [
        'ok'       => true,
        'mensaje'  => 'Producto creado correctamente.',
        'producto' => $productoCreado,
    ]);
}

// =========================================================================
// PUT: Modificar producto existente
// =========================================================================
if ($metodo === 'PUT') {
    $id = (int) ($entrada['id'] ?? ($_GET['id'] ?? 0));
    $actual = obtenerProductoPorId($pdo, $id);
    if (!$actual) {
        responderJson(404, ['ok' => false, 'error' => 'El producto seleccionado no existe.']);
    }

    $nombre = trim((string) ($entrada['nombre'] ?? ''));
    $descripcion = trim((string) ($entrada['descripcion'] ?? ''));
    $categoria = trim((string) ($entrada['categoria'] ?? ''));
    $precio = (float) str_replace(',', '.', (string) ($entrada['precio'] ?? '-1'));
    $stock = (int) ($entrada['stock'] ?? 0);

    if ($nombre === '' || $descripcion === '' || $categoria === '' || $precio < 0 || $stock < 0) {
        responderJson(400, ['ok' => false, 'error' => 'Todos los campos del producto deben ser válidos.']);
    }

    $errorImg = null;
    $rutaImagen = procesarSubidaImagen(
        $_FILES['imagen'] ?? [],
        'productos',
        $prefijoRuta,
        $actual['imagen'],
        $errorImg
    );
    if ($errorImg !== null) {
        responderJson(400, ['ok' => false, 'error' => $errorImg]);
    }

    $stmt = $pdo->prepare(
        'UPDATE producto
         SET nombre = :nombre, descripcion = :descripcion, categoria = :categoria,
             precio = :precio, stock = :stock, imagen = :imagen
         WHERE id = :id'
    );
    $stmt->execute([
        ':nombre'      => $nombre,
        ':descripcion' => $descripcion,
        ':categoria'   => $categoria,
        ':precio'      => $precio,
        ':stock'       => $stock,
        ':imagen'      => $rutaImagen,
        ':id'          => $id,
    ]);

    responderJson(200, [
        'ok'       => true,
        'mensaje'  => 'Producto actualizado correctamente.',
        'producto' => obtenerProductoPorId($pdo, $id),
    ]);
}

// =========================================================================
// DELETE: Eliminar producto
// =========================================================================
if ($metodo === 'DELETE') {
    $id = (int) ($_GET['id'] ?? ($entrada['id'] ?? 0));
    if ($id <= 0) {
        responderJson(400, ['ok' => false, 'error' => 'ID de producto no válido.']);
    }

    $stmt = $pdo->prepare('DELETE FROM producto WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        responderJson(404, ['ok' => false, 'error' => 'No se encontró el producto a eliminar.']);
    }

    responderJson(200, [
        'ok'      => true,
        'mensaje' => 'Producto eliminado correctamente.',
    ]);
}

responderJson(405, ['ok' => false, 'error' => 'Método HTTP no permitido.']);
