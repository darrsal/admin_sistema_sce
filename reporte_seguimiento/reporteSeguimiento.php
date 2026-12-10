<?php
declare(strict_types=1);

$mensajeError = '';

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/consultas/reporteConsultas.php';

$reporte = completarReporte($pdo);
$carreras = obtenerCarreras($pdo);
$docentes = obtenerDocentes($pdo);
$totales = [
    'totalH' => 0,
    'totalM' => 0,
    'poH' => 0,
    'poM' => 0,
    'soH' => 0,
    'soM' => 0,
    'noH' => 0,
    'noM' => 0,
    'totalPorAcredH' => 0,
    'totalPorAcredM' => 0,
    'totalPorNoH' => 0,
    'totalPorNoM' => 0
];

function escapar($valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reporte de Seguimiento</title>
        <link rel="stylesheet" href="assets/css/estilos.css">
    </head>
    <body>
        <main class="contenedor">
            <header class="encabezado">
                <h1>Reporte de Seguimiento</h1>
            </header>

            <?php if ($mensajeError !== ''): ?>
                <p class="mensaje-error"><?= escapar($mensajeError) ?></p>
            <?php elseif ($reporte === []): ?>
                <p class="mensaje-vacio">No hay datos disponibles para generar el reporte.</p>
            <?php else: ?>
                <section class="panel-filtros" aria-label="Filtros del reporte">
                    <div class="barra-filtros">
                        <label>
                            Buscar
                            <input type="search" id="filtroBusqueda" placeholder="Materia, docente, grupo o carrera">
                        </label>

                        <label>
                            Carrera
                            <select id="filtroCarrera">
                                <option value="">Todas</option>
                                <?php foreach ($carreras as $carrera): ?>
                                    <option value="<?= escapar($carrera['carrera']) ?>"><?= escapar($carrera['carrera']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <label>
                            Docente
                            <select id="filtroDocente">
                                <option value="">Todos</option>
                                <?php foreach ($docentes as $docente): ?>
                                    <option value="<?= escapar($docente['nombre']) ?>"><?= escapar($docente['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>



                        <div class="acciones-filtros">
                            <button type="button" id="btnLimpiar" class="boton-secundario">Limpiar</button>
                            <button type="button" id="btnImprimir" class="boton-primario">Imprimir</button>
                        </div>
                    </div>

                    <p class="contador-resultados" id="contadorResultados">
                        Mostrando <?= escapar(count($reporte)) ?> de <?= escapar(count($reporte)) ?> registros
                    </p>
                </section>

                <div class="tabla-scroll">
                    <table class="tabla-reporte">
                        <colgroup>
                            <col class="col-asignatura">
                            <col class="col-docente">
                            <col class="col-corta">
                            <col class="col-corta">
                            <col class="col-corta">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-numero">
                            <col class="col-corta">
                        </colgroup>
                        <thead>
                            <tr>
                                <th rowspan="3">Asignatura</th>
                                <th rowspan="3">Profesor</th>
                                <th rowspan="3">Unidad</th>
                                <th rowspan="3">Semestre</th>
                                <th rowspan="3">Grupo</th>
                                <th colspan="2">A</th>
                                <th colspan="4">B</th>
                                <th colspan="2">C</th>
                                <th colspan="2">D</th>
                                <th colspan="2">E</th>
                                <th rowspan="3">OP</th>
                            </tr>
                            <tr>
                                <th colspan="2">Total</th>
                                <th colspan="2">PO</th>
                                <th colspan="2">SO</th>
                                <th colspan="2">%</th>
                                <th colspan="2">No acreditados</th>
                                <th colspan="2">%</th>
                            </tr>
                            <tr>
                                <th>H</th>
                                <th>M</th>
                                <th>H</th>
                                <th>M</th>
                                <th>H</th>
                                <th>M</th>
                                <th>H</th>
                                <th>M</th>
                                <th>H</th>
                                <th>M</th>
                                <th>H</th>
                                <th>M</th>                          
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reporte as $fila): ?>
                                <tr
                                    data-texto="<?= escapar(strtolower($fila['asignatura'] . ' ' . $fila['docente'] . ' ' . $fila['grupo'] . ' ' . $fila['carrera'])) ?>"
                                    data-carrera="<?= escapar($fila['carrera']) ?>"
                                    data-docente="<?= escapar($fila['docente']) ?>"
                                    data-grupo="<?= escapar($fila['grupo']) ?>"
                                    data-total-h="<?= escapar($fila['totalH']) ?>"
                                    data-total-m="<?= escapar($fila['totalM']) ?>"
                                    data-po-h="<?= escapar($fila['poH']) ?>"
                                    data-po-m="<?= escapar($fila['poM']) ?>"
                                    data-so-h="<?= escapar($fila['soH']) ?>"
                                    data-so-m="<?= escapar($fila['soM']) ?>"
                                    data-no-h="<?= escapar($fila['noH']) ?>"
                                    data-no-m="<?= escapar($fila['noM']) ?>"
                                    >
                                    <td class="asignatura">

                                        <?= strtoupper(escapar($fila['asignatura'])) ?>
                                    </td>
                                    <td class="docente"><?= strtoupper(escapar($fila['docente'])) ?></td>
                                    <td><?= escapar($fila['unidades']) ?></td>
                                    <td><?= escapar($fila['semestre']) ?></td>
                                    <td><?= escapar($fila['grupo']) ?></td>
                                    <td><?= escapar(formatearNumero($fila['totalH'])) ?></td>
                                    <td><?= escapar(formatearNumero($fila['totalM'])) ?></td>
                                    <td><?= escapar(formatearNumero($fila['poH'])) ?></td>
                                    <td><?= escapar(formatearNumero($fila['poM'])) ?></td>
                                    <td><?= escapar(formatearNumero($fila['soH'])) ?></td>
                                    <td><?= escapar(formatearNumero($fila['soM'])) ?></td>
                                    <td><?= escapar(formatearPorcentaje($fila['porAcredH'])) ?></td>
                                    <td><?= escapar(formatearPorcentaje($fila['porAcredM'])) ?></td>
                                    <td><?= escapar(formatearNumero($fila['noH'])) ?></td>
                                    <td><?= escapar(formatearNumero($fila['noM'])) ?></td>
                                    <td><?= escapar(formatearPorcentaje($fila['porNoH'])) ?></td>
                                    <td><?= escapar(formatearPorcentaje($fila['porNoM'])) ?></td>
                                    <td><a type="button" class="boton-secundario" 
                                           href="./reporteCalificacionesCarga.php?idCarga=<?= escapar($fila['idCarga']) ?>" 
                                           target="_blank" rel="noopener noreferrer">Ver</a>
                                    </td>
                                </tr>
                                <?php
//Acumular para totales
                                $totales['totalH'] += $fila['totalH'];
                                $totales['totalM'] += $fila['totalM'];
                                $totales['poH'] += $fila['poH'];
                                $totales['poM'] += $fila['poM'];
                                $totales['soH'] += $fila['soH'];
                                $totales['soM'] += $fila['soM'];
                                $totales['noH'] += $fila['noH'];
                                $totales['noM'] += $fila['noM'];
                                $totales['totalPorAcredH'] += $fila['porAcredH'];
                                $totales['totalPorAcredM'] += $fila['porAcredM'];
                                $totales['totalPorNoH'] += $fila['porNoH'];
                                $totales['totalPorNoM'] += $fila['porNoM'];
                            endforeach;

                            if ($totales['totalH'] > 0 && $totales['totalM'] > 0) {
                                $totales['totalPorAcredH'] = $totales['totalPorAcredH'] / count($reporte);
                                $totales['totalPorAcredM'] = $totales['totalPorAcredM'] / count($reporte);
                                $totales['totalPorNoH'] = $totales['totalPorNoH'] / count($reporte);
                                $totales['totalPorNoM'] = $totales['totalPorNoM'] / count($reporte);
                            }
                            ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td class="asignatura" id="totalEtiqueta">TOTAL</td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td data-total-campo="totalH"><?= escapar(formatearNumero($totales['totalH'])) ?></td>
                                <td data-total-campo="totalM"><?= escapar(formatearNumero($totales['totalM'])) ?></td>
                                <td data-total-campo="poH"><?= escapar(formatearNumero($totales['poH'])) ?></td>
                                <td data-total-campo="poM"><?= escapar(formatearNumero($totales['poM'])) ?></td>
                                <td data-total-campo="soH"><?= escapar(formatearNumero($totales['soH'])) ?></td>
                                <td data-total-campo="soM"><?= escapar(formatearNumero($totales['soM'])) ?></td>
                                <td data-total-campo="porAcredH"><?= escapar(formatearPorcentaje($totales['totalPorAcredH'])) ?></td>
                                <td data-total-campo="porAcredM"><?= escapar(formatearPorcentaje($totales['totalPorAcredM'])) ?></td>
                                <td data-total-campo="noH"><?= escapar(formatearNumero($totales['noH'])) ?></td>
                                <td data-total-campo="noM"><?= escapar(formatearNumero($totales['noM'])) ?></td>
                                <td data-total-campo="porNoH"><?= escapar(formatearPorcentaje($totales['totalPorNoH'])) ?></td>
                                <td data-total-campo="porNoM"><?= escapar(formatearPorcentaje($totales['totalPorNoM'])) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <section class="notas">
                    <p><strong>A</strong> = TOTAL DE ALUMNOS POR MATERIA</p>
                    <p><strong>B</strong> = No. DE ALUMNOS ACREDITADOS</p>
                    <p><strong>C</strong> = % DE ALUMNOS ACREDITADOS</p>
                    <p><strong>D</strong> = No. DE ALUMNOS NO ACREDITADOS</p>
                    <p><strong>E</strong> = % DE ALUMNOS NO ACREDITADOS</p>
                    <p><strong>PO</strong> = Primera oportunidad &nbsp; <strong>SO</strong> = Segunda oportunidad</p>
                    <p><strong>H</strong> = Hombres &nbsp; <strong>M</strong> = Mujeres</p>
                </section>
            <?php endif; ?>
        </main>
        <script src="assets/js/reporte.js?v=5"></script>
    </body>
</html>


