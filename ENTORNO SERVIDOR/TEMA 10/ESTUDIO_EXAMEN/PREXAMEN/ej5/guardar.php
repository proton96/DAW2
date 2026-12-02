<?php 
session_start();

$_SESSION['nombre'] = "Mario";
$_SESSION['rol'] = 'alumno';

header('Location: panel.php');
exit;

?>