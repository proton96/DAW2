<?php 
session_start();
$temasPermitidos = ['claro','oscuro'];
$temaRecibido = $_GET['tema'] ?? null;

if (in_array($temaRecibido, $temasPermitidos, true)){
    $_SESSION['tema'] =  $temaRecibido;
}

$temaActual = $_SESSION['tema'] ?? 'claro';

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tema</title>
</head>
<body>
    <p>Tema actual: <?= htmlspecialchars($temaActual, ENT_QUOTES, 'UTF-8') ?></p>
    <a href="?tema=claro">Tema claro</a>
    <a href="?tema=oscuro">Tema oscuro</a>

</body>
</html>