<?php
// Reporte de calificaciones por carga. Compatible con PHP 7.1 / MySQL 5.7.
// Uso: reporte_calificaciones_carga.php?idCarga=123

require_once __DIR__ . '/config/conexion.php';

function h($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

$idCarga = isset($_GET['idCarga']) ? $_GET['idCarga'] : '';
if (filter_var($idCarga, FILTER_VALIDATE_INT) === false || (int) $idCarga <= 0) {
    http_response_code(400);
    exit('Debe proporcionar un idCarga válido. Ejemplo: ?idCarga=123');
}
$idCarga = (int) $idCarga;

// Obtener carrera, materia, docente y número de unidades de la materia.
$sqlCarga = "
    SELECT ca.idCarga,
           car.nombre AS nombre_carrera,
           m.nombre AS nombre_materia,
           d.nombre AS nombre_docente,
           m.unidades AS total_unidades
    FROM carga ca
    INNER JOIN materia m ON m.idMateria = ca.Materia_idMateria
    INNER JOIN docente d ON d.idDocente = ca.Docente_idDocente
    INNER JOIN grupo g ON g.idGrupo = ca.Grupo_idGrupo
    INNER JOIN carrera car ON car.idCarrera = g.Carrera_idCarrera
    WHERE ca.idCarga = :idCarga
    LIMIT 1
";
$stmt = $pdo->prepare($sqlCarga);
$stmt->execute(array(':idCarga' => $idCarga));
$carga = $stmt->fetch();

if (!$carga) {
    http_response_code(404);
    exit('No se encontró la carga solicitada.');
}

$totalUnidades = max(0, (int) $carga['total_unidades']);

// lista_alumnos relaciona la carga con el alumno.
// evaluacion contiene unidad, oportunidad y promedio.
// Se ordenan oportunidades ascendentemente; en PHP se conserva la última,
// que corresponde a la oportunidad más alta.
$sqlAlumnos = "
    SELECT a.idAlumno,
           a.no_control,
           a.nombre_completo,
           ia.sexo,
           la.idLista_alumno,
           e.unidad,
           e.oportunidad,
           e.promedio,
           e.idEvaluacion
    FROM lista_alumnos la
    INNER JOIN alumno a ON a.idAlumno = la.Alumno_idAlumno
    LEFT JOIN info_alumno ia ON ia.no_control = a.no_control
    LEFT JOIN evaluacion e
        ON e.Lista_alumnos_idLista_alumno = la.idLista_alumno
    WHERE la.Carga_idCarga = :idCarga
    ORDER BY a.nombre_completo ASC,
             e.unidad ASC,
             e.oportunidad ASC,
             e.idEvaluacion ASC
";
$stmt = $pdo->prepare($sqlAlumnos);
$stmt->execute(array(':idCarga' => $idCarga));
$filas = $stmt->fetchAll();

$alumnos = array();
foreach ($filas as $fila) {
    $idAlumno = (int) $fila['idAlumno'];

    if (!isset($alumnos[$idAlumno])) {
        $alumnos[$idAlumno] = array(
            'no_control' => $fila['no_control'],
            'nombre' => $fila['nombre_completo'],
            'sexo' => $fila['sexo'],
            'calificaciones' => array(),
            'oportunidades' => array()
        );
    }

    if ($fila['unidad'] !== null && $fila['oportunidad'] !== null) {
        $unidad = (int) $fila['unidad'];
        $oportunidad = (int) $fila['oportunidad'];

        if ($unidad >= 1 && $unidad <= $totalUnidades &&
                (!isset($alumnos[$idAlumno]['oportunidades'][$unidad]) ||
                $oportunidad >= $alumnos[$idAlumno]['oportunidades'][$unidad])) {
            $alumnos[$idAlumno]['oportunidades'][$unidad] = $oportunidad;
            $alumnos[$idAlumno]['calificaciones'][$unidad] = $fila['promedio'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Calificaciones de la carga <?php echo h($idCarga); ?></title>
        <style>
            body {
                font-family: Arial, Helvetica, sans-serif;
                margin: 24px;
                color: #222;
            }
            .encabezado {
                margin-bottom: 22px;
                padding-bottom: 12px;
                border-bottom: 1px solid #ccc;
            }
            h2 {
                margin: 0 0 8px;
                font-size: 1.25rem;
            }
            .tabla-contenedor {
                overflow-x: auto;
                width: 100%;
            }
            table {
                border-collapse: collapse;
                width: 100%;
                min-width: 650px;
            }
            th, td {
                border: 1px solid #bbb;
                padding: 8px 10px;
                text-align: left;
            }
            th {
                background: #e9eef5;
            }
            td.calificacion, th.unidad {
                text-align: center;
            }
            tbody tr:nth-child(even) {
                background: #f7f9fb;
            }
            .sin-datos {
                padding: 12px;
                background: #fff4d6;
                border: 1px solid #e8d28b;
            }
            /* 1. Estilos del contenedor para centrar */
            .contenedor-centrado {
                display: flex;
                justify-content: center; /* Centrado horizontal */
                align-items: center;     /* Centrado vertical */
                min-height: 200px;       /* Altura de prueba, cámbiala según tu diseño */
                width: 100%;
            }

            /* 2. Estilos del botón grande y moderno */
            .boton-grande {
                /* Tamaño y espaciado */
                padding: 16px 32px;
                font-size: 1.25rem;
                font-weight: 600;

                /* Bordes y colores */
                color: #ffffff;
                background-color: #dc5351; /* Color azul moderno */
                border: none;
                border-radius: 8px; /* Bordes redondeados */

                /* Efectos y cursor */
                cursor: pointer;
                transition: all 0.3s ease; /* Animación suave al pasar el mouse */
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); /* Sombra sutil */
            }

            /* Efecto al pasar el mouse (Hover) */
            .boton-grande:hover {
                background-color: #b23d3b; /* Color más oscuro */
                transform: translateY(-2px); /* Se eleva un poco */
                box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15); /* Sombra más pronunciada */
            }

            /* Efecto al hacer clic (Active) */
            .boton-grande:active {
                transform: translateY(0); /* Vuelve a su posición original */
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }
        </style>
    </head>
    <body>
        <div class="encabezado">
            <h2>Carrera: <?php echo h(trim($carga['nombre_carrera'])); ?></h2>
            <h2>Materia: <?php echo h(trim($carga['nombre_materia'])); ?></h2>
            <h2>Docente: <?php echo h(trim($carga['nombre_docente'])); ?></h2>
        </div>

        <?php if (count($alumnos) === 0): ?>
            <p class="sin-datos">No hay alumnos registrados en esta carga.</p>
        <?php else: ?>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>No_control</th>
                            <th>Nombre del alumno</th>
                            <th>Sexo</th>
                            <?php for ($unidad = 1; $unidad <= $totalUnidades; $unidad++): ?>
                                <th class="unidad">Unidad <?php echo $unidad; ?></th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alumnos as $alumno): ?>
                            <tr>
                                <td><?php echo h($alumno['no_control']); ?></td>
                                <td><?php echo h($alumno['nombre']); ?></td>
                                <td><?php echo h($alumno['sexo'] !== null ? $alumno['sexo'] : ''); ?></td>
                                <?php for ($unidad = 1; $unidad <= $totalUnidades; $unidad++): ?>
                                    <?php
                                        $calif = array_key_exists($unidad, $alumno['calificaciones']) ? h($alumno['calificaciones'][$unidad]) : '&mdash;';
                                        $opor = array_key_exists($unidad, $alumno['oportunidades']) ? h($alumno['oportunidades'][$unidad]) : '-';

                                        //Marcar calificaciones no aprobadas
                                        if ($calif < 70) {
                                            echo"<td class='calificacion' style='color: red; background-color:#FFFFDE'>";
                                        } else {
                                            echo"<td class='calificacion'>";
                                        }
                                        echo $calif;
                                        echo "<span style='font-size: 8pt;'>";
                                        switch ($opor) {
                                            case "1":
                                                echo " (ORD)";
                                                break;
                                            case "2":
                                                echo " (COMP)";
                                                break;
                                            default:
                                                break;
                                        }
                                        echo "</span > </td>"
                                        ?></td>
                                    <?php endfor; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>


        <div class="contenedor-centrado">
            <button class="boton-grande" onclick="cerrarVentana()">Cerrar ventana</button>
        </div>
        <script>
            function cerrarVentana() {
                window.close();
            }
        </script>
    </body>
</html>
