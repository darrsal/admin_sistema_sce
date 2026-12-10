<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

try {
    // Se considera "sin usuario" si usuario_idusuario es NULL, 0
    // o apunta a un usuario que ya no existe (el LEFT JOIN devuelve NULL).
    $sql = "SELECT a.idAlumno, a.no_control, a.nombre_completo, u.idusuario, u.alias
            FROM alumno a
            LEFT JOIN usuario u ON u.idusuario = a.usuario_idusuario AND a.usuario_idusuario > 0
            ORDER BY a.nombre_completo ASC";

    $alumnos = $conexion->query($sql)->fetchAll();
    responderJson(true, 'Listado obtenido.', $alumnos);
} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    responderJson(false, 'No fue posible obtener el listado.', array());
}
