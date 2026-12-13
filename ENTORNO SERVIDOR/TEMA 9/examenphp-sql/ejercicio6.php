<?php

require_once 'conexion.php';

try {

    $nuevaNota = 7.75;
    $dni = '55555555Z';
    $codigo = 2;
    $anio = 2026;

    $stmt = $db->prepare('UPDATE matriculas SET nota = ? WHERE dni = ? AND codigo = ? AND anio = ?');
    $stmt->bind_param('dsii', $nuevaNota, $dni, $codigo, $codigo);
    $stmt->execute();

    if($stmt->affected_rows === 1) {
        echo '<p>Nota actualizada</p>';
    } elseif ($stmt->affected_rows === 0) {
        echo '<p>Sin cambios</p>';
    }

    $stmt->close();
    $db->close();

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'No se pudo completar la operación.';
}