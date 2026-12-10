<?php
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

function out($ok, $data = null, $msg = '')
{
    echo json_encode(['ok' => $ok, 'data' => $data, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

// Entero positivo recibido por POST (0 si no es válido)
function pid($key)
{
    $v = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT);
    return ($v === false || $v === null || $v < 1) ? 0 : (int)$v;
}

// Verifica que exista un registro (solo se invoca con nombres de tabla/columna fijos)
function existe(PDO $pdo, $tabla, $col, $id)
{
    $st = $pdo->prepare("SELECT 1 FROM `$tabla` WHERE `$col` = ? LIMIT 1");
    $st->execute([$id]);
    return (bool)$st->fetchColumn();
}

const SQL_CARGAS = "SELECT c.idCarga, c.Materia_idMateria, c.Grupo_idGrupo, c.Docente_idDocente,
        m.nombre AS materia, d.nombre AS docente, ca.nombre_corto AS carrera,
        g.semestre, g.grupo
    FROM carga c
    LEFT JOIN materia m  ON m.idMateria  = c.Materia_idMateria
    LEFT JOIN docente d  ON d.idDocente  = c.Docente_idDocente
    LEFT JOIN grupo g    ON g.idGrupo    = c.Grupo_idGrupo
    LEFT JOIN carrera ca ON ca.idCarrera = g.Carrera_idCarrera";

$action = isset($_POST['action']) ? $_POST['action'] : '';

try {
    $pdo = db();

    switch ($action) {

        // ---------- Gestionar carga de un alumno ----------
        case 'alumno':
            $nc = trim(isset($_POST['no_control']) ? $_POST['no_control'] : '');
            if ($nc === '') out(false, null, 'Escriba un número de control.');
            $st = $pdo->prepare('SELECT idAlumno, no_control, nombre_completo FROM alumno WHERE no_control = ?');
            $st->execute([$nc]);
            $row = $st->fetch();
            if (!$row) out(false, null, 'No existe un alumno con el número de control ' . $nc . '.');
            out(true, $row);

        case 'lista':
            $id = pid('idAlumno');
            if (!$id) out(false, null, 'Alumno no válido.');
            $st = $pdo->prepare("SELECT la.idLista_alumno, la.Carga_idCarga AS idCarga,
                    m.nombre AS materia, d.nombre AS docente, ca.nombre_corto AS carrera, g.semestre, g.grupo
                FROM lista_alumnos la
                LEFT JOIN carga c   ON c.idCarga   = la.Carga_idCarga
                LEFT JOIN materia m ON m.idMateria = c.Materia_idMateria
                LEFT JOIN docente d ON d.idDocente = c.Docente_idDocente
                LEFT JOIN grupo g   ON g.idGrupo   = c.Grupo_idGrupo
                LEFT JOIN carrera ca ON ca.idCarrera = g.Carrera_idCarrera
                WHERE la.Alumno_idAlumno = ?
                ORDER BY la.idLista_alumno");
            $st->execute([$id]);
            out(true, $st->fetchAll());

        case 'lista_add':
            $idAlumno = pid('idAlumno');
            $idCarga  = pid('idCarga');
            if (!$idAlumno || !$idCarga) out(false, null, 'Seleccione una carga.');
            if (!existe($pdo, 'alumno', 'idAlumno', $idAlumno)) out(false, null, 'El alumno no existe.');
            if (!existe($pdo, 'carga', 'idCarga', $idCarga)) out(false, null, 'La carga seleccionada no existe.');
            $st = $pdo->prepare('INSERT INTO lista_alumnos (Carga_idCarga, Alumno_idAlumno, Calificacion, Opcion, repite)
                                 VALUES (?, ?, NULL, NULL, NULL)');
            $st->execute([$idCarga, $idAlumno]);
            out(true, ['id' => $pdo->lastInsertId()]);

        case 'lista_mod':
            $idLista = pid('idLista');
            $idCarga = pid('idCarga');
            if (!$idLista || !$idCarga) out(false, null, 'Datos incompletos.');
            if (!existe($pdo, 'lista_alumnos', 'idLista_alumno', $idLista)) out(false, null, 'La asignación no existe.');
            if (!existe($pdo, 'carga', 'idCarga', $idCarga)) out(false, null, 'La carga seleccionada no existe.');
            $st = $pdo->prepare('UPDATE lista_alumnos SET Carga_idCarga = ? WHERE idLista_alumno = ?');
            $st->execute([$idCarga, $idLista]);
            out(true);

        case 'lista_del':
            $idLista = pid('idLista');
            if (!$idLista) out(false, null, 'Asignación no válida.');
            $st = $pdo->prepare('DELETE FROM lista_alumnos WHERE idLista_alumno = ?');
            $st->execute([$idLista]);
            out(true);

        // ---------- Gestionar asignaciones de docentes ----------
        case 'cargas':
            out(true, $pdo->query(SQL_CARGAS . ' ORDER BY c.idCarga')->fetchAll());

        case 'catalogos':
            $cat = [];
            $cat['materias'] = $pdo->query('SELECT idMateria, nombre, clave, ret_cvo FROM materia ORDER BY nombre')->fetchAll();
            $cat['grupos']   = $pdo->query('SELECT g.idGrupo, g.semestre, g.grupo, ca.nombre_corto AS carrera
                                            FROM grupo g LEFT JOIN carrera ca ON ca.idCarrera = g.Carrera_idCarrera
                                            ORDER BY ca.nombre_corto, g.semestre, g.grupo')->fetchAll();
            $cat['docentes'] = $pdo->query('SELECT idDocente, nombre FROM docente ORDER BY nombre')->fetchAll();
            $p = $pdo->query('SELECT idPeriodo, nombre FROM periodo WHERE actual = 1 ORDER BY idPeriodo LIMIT 1')->fetch();
            $cat['periodo'] = $p ? $p : null;
            out(true, $cat);

        case 'carga_add':
            $mat = pid('idMateria'); $gru = pid('idGrupo'); $doc = pid('idDocente');
            if (!$mat || !$gru || !$doc) out(false, null, 'Seleccione materia, grupo y docente.');
            if (!existe($pdo, 'materia', 'idMateria', $mat)) out(false, null, 'La materia no existe.');
            if (!existe($pdo, 'grupo', 'idGrupo', $gru)) out(false, null, 'El grupo no existe.');
            if (!existe($pdo, 'docente', 'idDocente', $doc)) out(false, null, 'El docente no existe.');
            $per = $pdo->query('SELECT idPeriodo FROM periodo WHERE actual = 1 ORDER BY idPeriodo LIMIT 1')->fetchColumn();
            if (!$per) out(false, null, 'No hay un periodo marcado como actual (actual = 1).');
            $st = $pdo->prepare('INSERT INTO carga (Materia_idMateria, Grupo_idGrupo, Periodo_idPeriodo, Docente_idDocente)
                                 VALUES (?, ?, ?, ?)');
            $st->execute([$mat, $gru, $per, $doc]);
            out(true, ['id' => $pdo->lastInsertId()]);

        case 'carga_mod':
            $id  = pid('idCarga');
            $mat = pid('idMateria'); $gru = pid('idGrupo'); $doc = pid('idDocente');
            if (!$id || !$mat || !$gru || !$doc) out(false, null, 'Datos incompletos.');
            if (!existe($pdo, 'carga', 'idCarga', $id)) out(false, null, 'La carga no existe.');
            if (!existe($pdo, 'materia', 'idMateria', $mat)) out(false, null, 'La materia no existe.');
            if (!existe($pdo, 'grupo', 'idGrupo', $gru)) out(false, null, 'El grupo no existe.');
            if (!existe($pdo, 'docente', 'idDocente', $doc)) out(false, null, 'El docente no existe.');
            $st = $pdo->prepare('UPDATE carga SET Materia_idMateria = ?, Grupo_idGrupo = ?, Docente_idDocente = ? WHERE idCarga = ?');
            $st->execute([$mat, $gru, $doc, $id]);
            out(true);

        case 'carga_del':
            $id = pid('idCarga');
            if (!$id) out(false, null, 'Carga no válida.');
            // MyISAM no tiene llaves foráneas: se evita dejar alumnos huérfanos.
            $st = $pdo->prepare('SELECT COUNT(*) FROM lista_alumnos WHERE Carga_idCarga = ?');
            $st->execute([$id]);
            $n = (int)$st->fetchColumn();
            if ($n > 0) {
                out(false, null, 'No se puede eliminar: la carga tiene ' . $n . ' alumno(s) asignado(s). Elimine primero esas asignaciones.');
            }
            $st = $pdo->prepare('DELETE FROM carga WHERE idCarga = ?');
            $st->execute([$id]);
            out(true);

        default:
            out(false, null, 'Acción no válida.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        out(false, null, 'Ese registro ya existe (asignación duplicada).');
    }
    error_log($e->getMessage());
    out(false, null, 'Error en la base de datos.');
}
