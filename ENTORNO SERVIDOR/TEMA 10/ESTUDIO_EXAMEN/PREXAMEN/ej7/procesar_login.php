<?php 
session_start();

$usuario = $_POST['usuario'] ?? '';
$clave = $_POST['clave'] ?? '';

if ($usuario === 'ana' && $clave == '1234'){
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = 1;
    $_SESSION['nombre'] = 'ana';
    $_SESSION['ultimo_acceso'] = time();

    header('Location: panel.php');
    exit;
} else 

header('Location: login.php?error=1');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    
</body>
</html>