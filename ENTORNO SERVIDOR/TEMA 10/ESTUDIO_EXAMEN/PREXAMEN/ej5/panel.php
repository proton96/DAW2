<?php 
session_start();

$nombre = $_SESSION['nombre'] ?? 'Desconocido';
$rol = $_SESSION['rol'] ?? 'Sin rol';

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel</title>
</head>
<body>
    <p>Nombre: <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></p>
    <p>Rol: <?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?></p>
</body>
</html>