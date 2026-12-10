<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

try {
    $sql = "SELECT d.idDocente, d.nombre, u.idusuario, u.alias
            FROM docente d
            LEFT JOIN usuario u ON d.usuario_idusuario = u.idusuario
            ORDER BY d.nombre ASC";

    $docentes = $conexion->query($sql)->fetchAll();

    responderJson(true, 'Listado obtenido.', $docentes);
} catch (Exception $e) {
    error_log($e->getMessage());
    responderJson(false, $e->getMessage(), array());
}
