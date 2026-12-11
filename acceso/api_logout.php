<?php
require_once __DIR__ . '/../ini/params.php'; // protegido: requiere sesión

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_json_acceso(false, 'Método no permitido.', array(), 405);
}
try {
    validar_csrf_acceso();
    cerrar_sesion();
    responder_json_acceso(true, 'Sesión cerrada.', array('redirect' => 'index.php'));
} catch (Exception $e) {
    responder_json_acceso(false, $e->getMessage(), array(), 400);
}
