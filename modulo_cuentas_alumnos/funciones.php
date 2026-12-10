<?php
function iniciarSesion()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function tokenCsrf()
{
    iniciarSesion();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validarCsrf()
{
    iniciarSesion();
    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        throw new Exception('La sesión expiró o la solicitud no es válida. Recarga la página.');
    }
}

function responderJson($exito, $mensaje, $datos)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'success' => (bool) $exito,
        'message' => $mensaje,
        'data' => $datos
    ));
    exit;
}

// La contraseña se almacena con MD5 (32 caracteres hex, cabe en CHAR(50)).
function generarHash($contrasena)
{
    return md5($contrasena);
}
