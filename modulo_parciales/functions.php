<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validar_csrf()
{
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Solicitud no válida. Recargue la página e inténtelo de nuevo.');
    }
}

function flash($tipo, $mensaje)
{
    $_SESSION['flash'] = array('tipo' => $tipo, 'mensaje' => $mensaje);
}

function mostrar_flash()
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . h($flash['tipo']) . '">' . h($flash['mensaje']) . '</div>';
    }
}

function fecha_valida($fecha)
{
    if (!is_string($fecha)) {
        return false;
    }
    $objeto = DateTime::createFromFormat('!Y-m-d', $fecha);
    return $objeto && $objeto->format('Y-m-d') === $fecha;
}

function entero_en_rango($valor, $minimo, $maximo)
{
    if (filter_var($valor, FILTER_VALIDATE_INT) === false) {
        return false;
    }
    $numero = (int) $valor;
    return $numero >= $minimo && $numero <= $maximo;
}

function redirigir($pagina)
{
    header('Location: ' . $pagina);
    exit;
}
