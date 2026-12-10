<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    responderJson(false, 'Método no permitido.', array());
}

$bloqueo = false;
$filaInsertada = 0; // id (autoincrement) de la fila creada en usuario, para compensar si algo falla

try {
    validarCsrf();

    $idAlumno = isset($_POST['idAlumno']) ? (int) $_POST['idAlumno'] : 0;
    $alias = isset($_POST['alias']) ? trim($_POST['alias']) : '';
    $contrasena = isset($_POST['contrasena']) ? $_POST['contrasena'] : '';

    if ($idAlumno <= 0 || $alias === '' || $contrasena === '') {
        throw new Exception('Todos los campos son obligatorios.');
    }
    $longitud = function_exists('mb_strlen') ? mb_strlen($alias, 'UTF-8') : strlen($alias);
    if ($longitud > 30) {
        throw new Exception('El alias no puede superar 30 caracteres.');
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $alias)) {
        throw new Exception('El alias contiene caracteres no permitidos.');
    }

    // Mismo nombre de bloqueo que modulo_cuentas (docentes): ambos módulos generan
    // idusuario = MAX+1 sobre la misma tabla, así se serializan entre sí.
    $bloqueo = ((int) $conexion->query("SELECT GET_LOCK('crear_cuenta_docente', 10)")->fetchColumn() === 1);
    if (!$bloqueo) {
        throw new Exception('No fue posible iniciar el registro. Inténtalo nuevamente.');
    }

    // 1. El alumno debe existir y no tener ya una cuenta válida.
    $stmt = $conexion->prepare("SELECT usuario_idusuario FROM alumno WHERE idAlumno = ?");
    $stmt->execute(array($idAlumno));
    $alumno = $stmt->fetch();
    if (!$alumno) {
        throw new Exception('El alumno no existe.');
    }
    $actual = (int) $alumno['usuario_idusuario'];
    if ($actual > 0) {
        $stmt = $conexion->prepare("SELECT COUNT(*) FROM usuario WHERE idusuario = ?");
        $stmt->execute(array($actual));
        if ((int) $stmt->fetchColumn() > 0) {
            throw new Exception('El alumno ya tiene una cuenta de usuario.');
        }
        // Referencia huérfana: se reemplazará por la nueva cuenta.
    }

    // 2. Alias único en toda la tabla usuario (incluye cuentas de docentes).
    $stmt = $conexion->prepare("SELECT COUNT(*) FROM usuario WHERE alias = ?");
    $stmt->execute(array($alias));
    if ((int) $stmt->fetchColumn() > 0) {
        throw new Exception('El alias ya está registrado.');
    }

    // 3. Nuevo idusuario.
    $idusuario = (int) $conexion->query("SELECT COALESCE(MAX(idusuario), 0) + 1 FROM usuario")->fetchColumn();

    // 4. Un usuario solo puede pertenecer a un alumno.
    $stmt = $conexion->prepare("SELECT COUNT(*) FROM alumno WHERE usuario_idusuario = ?");
    $stmt->execute(array($idusuario));
    if ((int) $stmt->fetchColumn() > 0) {
        throw new Exception('El identificador de usuario ya está asociado a otro alumno.');
    }

    // 5. Insertar usuario y asociarlo al alumno.
    $stmt = $conexion->prepare("INSERT INTO usuario (idusuario, alias, contrasena) VALUES (?, ?, ?)");
    $stmt->execute(array($idusuario, $alias, generarHash($contrasena)));
    $filaInsertada = (int) $conexion->lastInsertId();

    $stmt = $conexion->prepare("UPDATE alumno SET usuario_idusuario = ? WHERE idAlumno = ?");
    $stmt->execute(array($idusuario, $idAlumno));
    if ($stmt->rowCount() !== 1) {
        throw new Exception('No fue posible asociar la cuenta al alumno.');
    }

    $filaInsertada = 0; // éxito: no compensar
    responderJson(true, 'La cuenta fue creada correctamente.', array('idusuario' => $idusuario));

} catch (Exception $e) {
    // Las tablas son MyISAM (sin transacciones): se deshace manualmente el INSERT.
    if ($filaInsertada > 0) {
        try {
            $conexion->prepare("DELETE FROM usuario WHERE id = ?")->execute(array($filaInsertada));
        } catch (Exception $e2) {
            error_log($e2->getMessage());
        }
    }
    error_log($e->getMessage());
    http_response_code(400);
    responderJson(false, $e->getMessage(), array());
} finally {
    if ($bloqueo) {
        $conexion->query("SELECT RELEASE_LOCK('crear_cuenta_docente')");
    }
}
