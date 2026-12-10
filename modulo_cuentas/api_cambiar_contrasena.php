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
    $contrasena = isset($_POST['contrasena']) ? $_POST['contrasena'] : '';

    if ($idusuario <= 0 || $contrasena === '') {
        throw new Exception('La nueva contraseña es obligatoria.');
    }

    $stmt = $conexion->prepare(
        "SELECT u.idusuario
         FROM usuario u
         INNER JOIN docente d ON d.usuario_idusuario = u.idusuario
         WHERE u.idusuario = ?"
    );
    $stmt->execute(array($idusuario));

    if (!$stmt->fetch()) {
        throw new Exception('La cuenta no existe o no está asociada a un docente.');
    }

    $hash = generarHash($contrasena, $idusuario);

    $stmt = $conexion->prepare(
        "UPDATE usuario SET contrasena = ? WHERE idusuario = ?"
    );
    $stmt->execute(array($hash, $idusuario));

    responderJson(true, 'La contraseña fue actualizada correctamente.', array());

} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(400);
    responderJson(false, $e->getMessage(), array());
}
