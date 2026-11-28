<?php
/*
 * Conexión a la base de datos con PDO.
 * La idea es usar una única función para no andar abriendo conexiones nuevas
 * en cada archivo, y que funcione tanto en Docker como en local.
 */

function obtenerConexion(): PDO
{
    // Guardo la conexión en static para reutilizarla si se llama varias veces en la misma petición
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Cojo los datos de las variables de entorno de Docker y, si no existen, tiro de los valores locales
    $host = getenv('DB_HOST') ?: 'localhost';
    $port = getenv('DB_PORT') ?: '3306';
    $db   = getenv('DB_NAME') ?: 'club_deportivo';
    $user = getenv('DB_USER') ?: 'club_user';
    $pass = getenv('DB_PASS') ?: 'club_pass';

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

    // Activo las excepciones para cazar fallos rápido y desactivo emulación para usar consultas preparadas reales
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $opciones);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('No se ha podido conectar con la base de datos. Revisa que el contenedor de MariaDB esté levantado.');
    }

    return $pdo;
}
