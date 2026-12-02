<?php 
session_start();

$nombre = $_SESSION['usuario'] ?? 'invitado';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EJ 2 -Perfil</title>
</head>
<body>
    <p>Usuario: <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></p>
</body>
</html>