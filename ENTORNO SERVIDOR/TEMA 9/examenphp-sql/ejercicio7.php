<?php

require_once 'conexion.php';

try {
    
    $dni = '22222222B';
    $codigo = 1;
    $anio = 2025;

    $stmt = $db->prepare('DELETE FROM matriculas WHERE dni = ? AND codigo = ? AND anio = ?');
    $stmt->bind_param('sii', $dni, $codigo, $anio);
    $stmt->execute();

    if ($stmt->affected_rows === 1) {
        echo '<p>Matrícula eliminada</p>';
    } else {
        echo '<p>No encontrada</p>';
    }

    $stmt->close();
    $db->close();

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'No se pudo completar la operación.';
}
