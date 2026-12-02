<?php 
$hayError = $_GET['error'] ?? '';

?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
</head>
<body>
    <?php if ($hayError):?>
        <p>Error login</p>
    <?php endif; ?>
    <form action="procesar_login.php" method="POST">
        <label for="usuario"></label>
        <input type="text" name="nombre" required>
        <label for="clave"></label>
        <input type="password" name="clave" required>
        <button type="submit">Enviar</button>
    </form>
    
</body>
</html>