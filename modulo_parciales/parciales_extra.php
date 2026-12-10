<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = isset($_POST['accion']) ? $_POST['accion'] : '';

    if ($accion === 'agregar') {
        $idUsuario = isset($_POST['id_usuario']) ? $_POST['id_usuario'] : '';
        $parcial = isset($_POST['parcial']) ? $_POST['parcial'] : '';
        $oportunidad = isset($_POST['oportunidad']) ? $_POST['oportunidad'] : '';
        $fecha = isset($_POST['fecha']) ? trim($_POST['fecha']) : '';

        if (!entero_en_rango($idUsuario, 1, PHP_INT_MAX)) {
            flash('danger', 'Seleccione un docente válido.');
            redirigir('parciales_extra.php');
        }
        if (!entero_en_rango($parcial, 1, 2)) {
            flash('danger', 'El parcial debe ser 1 o 2.');
            redirigir('parciales_extra.php');
        }
        if (!entero_en_rango($oportunidad, 1, 3)) {
            flash('danger', 'La oportunidad debe ser 1, 2 o 3.');
            redirigir('parciales_extra.php');
        }
        if (!fecha_valida($fecha)) {
            flash('danger', 'Seleccione una fecha válida.');
            redirigir('parciales_extra.php');
        }

        // Verificar que el identificador corresponde a un docente.
        $verificar = $pdo->prepare('SELECT COUNT(*) FROM docente WHERE usuario_idusuario = :id_usuario');
        $verificar->execute(array(':id_usuario' => (int) $idUsuario));
        if ((int) $verificar->fetchColumn() === 0) {
            flash('danger', 'El docente seleccionado no existe.');
            redirigir('parciales_extra.php');
        }

        // id_usuario es la clave primaria: un docente solo puede tener un registro.
        $existe = $pdo->prepare('SELECT COUNT(*) FROM parcial_extra WHERE id_usuario = :id_usuario');
        $existe->execute(array(':id_usuario' => (int) $idUsuario));
        if ((int) $existe->fetchColumn() > 0) {
            flash('danger', 'Ese docente ya tiene un parcial extra registrado. Elimine el registro anterior si necesita reemplazarlo.');
            redirigir('parciales_extra.php');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO parcial_extra (id_usuario, parcial, oportunidad, fecha)
             VALUES (:id_usuario, :parcial, :oportunidad, :fecha)'
        );
        $stmt->execute(array(
            ':id_usuario' => (int) $idUsuario,
            ':parcial' => (int) $parcial,
            ':oportunidad' => (int) $oportunidad,
            ':fecha' => $fecha
        ));
        flash('success', 'El parcial extra se agregó correctamente.');
        redirigir('parciales_extra.php');
    }

    if ($accion === 'eliminar') {
        $idUsuario = isset($_POST['id_usuario']) ? $_POST['id_usuario'] : '';
        if (!entero_en_rango($idUsuario, 1, PHP_INT_MAX)) {
            flash('danger', 'El identificador del docente no es válido.');
            redirigir('parciales_extra.php');
        }
        $stmt = $pdo->prepare('DELETE FROM parcial_extra WHERE id_usuario = :id_usuario');
        $stmt->execute(array(':id_usuario' => (int) $idUsuario));
        flash($stmt->rowCount() ? 'success' : 'warning',
            $stmt->rowCount() ? 'El registro se eliminó correctamente.' : 'No se encontró el registro que se intentó eliminar.');
        redirigir('parciales_extra.php');
    }

    flash('danger', 'Acción no reconocida.');
    redirigir('parciales_extra.php');
}

$docentes = $pdo->query(
    'SELECT usuario_idusuario AS id_usuario, nombre
     FROM docente
     ORDER BY nombre'
)->fetchAll();

$registros = $pdo->query(
    'SELECT pe.id_usuario, d.nombre AS docente, pe.parcial, pe.oportunidad, pe.fecha
     FROM parcial_extra pe
     INNER JOIN docente d ON d.usuario_idusuario = pe.id_usuario
     ORDER BY pe.fecha DESC, d.nombre'
)->fetchAll();

require_once __DIR__ . '/header.php';
?>
<section class="panel">
    <h2>Agregar parcial extra</h2>
    <?php if (!$docentes): ?>
        <p>No hay docentes disponibles en la tabla docente.</p>
    <?php else: ?>
    <form method="post" action="parciales_extra.php">
        <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>">
        <input type="hidden" name="accion" value="agregar">

        <label for="id_usuario">Docente</label>
        <select id="id_usuario" name="id_usuario" required>
            <option value="">Seleccione un docente</option>
            <?php foreach ($docentes as $docente): ?>
                <option value="<?php echo h($docente['id_usuario']); ?>"><?php echo h($docente['nombre']); ?></option>
            <?php endforeach; ?>
        </select>

        <label for="parcial">Parcial</label>
        <select id="parcial" name="parcial" required>
            <option value="">Seleccione</option>
            <option value="1">Parcial 1</option>
            <option value="2">Parcial 2</option>
        </select>

        <label for="oportunidad">Oportunidad</label>
        <select id="oportunidad" name="oportunidad" required>
            <option value="">Seleccione</option>
            <option value="1">Oportunidad 1</option>
            <option value="2">Oportunidad 2</option>
            <option value="3">Oportunidad 3</option>
        </select>

        <label for="fecha">Fecha del parcial extra</label>
        <input id="fecha" type="date" name="fecha" required>

        <p><button type="submit">Agregar registro</button></p>
    </form>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Listado de parciales extra</h2>
    <?php if (!$registros): ?>
        <p>No hay parciales extra registrados.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Docente</th>
                <th>Parcial</th>
                <th>Oportunidad</th>
                <th>Fecha</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($registros as $fila): ?>
            <tr>
                <td><?php echo h($fila['docente']); ?></td>
                <td><?php echo h($fila['parcial']); ?></td>
                <td><?php echo h($fila['oportunidad']); ?></td>
                <td><?php echo h($fila['fecha']); ?></td>
                <td class="actions">
                    <form class="inline-form" method="post" action="parciales_extra.php"
                          onsubmit="return confirm('¿Está seguro de eliminar el parcial extra de este docente?');">
                        <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="id_usuario" value="<?php echo h($fila['id_usuario']); ?>">
                        <button class="button-danger" type="submit">Eliminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/footer.php'; ?>
