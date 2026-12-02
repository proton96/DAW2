<?php 
session_start();

$_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) +1;

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contador</title>
</head>
<body>
    <p>Has visitado esta página <?= $_SESSION['visitas']?> veces.</p>
</body>
</html>