<?php

require_once 'conexion.php';

try {

    $anio = 2026;

    $stmt = $db->prepare(
        'SELECT a.nombre AS alumnos,
                s.nombre AS asignatura,
                m.nota
            FROM matriculas m
                JOIN alumnos a ON m.dni = a.dni
                JOIN asignaturas s ON m.codigo = s.codigo
            WHERE m.anio = ?
                ORDER BY a.nombre, s.nombre'
    );
    $stmt->bind_param('i', $anio);
    $stmt->execute();

    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 0) {
        echo '<p>Sin coincidencias</p>';
    } else {
        echo '<table border = "1">
                <tr>
                    <th>Alumno</th>
                    <th>Asignatura</th>
                    <th>Nota</th>
                </tr>';

        while ($fila = $resultado->fetch_assoc()) {
            $alumno = htmlspecialchars($fila['alumno'], ENT_QUOTES, 'UTF-8');
            $asignatura = htmlspecialchars($fila['asignatura'], ENT_QUOTES, 'UTF-8');

            if ($fila['nota'] === null) {
                $nota = 'Pendiente';
            } else {
                $nota = htmlspecialchars((string) $fila['nota'], ENT_QUOTES, 'UTF-8');
            }

            echo "<tr>
                    <td>$alumno</td>
                    <td>$asignatura</td>
                    <td>$nota</td>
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
