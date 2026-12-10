<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

// Parámetro (GET): q = texto de búsqueda (mínimo 4 caracteres).
// Sin búsqueda válida no se devuelven alumnos.
const MIN_BUSQUEDA = 4;
const MAX_RESULTADOS = 100;

try {
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $longitud = function_exists('mb_strlen') ? mb_strlen($q, 'UTF-8') : strlen($q);

    // Se considera "sin usuario" si usuario_idusuario es NULL, 0
    // o apunta a un usuario que ya no existe (el LEFT JOIN devuelve NULL).
    $from = "FROM alumno a
             LEFT JOIN usuario u ON u.idusuario = a.usuario_idusuario AND a.usuario_idusuario > 0";

    $items = array();
    $truncado = false;
    $buscado = $longitud >= MIN_BUSQUEDA;

    if ($buscado) {
        // Escapar comodines de LIKE para que se busque texto literal.
        $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $q) . '%';
        $limite = MAX_RESULTADOS + 1; // uno extra para saber si hay más

        $stmt = $conexion->prepare(
            "SELECT a.idAlumno, a.no_control, a.nombre_completo, u.idusuario, u.alias
             $from
             WHERE a.nombre_completo LIKE ? OR a.no_control LIKE ?
             ORDER BY a.nombre_completo ASC, a.idAlumno ASC
             LIMIT $limite"
        );
        $stmt->execute(array($like, $like));
        $items = $stmt->fetchAll();

        if (count($items) > MAX_RESULTADOS) {
            $truncado = true;
            $items = array_slice($items, 0, MAX_RESULTADOS);
        }
    }

    responderJson(true, 'Consulta realizada.', array(
        'items' => $items,
        'buscado' => $buscado,
        'truncado' => $truncado,
        'maxResultados' => MAX_RESULTADOS,
        'minBusqueda' => MIN_BUSQUEDA
    ));
} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    responderJson(false, 'No fue posible realizar la consulta.', array());
}
