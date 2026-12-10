<?php
require_once __DIR__ . '/config.php';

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

    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN'])
        ? $_SERVER['HTTP_X_CSRF_TOKEN']
        : (isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

    if (empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        throw new Exception('La sesión expiró o la solicitud no es válida. Recarga la página.');
    }
}

function responderJson($exito, $mensaje, $datos)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'success' => (bool)$exito,
        'message' => $mensaje,
        'data' => $datos
    ));
    exit;
}

function generarHash($contrasena, $idusuario)
{
    // MD5 produce 32 caracteres hexadecimales, compatible con CHAR(50).
    // Se conserva $idusuario por compatibilidad con las llamadas existentes.
    return md5($contrasena);
}

function escapar($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}
