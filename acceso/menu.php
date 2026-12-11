<?php
require_once __DIR__ . '/../ini/params.php'; // protegido: requiere sesión

$usuario = usuario_actual();
$csrf = csrf_token_acceso();
$sistemas = json_decode(DB_PERMITIDAS, true);

// Módulos. Ajuste las rutas si su estructura es distinta.
$modulos = array(
    array('Alumnos', 'Cuentas de alumnos', '../modulo_cuentas_alumnos/index.php', 'btn-primary'),
    array('Docentes', 'Cuentas de docentes', '../modulo_cuentas_docentes/index.php', 'btn-primary'),
    array('Parciales', 'Configuración y parciales extra', '../modulo_parciales/index.php', 'btn-primary'),
    array('Cargas', 'Gestión de cargas y grupos', '../modulo_gestion_grupos/index.php', 'btn-primary'),
    array('Reporte de seguimiento', 'Acreditación por materia', '../reporte_seguimiento/reporteSeguimiento.php', 'btn-primary'),
);

function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Menú principal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body { background: #f4f6f9; }
        .card { border: 0; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .menu-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.12); }
    </style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <span class="navbar-brand mb-0">Panel de administración</span>
    <div class="text-light">
        <span class="mr-3"><?php echo e($usuario['nombre_completo']); ?> (<?php echo e($usuario['alias']); ?>)</span>
        <button type="button" class="btn btn-sm btn-outline-light" id="btnSalir">Cerrar sesión</button>
    </div>
</nav>

<main class="container py-4">
    <div id="alertas"></div>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Cambiar sistema</h5>
            <p class="text-muted mb-2">Sistema activo: <span class="badge badge-info" id="sistemaActivo"><?php echo e(DB_NAME); ?></span></p>
            <form class="form-inline" id="formSistema">
                <label class="sr-only" for="selSistema">Sistema</label>
                <select class="form-control mr-2 mb-2 mb-sm-0" id="selSistema" name="db">
                    <?php foreach ($sistemas as $s): ?>
                        <option value="<?php echo e($s); ?>" <?php echo $s === DB_NAME ? 'selected' : ''; ?>><?php echo e($s); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-secondary" id="btnSistema">Aplicar</button>
            </form>
        </div>
    </div>

    <div class="row">
        <?php foreach ($modulos as $m): ?>
            <div class="col-md-6 col-lg-4 mb-3">
                <div class="card menu-card h-100">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo e($m[0]); ?></h5>
                        <p class="card-text text-muted"><?php echo e($m[1]); ?></p>
                        <a class="btn <?php echo e($m[3]); ?> mt-auto" href="<?php echo e($m[2]); ?>">Abrir</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(function () {
    var csrf = <?php echo json_encode($csrf); ?>;

    function alerta(tipo, msg) {
        $('#alertas').empty().append(
            $('<div class="alert alert-dismissible fade show"></div>').addClass('alert-' + tipo).text(msg)
                .append('<button type="button" class="close" data-dismiss="alert">&times;</button>')
        );
    }

    $(document).ajaxError(function (ev, xhr) {
        if (xhr.status === 401) { window.location.href = 'index.php'; }
    });

    $('#formSistema').on('submit', function (e) {
        e.preventDefault();
        var $b = $('#btnSistema').prop('disabled', true);
        $.ajax({
            url: 'api_sistema.php', method: 'POST', dataType: 'json',
            data: $(this).serialize(), headers: {'X-CSRF-Token': csrf}
        }).done(function (r) {
            $('#sistemaActivo').text(r.data.db);
            alerta('success', r.message);
        }).fail(function (xhr) {
            var r = xhr.responseJSON;
            alerta('danger', r && r.message ? r.message : 'No fue posible cambiar el sistema.');
        }).always(function () { $b.prop('disabled', false); });
    });

    $('#btnSalir').on('click', function () {
        $.ajax({
            url: 'api_logout.php', method: 'POST', dataType: 'json', headers: {'X-CSRF-Token': csrf}
        }).always(function () { window.location.href = 'index.php'; });
    });
});
</script>
</body>
</html>
