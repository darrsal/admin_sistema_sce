<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    responderJson(false, 'Método no permitido.', array());
}

try {
    validarCsrf();

    $idusuario = isset($_POST['idusuario']) ? (int) $_POST['idusuario'] : 0;
    $contrasena = isset($_POST['contrasena']) ? $_POST['contrasena'] : '';

    if ($idusuario <= 0 || $contrasena === '') {
        throw new Exception('La nueva contraseña es obligatoria.');
    }

    // Solo se permite modificar cuentas que pertenezcan a un alumno.
    $stmt = $conexion->prepare(
        "SELECT u.id
         FROM usuario u
         INNER JOIN alumno a ON a.usuario_idusuario = u.idusuario
         WHERE u.idusuario = ?
         LIMIT 1"
    );
    $stmt->execute(array($idusuario));
    $fila = $stmt->fetch();
    if (!$fila) {
        throw new Exception('La cuenta no existe o no está asociada a un alumno.');
    }

    $stmt = $conexion->prepare("UPDATE usuario SET contrasena = ? WHERE id = ?");
    $stmt->execute(array(generarHash($contrasena), (int) $fila['id']));

    responderJson(true, 'La contraseña fue actualizada correctamente.', array());
} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(400);
    responderJson(false, $e->getMessage(), array());
}
