<?php

require_once 'conexion.php';

try {

    $resultado = $db->query('SELECT nombre, edad FROM alumnos ORDER BY edad DESC, nombre');

    echo '<table border = "1">
            <tr>
                <th>Nombre</th>
                <th>Edad</th>
            </tr>';

    while ($fila = $resultado->fetch_assoc()) {
        $n = htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8');
        $e = (int) $fila['edad'];

        echo "<tr>
                <td>$n</td>
                <td>$e</td>
              </tr>";
    }

    echo '</table>';

    echo '<p>Total de alumnos: ' . $resultado->num_rows . '</p>';

    $resultado->free();
    $db->close();

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'No se pudo completar la operación.';
}