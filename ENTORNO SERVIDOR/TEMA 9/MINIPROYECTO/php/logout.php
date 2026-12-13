<?php
/*
 * Cierre de sesión para Administrador y Socio/Cliente.
 * Limpia los datos de sesión, elimina la cookie y redirige a la portada.
 */

require_once 'funciones.php';

iniciarSesion();

$nombreAnterior = $_SESSION['usuario']['nombre'] ?? null;
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

session_start();
$mensaje = $nombreAnterior
    ? 'Has cerrado la sesión de ' . $nombreAnterior . ' correctamente.'
    : 'Has cerrado sesión correctamente.';
establecerFlash('exito', $mensaje);
header('Location: ../index.php');
exit;
