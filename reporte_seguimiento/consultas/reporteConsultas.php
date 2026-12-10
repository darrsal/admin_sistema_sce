<?php

declare(strict_types=1);

/**
 * Trae la informacion base de las cargas del reporte.
 * Si hay periodo actual con cargas lo usa y si no, muestra las cargas disponibles.
 */
function obtenerMaterias(PDO $pdo): array {
    $sql = 'SELECT
            ca.idCarga,
            m.idMateria,
            m.nombre AS asignatura,
            g.semestre,
            g.grupo,
            c.nombre AS carrera,
            COALESCE(d.nombre, "SIN DOCENTE") AS docente
         FROM carga ca
         INNER JOIN materia m ON ca.Materia_idMateria = m.idMateria
         INNER JOIN grupo g ON ca.Grupo_idGrupo = g.idGrupo
         INNER JOIN carrera c ON g.Carrera_idCarrera = c.idCarrera
         LEFT JOIN docente d ON ca.Docente_idDocente = d.idDocente
         ORDER BY c.nombre, g.semestre, g.grupo, m.nombre';

    $consultaActual = $pdo->prepare($sql);
    $consultaActual->execute();
    return $consultaActual->fetchAll();
}

function obtenerCarreras(PDO $pdo): array {
    $sql = 'SELECT       
            c.nombre AS carrera
         FROM carrera c
         ORDER BY carrera';

    $consultaActual = $pdo->prepare($sql);
    $consultaActual->execute();
    return $consultaActual->fetchAll();
}

function obtenerDocentes(PDO $pdo): array {
    $sql = 'SELECT nombre FROM docente ORDER BY nombre';

    $consultaActual = $pdo->prepare($sql);
    $consultaActual->execute();
    return $consultaActual->fetchAll();
}

/**
 * Obtiene la ultima unidad que tiene evaluaciones registradas en una carga.
 */
function obtenerUltimaUnidadRegistrada(PDO $pdo): array {
    $consulta = $pdo->prepare(
            'SELECT la.Carga_idCarga,
            COALESCE(MAX(e.unidad), 0) AS ultima_unidad
         FROM lista_alumnos la
         INNER JOIN evaluacion e
            ON e.Lista_alumnos_idLista_alumno = la.idLista_alumno
            group by la.Carga_idCarga'
    );
    $consulta->execute();

    return $consulta->fetchAll();
}

/**
 * Cuenta inscritos por sexo.
 */
function contarInscritosPorSexo(PDO $pdo): array {

    $sql = "SELECT Carga_idCarga, 
         COUNT(*) AS total,
         count(if(sexo in ('F'), 1, null)) as mujeres,
         count(if(sexo in ('H','M'), 1, null)) as hombres
         FROM lista_alumnos la
         INNER JOIN alumno a ON la.Alumno_idAlumno = a.idAlumno
         INNER JOIN info_alumno ia ON a.no_control = ia.no_control
         group by Carga_idCarga";

    $consulta = $pdo->prepare($sql);
    $consulta->execute();

    return $consulta->fetchAll();
}

/**
 * Cuenta aprobados por sexo, oportunidad.
 */
function contarAprobados(PDO $pdo, $sexoLista, $oportunidad): array {

    $sql = "SELECT 
                la.Carga_idCarga,
                la.idLista_alumno,
                MIN(e.promedio) as prom_min
         FROM evaluacion e
            INNER JOIN lista_alumnos la
                ON e.Lista_alumnos_idLista_alumno = la.idLista_alumno
            INNER JOIN alumno a ON la.Alumno_idAlumno = a.idAlumno
            INNER JOIN info_alumno ia ON a.no_control = ia.no_control
         WHERE e.oportunidad = {$oportunidad}
           AND sexo IN (" . convertirLista($sexoLista) . ")
        GROUP BY la.Carga_idCarga,la.idLista_alumno
         HAVING prom_min >=70";
    $consulta = $pdo->prepare($sql);

    $consulta->execute();

    return $consulta->fetchAll();
}

/**
 * Calcula un porcentaje evitando divisiones entre cero.
 */
function calcularPorcentaje(int $parte, int $total): float {
    if ($total <= 0) {
        return 0.0;
    }
    return ($parte / $total) * 100;
}

/**
 * Formatea enteros del reporte.
 */
function formatearNumero($numero): string {
    return (string) (int) $numero;
}

/**
 * Formatea porcentajes redondeados.
 */
function formatearPorcentaje($numero): string {
    return (string) round((float) $numero) . '%';
}

/**
 * Convierte una lista a text
 * @param type $lista
 * @return type
 */
