<?php
require_once __DIR__ . '/../ini/params.php'; // protegido: requiere sesión

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_json_acceso(false, 'Método no permitido.', array(), 405);
}

try {
    validar_csrf_acceso();

    $db = isset($_POST['db']) ? trim($_POST['db']) : '';
    if (!in_array($db, json_decode(DB_PERMITIDAS, true), true)) {
        throw new Exception('El sistema seleccionado no es válido.');
    }

    // Comprueba que la base exista y sea accesible antes de cambiarla.
    try {
        conexion_pdo($db);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        throw new Exception('La base de datos "' . $db . '" no está disponible.');
    }

    $_SESSION['db_name'] = $db;
    responder_json_acceso(true, 'Sistema cambiado a ' . $db . '.', array('db' => $db));
} catch (Exception $e) {
    responder_json_acceso(false, $e->getMessage(), array(), 400);
}
