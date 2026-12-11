<?php
// Configuración de conexión (PHP 7.1 + MySQL 5.7)
//
// Todo script que incluya este archivo queda protegido: si no hay sesión
// iniciada, se redirige al login (o se responde 401 JSON si es AJAX).
// Solo las páginas de acceso definen SIN_AUTENTICACION antes de incluirlo.

require_once __DIR__ . '/auth.php';

define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8');

// Sistemas (bases de datos) disponibles y base por defecto.
define('DB_DEFAULT', 'itsznedu_sce');
define('DB_PERMITIDAS', json_encode(array('itsznedu_sce', 'itsznedu_sced', 'itsznedu_sces')));

// La tabla "super" (usuarios de acceso) siempre vive en esta base,
// sin importar el sistema que se haya seleccionado.
define('DB_AUTH', 'itsznedu_sce');

// Base activa: la elegida en el menú (guardada en sesión) o la de por defecto.
iniciar_sesion_segura();
$__permitidas = json_decode(DB_PERMITIDAS, true);
$__elegida = isset($_SESSION['db_name']) ? $_SESSION['db_name'] : DB_DEFAULT;
define('DB_NAME', in_array($__elegida, $__permitidas, true) ? $__elegida : DB_DEFAULT);
unset($__permitidas, $__elegida);

if (!defined('SIN_AUTENTICACION')) {
    requerir_login();
}
