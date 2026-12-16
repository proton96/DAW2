<?php
declare(strict_types=1);

/*
 * API REST de consulta de muebles (Práctica 03 - DWES).
 * - Solo admite peticiones GET y responde siempre en formato JSON.
 * - Permite filtrar opcionalmente por title, company y price (precio máximo).
 * - Controla la paginación mediante page y limit.
 * - Construye únicamente las condiciones SQL necesarias con sentencias preparadas.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/conexion.php';

function responderJson(int $codigoHttp, array $datos): never
{
    http_response_code($codigoHttp);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

set_exception_handler(static function (Throwable $e): void {
    responderJson(500, [
        'error'   => 'Error interno del servidor',
        'message' => 'Ha ocurrido un error inesperado al procesar la petición.',
    ]);
});

function longitudTexto(string $texto): int
{
    return function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
}

function leerParametroTexto(string $nombre, array &$errores): ?string
{
    if (!array_key_exists($nombre, $_GET)) {
        return null;
    }

    if (is_array($_GET[$nombre])) {
        $errores[] = [
            'param'  => $nombre,
            'reason' => "El parámetro '{$nombre}' debe ser un único valor.",
        ];
        return null;
    }

    $valor = trim((string) $_GET[$nombre]);
    return $valor === '' ? null : $valor;
}

// 1. Control del método HTTP: solo se permite GET
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($metodo !== 'GET') {
    header('Allow: GET');
    responderJson(405, [
        'error'   => 'Método no permitido',
        'message' => 'Este endpoint solo admite peticiones GET.',
    ]);
}

// 2. Lectura y validación de parámetros de consulta
$errores = [];

$title   = leerParametroTexto('title', $errores);
$company = leerParametroTexto('company', $errores);
$priceRaw = leerParametroTexto('price', $errores);
$pageRaw  = leerParametroTexto('page', $errores);
$limitRaw = leerParametroTexto('limit', $errores);

if ($title !== null && longitudTexto($title) > 100) {
    $errores[] = [
        'param'  => 'title',
        'reason' => 'El título no puede superar los 100 caracteres.',
    ];
}

if ($company !== null) {
    $companyNormalizada = strtolower($company);
    if ($companyNormalizada === 'all' || $companyNormalizada === 'todas') {
        $company = null;
    } elseif (longitudTexto($company) > 60) {
        $errores[] = [
            'param'  => 'company',
            'reason' => 'La marca no puede superar los 60 caracteres.',
        ];
    }
}

$price = null;
if ($priceRaw !== null) {
    if (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
        $errores[] = [
            'param'  => 'price',
            'reason' => 'El precio debe ser un número mayor o igual que 0.',
        ];
    } else {
        $price = (float) $priceRaw;
    }
}

$page = 1;
if ($pageRaw !== null) {
    $pageVal = filter_var($pageRaw, FILTER_VALIDATE_INT);
    if ($pageVal === false || $pageVal < 1) {
        $errores[] = [
            'param'  => 'page',
            'reason' => 'La página debe ser un número entero mayor o igual que 1.',
        ];
    } else {
        $page = $pageVal;
    }
}

$limit = 6;
if ($limitRaw !== null) {
    $limitVal = filter_var($limitRaw, FILTER_VALIDATE_INT);
    if ($limitVal === false || $limitVal < 1 || $limitVal > 50) {
        $errores[] = [
            'param'  => 'limit',
            'reason' => 'El límite debe ser un número entero entre 1 y 50.',
        ];
    } else {
        $limit = $limitVal;
    }
}

if ($errores !== []) {
    responderJson(400, [
        'error'   => 'Parámetros incorrectos',
        'message' => 'Uno o más parámetros de la consulta no son válidos.',
        'details' => $errores,
    ]);
}

// 3. Construcción dinámica del WHERE (solo las condiciones necesarias)
$condiciones = [];
$parametros  = [];

if ($title !== null) {
    $condiciones[]        = 'title LIKE :title';
    $parametros[':title'] = '%' . $title . '%';
}

if ($company !== null) {
    $condiciones[]          = 'LOWER(company) = LOWER(:company)';
    $parametros[':company'] = $company;
}

if ($price !== null) {
    $condiciones[]        = 'price <= :price';
    $parametros[':price'] = $price;
}

$whereSql = $condiciones !== [] ? ' WHERE ' . implode(' AND ', $condiciones) : '';
$offset   = ($page - 1) * $limit;

// 4. Consulta segura a MySQL con sentencias preparadas
try {
    $pdo = obtenerConexion();

    // Total de resultados para calcular la paginación
    $sqlTotal = 'SELECT COUNT(*) AS total FROM muebles' . $whereSql;
    $stmtTotal = $pdo->prepare($sqlTotal);
    foreach ($parametros as $clave => $valor) {
        $stmtTotal->bindValue($clave, $valor);
    }
    $stmtTotal->execute();
    $total = (int) $stmtTotal->fetchColumn();

    $totalPages = $total > 0 ? (int) ceil($total / $limit) : 0;

    // Consulta de la página solicitada
    $sqlDatos = 'SELECT id, title, company, image, price FROM muebles'
        . $whereSql
        . ' ORDER BY id ASC LIMIT :limit OFFSET :offset';

    $stmtDatos = $pdo->prepare($sqlDatos);
    foreach ($parametros as $clave => $valor) {
        $stmtDatos->bindValue($clave, $valor);
    }
    $stmtDatos->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmtDatos->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmtDatos->execute();

    $filas = $stmtDatos->fetchAll();

    // Formateo explícito de tipos numéricos para una respuesta JSON limpia
    $productos = array_map(static function (array $fila): array {
        return [
            'id'      => (int) $fila['id'],
            'title'   => (string) $fila['title'],
            'company' => (string) $fila['company'],
            'image'   => (string) $fila['image'],
            'price'   => (float) $fila['price'],
        ];
    }, $filas);

    responderJson(200, [
        'data' => $productos,
        'pagination' => [
            'page'        => $page,
            'limit'       => $limit,
            'total'       => $total,
            'total_pages' => $totalPages,
            'has_prev'    => $page > 1 && $total > 0,
            'has_next'    => $page < $totalPages,
        ],
    ]);
} catch (PDOException $e) {
    responderJson(500, [
        'error'   => 'Error de base de datos',
        'message' => 'No se ha podido consultar el catálogo de muebles. Revisa la conexión con MySQL.',
    ]);
} catch (Throwable $e) {
    responderJson(500, [
        'error'   => 'Error interno del servidor',
        'message' => 'Ha ocurrido un error inesperado al procesar la petición.',
    ]);
}