function convertirLista($lista) {
    return "'" . implode("', '", $lista) . "'";
}
//-----------------------------------------------------------------------------

function completarReporte($pdo): array {
    $reporte = array();
//Llenar datos de materia
    $lista_materias = obtenerMaterias($pdo);
    foreach ($lista_materias as $materia) {
        $id = $materia['idCarga'];
        $reporte[$id]['idCarga'] = $materia['idCarga'];
        $reporte[$id]['asignatura'] = $materia['asignatura'];
        $reporte[$id]['semestre'] = $materia['semestre'];
        $reporte[$id]['grupo'] = $materia['grupo'];
        $reporte[$id]['carrera'] = $materia['carrera'];
        $reporte[$id]['docente'] = $materia['docente'];

        $reporte[$id]['unidades'] = 0;
        //Inicializar conteos
        $reporte[$id]['poH'] = 0;
        $reporte[$id]['poM'] = 0;
        $reporte[$id]['soH'] = 0;
        $reporte[$id]['soM'] = 0;
        $reporte[$id]['total'] = 0;
        $reporte[$id]['totalM'] = 0;
        $reporte[$id]['totalH'] = 0;
        $reporte[$id]['porAcredH'] = 0;
        $reporte[$id]['porAcredM'] = 0;
        $reporte[$id]['noH'] = 0;
        $reporte[$id]['noM'] = 0;
        $reporte[$id]['porNoH'] = 0;
        $reporte[$id]['porNoM'] = 0;
    }

//Llenar datos de unidades
    $lista_unidades = obtenerUltimaUnidadRegistrada($pdo);
    foreach ($lista_unidades as $parcial) {
        $id = $parcial['Carga_idCarga'];
        $reporte[$id]['unidades'] = $parcial['ultima_unidad'];
    }

//Llenar total de mujeres y hombre
    $lista_sexos = contarInscritosPorSexo($pdo);
    foreach ($lista_sexos as $sexos) {
        $id = $sexos['Carga_idCarga'];
        $reporte[$id]['total'] = $sexos['total'];
        $reporte[$id]['totalM'] = $sexos['mujeres'];
        $reporte[$id]['totalH'] = $sexos['hombres'];
    }
    
    $sexoHombre = array('H', 'M');
    $sexoMujeres = array('F');
//Llenar aprobados PO Hombres
    $lista_aprobados_Hombre_PO = contarAprobados($pdo, $sexoHombre, 1);
    foreach ($lista_aprobados_Hombre_PO as $aprobado) {
        $id = $aprobado['Carga_idCarga'];
        $reporte[$id]['poH']++;
    }
//Llenar aprobados PO Mujeres
    $lista_aprobados_Mujer_PO = contarAprobados($pdo, $sexoMujeres, 1);
    foreach ($lista_aprobados_Mujer_PO as $aprobado) {
        $id = $aprobado['Carga_idCarga'];
        $reporte[$id]['poM']++;
    }

//Llenar aprobados SO Hombres
    $lista_aprobados_Hombre_SO = contarAprobados($pdo, $sexoHombre, 2);
    foreach ($lista_aprobados_Hombre_SO as $aprobado) {
        $id = $aprobado['Carga_idCarga'];
        $reporte[$id]['soH']++;
    }
//Llenar aprobados SO Mujeres
    $lista_aprobados_Mujer_SO = contarAprobados($pdo, $sexoMujeres, 2);
    foreach ($lista_aprobados_Mujer_SO as $aprobado) {
        $id = $aprobado['Carga_idCarga'];
        $reporte[$id]['soM']++;
    }

    //Calcular porcentajes
    foreach ($lista_materias as $materia) {
        $id = $materia['idCarga'];
        if ($reporte[$id]['totalH'] > 0) {
            $reporte[$id]['porAcredH'] = ($reporte[$id]['poH'] + $reporte[$id]['soH']) / $reporte[$id]['totalH'] * 100;
        }
        if ($reporte[$id]['totalM'] > 0) {
            $reporte[$id]['porAcredM'] = ($reporte[$id]['poM'] + $reporte[$id]['soM']) / $reporte[$id]['totalM'] * 100;
        }
        $reporte[$id]['noH'] = $reporte[$id]['totalH'] - $reporte[$id]['poH'] - $reporte[$id]['soH'];
        $reporte[$id]['noM'] = $reporte[$id]['totalM'] - $reporte[$id]['poM'] - $reporte[$id]['soM'];

        //Porcentajes no acreeditados
        $reporte[$id]['porNoM'] = 100 - $reporte[$id]['porAcredM'];

        $reporte[$id]['porNoH'] = 100 - $reporte[$id]['porAcredH'];
    }
    return $reporte;
}
