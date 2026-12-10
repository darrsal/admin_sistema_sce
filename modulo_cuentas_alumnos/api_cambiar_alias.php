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

    $idusuario = isset($_POST['idusuario']) ? (int) $_POST['idusuario'] : 0;
    $alias = isset($_POST['alias']) ? trim($_POST['alias']) : '';

    if ($idusuario <= 0 || $alias === '') {
        throw new Exception('El alias es obligatorio.');
    }
    $longitud = function_exists('mb_strlen') ? mb_strlen($alias, 'UTF-8') : strlen($alias);
    if ($longitud > 30) {
        throw new Exception('El alias no puede superar 30 caracteres.');
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $alias)) {
        throw new Exception('El alias contiene caracteres no permitidos.');
    }

    // Mismo bloqueo que al crear cuentas: evita que dos solicitudes tomen el mismo alias a la vez.
    $bloqueo = ((int) $conexion->query("SELECT GET_LOCK('crear_cuenta_docente', 10)")->fetchColumn() === 1);
    if (!$bloqueo) {
        throw new Exception('No fue posible procesar la solicitud. Inténtalo nuevamente.');
    }

    // Solo cuentas que pertenezcan a un alumno.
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

    // Alias único en toda la tabla usuario (incluye docentes), excluyendo la propia cuenta.
    $stmt = $conexion->prepare("SELECT COUNT(*) FROM usuario WHERE alias = ? AND id <> ?");
    $stmt->execute(array($alias, (int) $fila['id']));
    if ((int) $stmt->fetchColumn() > 0) {
        throw new Exception('El alias ya está siendo utilizado por otro usuario.');
    }

    $stmt = $conexion->prepare("UPDATE usuario SET alias = ? WHERE id = ?");
    $stmt->execute(array($alias, (int) $fila['id']));

    responderJson(true, 'El alias fue actualizado correctamente.', array());
} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(400);
    responderJson(false, $e->getMessage(), array());
} finally {
    if ($bloqueo) {
        $conexion->query("SELECT RELEASE_LOCK('crear_cuenta_docente')");
    }
}
