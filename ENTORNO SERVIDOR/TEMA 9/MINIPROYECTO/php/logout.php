<?php
/*
 * Cierre de sesión.
 * Limpia las variables de sesión, invalida la cookie de sesión y destruye la sesión actual.
 */

require_once 'funciones.php';

iniciarSesion();

// Vacío los datos de sesión
$_SESSION = [];

// Borro la cookie de sesión en el navegador si se usan cookies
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

// Arranco una sesión nueva solo para enseñar el mensaje de confirmación en la portada
session_start();
establecerFlash('exito', 'Has cerrado sesión correctamente.');
header('Location: ../index.php');
exit;
