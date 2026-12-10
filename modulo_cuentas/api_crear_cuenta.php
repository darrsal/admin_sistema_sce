<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    responderJson(false, 'Método no permitido.', array());
}

$bloqueo = false;

try {
    validarCsrf();

    $idDocente = isset($_POST['idDocente']) ? (int)$_POST['idDocente'] : 0;
    $alias = isset($_POST['alias']) ? trim($_POST['alias']) : '';
    $contrasena = isset($_POST['contrasena']) ? $_POST['contrasena'] : '';

    if ($idDocente <= 0 || $alias === '' || $contrasena === '') {
        throw new Exception('Todos los campos son obligatorios.');
    }

    if (function_exists('mb_strlen')) {
        $longitudAlias = mb_strlen($alias, 'UTF-8');
    } else {
        $longitudAlias = strlen($alias);
    }

    if ($longitudAlias > 30) {
        throw new Exception('El alias no puede superar 30 caracteres.');
    }

    $stmt = $conexion->query("SELECT GET_LOCK('crear_cuenta_docente', 10)");
    $bloqueo = ((int)$stmt->fetchColumn() === 1);

    if (!$bloqueo) {
        throw new Exception('No fue posible iniciar el registro. Inténtalo nuevamente.');
    }

    $conexion->beginTransaction();

    $stmt = $conexion->prepare(
        "SELECT idDocente, usuario_idusuario
         FROM docente
         WHERE idDocente = ?
         FOR UPDATE"
    );
    $stmt->execute(array($idDocente));
    $docente = $stmt->fetch();

    if (!$docente) {
        throw new Exception('El docente no existe.');
    }

    if ((int)$docente['usuario_idusuario'] !== 0) {
        throw new Exception('El docente ya tiene una cuenta o una asociación previa.');
    }

    $stmt = $conexion->prepare("SELECT COUNT(*) FROM usuario WHERE alias = ?");
    $stmt->execute(array($alias));

    if ((int)$stmt->fetchColumn() > 0) {
        throw new Exception('El alias ya está registrado.');
    }

    $idusuario = (int)$conexion->query(
        "SELECT COALESCE(MAX(idusuario), 0) + 1 FROM usuario"
    )->fetchColumn();

    // Protección adicional ante relaciones inconsistentes.
    $stmt = $conexion->prepare(
        "SELECT COUNT(*) FROM docente WHERE usuario_idusuario = ?"
    );
    $stmt->execute(array($idusuario));

    if ((int)$stmt->fetchColumn() > 0) {
        throw new Exception('El identificador calculado ya está asociado a un docente.');
    }

    $hash = generarHash($contrasena, $idusuario);

    $stmt = $conexion->prepare(
        "INSERT INTO usuario (idusuario, alias, contrasena) VALUES (?, ?, ?)"
    );
    $stmt->execute(array($idusuario, $alias, $hash));

    $stmt = $conexion->prepare(
        "UPDATE docente
         SET usuario_idusuario = ?
         WHERE idDocente = ? AND usuario_idusuario = 0"
    );
    $stmt->execute(array($idusuario, $idDocente));

    if ($stmt->rowCount() !== 1) {
        throw new Exception('No fue posible asociar la cuenta al docente.');
    }

    $conexion->commit();
    responderJson(true, 'La cuenta fue creada correctamente.', array(
        'idusuario' => $idusuario
    ));

} catch (Exception $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    error_log($e->getMessage());
    http_response_code(400);
    responderJson(false, $e->getMessage(), array());

} finally {
    if ($bloqueo) {
        $conexion->query("SELECT RELEASE_LOCK('crear_cuenta_docente')");
    }
}
