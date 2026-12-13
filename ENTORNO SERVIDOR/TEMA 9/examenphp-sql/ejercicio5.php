<?php

require_once 'conexion.php';

try {

    $dni = '88888888B';
    $nombre = 'Lucía Vega';
    $edad = 22;

    $stmt = $db->prepare('INSERT INTO alumnos (dni, nombre, edad) VALUES (?, ?, ?)');
    $stmt->bind_param('ssi', $dni, $nombre, $edad);
    $stmt->execute();

    if ($stmt->affected_rows === 1) {
        echo '<p>Alumno insertado</p>';
    }

    $stmt->close();
    $db->close();

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'No se pudo completar la operación.';
}