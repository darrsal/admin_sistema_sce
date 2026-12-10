<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $id = isset($_POST['id']) ? $_POST['id'] : '';
    $apertura = isset($_POST['fecha_apertura']) ? trim($_POST['fecha_apertura']) : '';
    $clausura = isset($_POST['fecha_clausura']) ? trim($_POST['fecha_clausura']) : '';
    $oportunidad = isset($_POST['oportunidad']) ? $_POST['oportunidad'] : '';

    if (!entero_en_rango($id, 1, PHP_INT_MAX)) {
        flash('danger', 'El identificador de configuración no es válido.');
        redirigir('configuracion.php');
    }
    if (!fecha_valida($apertura) || !fecha_valida($clausura)) {
        flash('danger', 'Seleccione fechas válidas.');
        redirigir('configuracion.php');
    }
    if ($apertura > $clausura) {
        flash('danger', 'La fecha de apertura no puede ser posterior a la fecha de clausura.');
        redirigir('configuracion.php');
    }
    if (!entero_en_rango($oportunidad, 1, 3)) {
        flash('danger', 'La oportunidad debe ser 1, 2 o 3.');
        redirigir('configuracion.php');
    }

    $stmt = $pdo->prepare(
        'UPDATE configuracion_parciales
         SET fecha_apertura = :apertura,
             fecha_clausura = :clausura,
             oportunidad = :oportunidad
         WHERE id = :id'
    );
    $stmt->execute(array(
        ':apertura' => $apertura,
        ':clausura' => $clausura,
        ':oportunidad' => (int) $oportunidad,
        ':id' => (int) $id
    ));

    flash('success', 'La configuración se actualizó correctamente.');
    redirigir('configuracion.php');
}

$stmt = $pdo->query(
    'SELECT id, parcial, fecha_apertura, fecha_clausura, oportunidad
     FROM configuracion_parciales
     ORDER BY parcial, oportunidad'
);
$configuraciones = $stmt->fetchAll();

require_once __DIR__ . '/header.php';
?>
<section class="panel">
    <h2>Configuración de parciales</h2>
    <p class="muted">Los registros existentes se consultan y modifican; desde este módulo no se agregan ni eliminan configuraciones.</p>
    <?php if (!$configuraciones): ?>
        <p>No hay configuraciones registradas.</p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Parcial</th>
                    <th>Oportunidad</th>
                    <th>Fecha de apertura</th>
                    <th>Fecha de clausura</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($configuraciones as $fila): ?>
                <tr>
                    <form method="post" action="configuracion.php">
                        <td>
                            <?php echo h($fila['parcial']); ?>
                            <input type="hidden" name="id" value="<?php echo h($fila['id']); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>">
                        </td>
                        <td>
                            <select name="oportunidad" required>
                                <?php for ($i = 1; $i <= 3; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo ((int) $fila['oportunidad'] === $i) ? 'selected' : ''; ?>><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </td>
                        <td><input type="date" name="fecha_apertura" value="<?php echo h($fila['fecha_apertura']); ?>" required></td>
                        <td><input type="date" name="fecha_clausura" value="<?php echo h($fila['fecha_clausura']); ?>" required></td>
                        <td><button type="submit">Guardar</button></td>
                    </form>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/footer.php'; ?>
