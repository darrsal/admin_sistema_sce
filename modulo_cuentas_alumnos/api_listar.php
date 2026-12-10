<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

// Parámetros (GET): pagina, porPagina (10|25|50|100), q (búsqueda), estado (todos|con|sin)
try {
    $porPaginaPermitidos = array(10, 25, 50, 100);
    $porPagina = isset($_GET['porPagina']) ? (int) $_GET['porPagina'] : 25;
    if (!in_array($porPagina, $porPaginaPermitidos, true)) {
        $porPagina = 25;
    }
    $pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
    if ($pagina < 1) {
        $pagina = 1;
    }
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';

    // Se considera "sin usuario" si usuario_idusuario es NULL, 0
    // o apunta a un usuario que ya no existe (el LEFT JOIN devuelve NULL).
    $from = "FROM alumno a
             LEFT JOIN usuario u ON u.idusuario = a.usuario_idusuario AND a.usuario_idusuario > 0";

    $condiciones = array();
    $params = array();

    if ($q !== '') {
        // Escapar comodines de LIKE para que se busque texto literal.
        $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $q) . '%';
        $condiciones[] = "(a.nombre_completo LIKE ? OR a.no_control LIKE ? OR u.alias LIKE ? OR a.idAlumno LIKE ?)";
        array_push($params, $like, $like, $like, $like);
    }
    if ($estado === 'con') {
        $condiciones[] = "u.idusuario IS NOT NULL";
    } elseif ($estado === 'sin') {
        $condiciones[] = "u.idusuario IS NULL";
    }
    $where = $condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '';

    // Total que coincide con los filtros.
    $stmt = $conexion->prepare("SELECT COUNT(*) $from $where");
    $stmt->execute($params);
    $totalFiltrado = (int) $stmt->fetchColumn();

    $paginas = max(1, (int) ceil($totalFiltrado / $porPagina));
    if ($pagina > $paginas) {
        $pagina = $paginas;
    }
    $offset = ($pagina - 1) * $porPagina;

    // Los valores de LIMIT/OFFSET son enteros ya validados.
    $stmt = $conexion->prepare(
        "SELECT a.idAlumno, a.no_control, a.nombre_completo, u.idusuario, u.alias
         $from $where
         ORDER BY a.nombre_completo ASC, a.idAlumno ASC
         LIMIT $porPagina OFFSET $offset"
    );
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    // Contadores globales (independientes de filtros).
    $resumen = $conexion->query(
        "SELECT COUNT(*) AS total, COALESCE(SUM(u.idusuario IS NOT NULL), 0) AS con $from"
    )->fetch();
    $total = (int) $resumen['total'];
    $con = (int) $resumen['con'];

    responderJson(true, 'Listado obtenido.', array(
        'items' => $items,
        'pagina' => $pagina,
        'porPagina' => $porPagina,
        'paginas' => $paginas,
        'totalFiltrado' => $totalFiltrado,
        'total' => $total,
        'conCuenta' => $con,
        'sinCuenta' => $total - $con
    ));
} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    responderJson(false, 'No fue posible obtener el listado.', array());
}
