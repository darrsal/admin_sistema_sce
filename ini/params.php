<?php
// Configuración de conexión (PHP 7.1 + MySQL 5.7)
//
// Todo script que incluya este archivo queda protegido: si no hay sesión
// iniciada, se redirige al login (o se responde 401 JSON si es AJAX).
// Solo las páginas de acceso definen SIN_AUTENTICACION antes de incluirlo.

require_once __DIR__ . '/auth.php';

define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'itsznedu_sce');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8');

if (!defined('SIN_AUTENTICACION')) {
    requerir_login();
}
