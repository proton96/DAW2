<?php

require_once 'conexion.php';

try {

    $texto = 'a';
    $patron = '%' . $texto . '%';

    $stmt = $db->prepare('SELECT dni, nombre FROM alumnos WHERE nombre LIKE ?');

    $stmt->bind_param('s', $patron);
    $stmt->execute();

    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 0) {
        echo '<p>Sin coincidencias</p>';
    } else {
        echo '<table border = "1">
                <tr>
                    <th>DNI</th>
                    <th>Nombre</th>
                </tr>';

        while ($fila = $resultado->fetch_assoc()) {
            $d = htmlspecialchars($fila['dni'], ENT_QUOTES, 'UTF-8');
            $n = htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8');

            echo "<tr>
                    <td>$d</td>
                    <td>$n</td>
                  </tr>";
        }

        echo '</table>';
    }

    $resultado->free();
    $stmt->close();
    $db->close();

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'No se pudo completar la operación.';
}