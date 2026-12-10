<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    responderJson(false, 'Método no permitido.', array());
}

try {
    validarCsrf();

    $idusuario = isset($_POST['idusuario']) ? (int)$_POST['idusuario'] : 0;
    $alias = isset($_POST['alias']) ? trim($_POST['alias']) : '';

    if ($idusuario <= 0 || $alias === '') {
        throw new Exception('El alias es obligatorio.');
    }

    $longitud = function_exists('mb_strlen') ? mb_strlen($alias, 'UTF-8') : strlen($alias);
    if ($longitud > 30) {
        throw new Exception('El alias no puede superar 30 caracteres.');
    }
    if (preg_match('/[\\x00-\\x1F\\x7F]/', $alias)) {
        throw new Exception('El alias contiene caracteres no permitidos.');
    }

    $stmt = $conexion->prepare(
        "SELECT u.idusuario FROM usuario u
         INNER JOIN docente d ON d.usuario_idusuario = u.idusuario
         WHERE u.idusuario = ?"
    );
    $stmt->execute(array($idusuario));
    if (!$stmt->fetch()) {
        throw new Exception('La cuenta no existe o no está asociada a un docente.');
    }

    $stmt = $conexion->prepare(
        "SELECT COUNT(*) FROM usuario WHERE alias = ? AND idusuario <> ?"
    );
    $stmt->execute(array($alias, $idusuario));
    if ((int)$stmt->fetchColumn() > 0) {
        throw new Exception('El alias ya está siendo utilizado por otro usuario.');
    }

    $stmt = $conexion->prepare("UPDATE usuario SET alias = ? WHERE idusuario = ?");
    $stmt->execute(array($alias, $idusuario));

    responderJson(true, 'El alias fue actualizado correctamente.', array());
} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(400);
    responderJson(false, $e->getMessage(), array());
}
