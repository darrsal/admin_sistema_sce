<?php
// Utilidades de sesión y autenticación (PHP 7.1)

define('SESION_INACTIVIDAD', 7200); // segundos sin actividad (2 h)

function iniciar_sesion_segura()
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            ini_set('session.cookie_secure', '1');
        }
        session_start();
    }
}

function esta_autenticado()
{
    iniciar_sesion_segura();
    return !empty($_SESSION['super']['id']);
}

function usuario_actual()
{
    return esta_autenticado() ? $_SESSION['super'] : null;
}

function es_peticion_ajax()
{
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        return true;
    }
    if (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        return true;
    }
    return strpos(basename($_SERVER['SCRIPT_NAME']), 'api') === 0;
}

// URL (ruta absoluta en el servidor) de la pantalla de login, sin importar
// la profundidad del script que la solicita.
function url_login()
{
    $raiz = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $dir = str_replace('\\', '/', dirname(realpath($_SERVER['SCRIPT_FILENAME'])));
    $rel = trim(substr($dir, strlen($raiz)), '/');
    $niveles = ($rel === '') ? 0 : substr_count($rel, '/') + 1;

    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    for ($i = 0; $i < $niveles; $i++) {
        $base = dirname($base);
    }
    return rtrim($base, '/') . '/acceso/index.php';
}

function cerrar_sesion()
{
    iniciar_sesion_segura();
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// Guardia: úsese al inicio de cualquier página o API protegida.
function requerir_login()
{
    iniciar_sesion_segura();
    $ok = esta_autenticado();

    if ($ok && isset($_SESSION['ultimo_acceso'])
        && (time() - $_SESSION['ultimo_acceso']) > SESION_INACTIVIDAD) {
        cerrar_sesion();
        $ok = false;
    }

    if ($ok) {
        $_SESSION['ultimo_acceso'] = time();
        return;
    }

    if (es_peticion_ajax()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        // Incluye las claves usadas por los distintos módulos (success/message y ok/msg).
        echo json_encode(array(
            'success' => false, 'ok' => false,
            'message' => 'Sesión no válida o expirada. Vuelva a iniciar sesión.',
            'msg' => 'Sesión no válida o expirada. Vuelva a iniciar sesión.',
            'data' => array(), 'login' => url_login()
        ));
        exit;
    }

    header('Location: ' . url_login());
    exit;
}

function csrf_token_acceso()
{
    iniciar_sesion_segura();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validar_csrf_acceso()
{
    iniciar_sesion_segura();
    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN']
        : (isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string) $token)) {
        throw new Exception('La solicitud no es válida. Recargue la página.');
    }
}

function responder_json_acceso($exito, $mensaje, $datos = array(), $codigo = 200)
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('success' => (bool) $exito, 'message' => $mensaje, 'data' => $datos));
    exit;
}

function conexion_pdo($baseDatos)
{
    return new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . $baseDatos . ';charset=utf8',
        DB_USER,
        DB_PASS,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        )
    );
}
