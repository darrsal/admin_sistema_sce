<?php
require_once __DIR__ . '/funciones.php';
$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Administración de cuentas de docentes</title>

    <!-- Bootstrap 4.6.2, jQuery y dependencias desde CDN. Requiere conexión a Internet. -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">

    <style>
        body { background: #f4f6f9; }
        .navbar-brand { font-weight: 600; }
        .card { border: 0; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .table thead th { border-top: 0; white-space: nowrap; }
        .page-title { font-weight: 600; }
        .estado-sin { color: #856404; background: #fff3cd; }
        .estado-con { color: #155724; background: #d4edda; }
        .acciones { white-space: nowrap; }
        .loading { opacity: .55; pointer-events: none; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-user-cog mr-2"></i>Administración de docentes
        </a>
    </div>
</nav>

<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h3 class="page-title mb-1">Cuentas de docentes</h3>
            <p class="text-muted mb-0">Consulta y administra las cuentas de acceso.</p>
        </div>
        <button type="button" class="btn btn-outline-secondary mt-2 mt-md-0" id="btnRecargar">
            <i class="fas fa-sync-alt mr-1"></i> Actualizar
        </button>
    </div>

    <div id="alertas"></div>

    <div class="row mb-3">
        <div class="col-sm-6 col-lg-3 mb-2">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted small">Docentes registrados</div>
                    <div class="h3 mb-0" id="totalDocentes">—</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-2">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted small">Con cuenta</div>
                    <div class="h3 text-success mb-0" id="totalConCuenta">—</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-2">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted small">Sin cuenta</div>
                    <div class="h3 text-warning mb-0" id="totalSinCuenta">—</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white">
            <div class="form-row align-items-center">
                <div class="col-md-7 mb-2 mb-md-0">
                    <strong><i class="fas fa-list mr-2 text-secondary"></i>Listado de docentes</strong>
                </div>
                <div class="col-md-5">
                    <input type="search" class="form-control" id="buscar"
                           placeholder="Buscar por nombre, ID o alias...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                <tr>
                    <th>ID Docente</th>
                    <th>Nombre del docente</th>
                    <th>Alias</th>
                    <th class="text-center">Estado</th>
                    <th class="text-right">Opciones</th>
                </tr>
                </thead>
                <tbody id="tablaDocentes">
                <tr><td colspan="5" class="text-center text-muted py-4">
                    <i class="fas fa-spinner fa-spin mr-2"></i>Cargando docentes...
                </td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white text-muted small" id="resumenListado"></div>
    </div>
</main>

<!-- Modal: crear cuenta -->
<div class="modal fade" id="modalCrear" tabindex="-1" role="dialog"
     aria-labelledby="tituloCrear" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formCrear">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloCrear">
                        <i class="fas fa-user-plus mr-2"></i>Crear cuenta de docente
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="idDocente" id="crearIdDocente">
                    <div class="form-group">
                        <label>Docente</label>
                        <input type="text" class="form-control" id="crearNombreDocente" disabled>
                    </div>
                    <div class="form-group">
                        <label for="crearAlias">Alias</label>
                        <input type="text" class="form-control" id="crearAlias"
                               name="alias" maxlength="30" required>
                    </div>
                    <div class="form-group mb-0">
                        <label for="crearContrasena">Contraseña</label>
                        <input type="password" class="form-control" id="crearContrasena"
                               name="contrasena" required autocomplete="new-password">
                    </div>
                    <small class="form-text text-muted mt-2">
                        La cuenta se asociará al docente seleccionado.
                    </small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnGuardarCuenta">
                        <i class="fas fa-save mr-1"></i>Guardar cuenta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: cambiar contraseña -->
<div class="modal fade" id="modalContrasena" tabindex="-1" role="dialog"
     aria-labelledby="tituloContrasena" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formContrasena">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloContrasena">
                        <i class="fas fa-key mr-2"></i>Cambiar contraseña
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="idusuario" id="cambiarIdUsuario">
                    <div class="form-group">
                        <label>Docente</label>
                        <input type="text" class="form-control" id="cambiarNombreDocente" disabled>
                    </div>
                    <div class="form-group">
                        <label>Alias</label>
                        <input type="text" class="form-control" id="cambiarAlias" disabled>
                    </div>
                    <div class="form-group mb-0">
                        <label for="cambiarContrasena">Nueva contraseña</label>
                        <input type="password" class="form-control" id="cambiarContrasena"
                               name="contrasena" required autocomplete="new-password">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnGuardarContrasena">
                        <i class="fas fa-save mr-1"></i>Actualizar contraseña
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: cambiar alias -->
<div class="modal fade" id="modalAlias" tabindex="-1" role="dialog" aria-labelledby="tituloAlias" aria-hidden="true">
  <div class="modal-dialog" role="document"><div class="modal-content">
    <form id="formAlias">
      <div class="modal-header">
        <h5 class="modal-title" id="tituloAlias"><i class="fas fa-user-edit mr-2"></i>Cambiar alias de usuario</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="idusuario" id="aliasIdUsuario">
        <div class="form-group"><label>Docente</label><input type="text" class="form-control" id="aliasNombreDocente" disabled></div>
        <div class="form-group mb-0"><label for="nuevoAlias">Nuevo alias</label><input type="text" class="form-control" id="nuevoAlias" name="alias" maxlength="30" required></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary" id="btnGuardarAlias"><i class="fas fa-save mr-1"></i>Guardar alias</button>
      </div>
    </form>
  </div></div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function ($) {
    'use strict';

    var csrfToken = <?php echo json_encode($csrf); ?>;
    var docentes = [];

    function mostrarAlerta(tipo, mensaje) {
        var html = $('<div>', {
            'class': 'alert alert-' + tipo + ' alert-dismissible fade show',
            role: 'alert'
        });
        html.text(mensaje);
        html.append(
            $('<button>', {
                type: 'button',
                'class': 'close',
                'data-dismiss': 'alert',
                'aria-label': 'Cerrar'
            }).append($('<span>').html('&times;'))
        );
        $('#alertas').empty().append(html);
        window.scrollTo(0, 0);
    }

    function cargarDocentes() {
        $('#tablaDocentes').addClass('loading');

        $.ajax({
            url: 'api_listar.php',
            method: 'GET',
            dataType: 'json',
            cache: false
        }).done(function (respuesta) {
            if (!respuesta.success) {
                mostrarAlerta('danger', respuesta.message || 'No fue posible cargar el listado.');
                return;
            }

            docentes = respuesta.data || [];
            renderizarTabla();
        }).fail(function () {
            mostrarAlerta('danger', 'Error de comunicación al consultar los docentes.');
            $('#tablaDocentes').html(
                '<tr><td colspan="5" class="text-center text-danger py-4">No fue posible cargar los datos.</td></tr>'
            );
        }).always(function () {
            $('#tablaDocentes').removeClass('loading');
        });
    }

    function renderizarTabla() {
        var filtro = $.trim($('#buscar').val()).toLowerCase();
        var filtrados = docentes.filter(function (d) {
            var texto = [
                d.idDocente,
                d.nombre,
                d.alias || '',
                d.idusuario || ''
            ].join(' ').toLowerCase();

            return texto.indexOf(filtro) !== -1;
        });

        var conCuenta = docentes.filter(function (d) {
            return d.idusuario !== null;
        }).length;

        $('#totalDocentes').text(docentes.length);
        $('#totalConCuenta').text(conCuenta);
        $('#totalSinCuenta').text(docentes.length - conCuenta);
        $('#resumenListado').text('Mostrando ' + filtrados.length + ' de ' + docentes.length + ' docentes.');

        var $tbody = $('#tablaDocentes').empty();

        if (!filtrados.length) {
            $('<tr>').append(
                $('<td>', {
                    colspan: 5,
                    'class': 'text-center text-muted py-4',
                    text: docentes.length ? 'No hay resultados para la búsqueda.' : 'No hay docentes registrados.'
                })
            ).appendTo($tbody);
            return;
        }

        $.each(filtrados, function (i, d) {
            var tieneCuenta = d.idusuario !== null;
            var $tr = $('<tr>');

            $('<td>').text(d.idDocente).appendTo($tr);
            $('<td>').text(d.nombre).appendTo($tr);
            $('<td>').text(tieneCuenta ? d.alias : 'Sin usuario').appendTo($tr);

            $('<td>', {'class': 'text-center'}).append(
                $('<span>', {
                    'class': 'badge ' + (tieneCuenta ? 'estado-con' : 'estado-sin'),
                    text: tieneCuenta ? 'Con cuenta' : 'Pendiente'
                })
            ).appendTo($tr);

            var $acciones = $('<td>', {'class': 'text-right acciones'});

            if (tieneCuenta) {
                $('<button>', {
                    type: 'button',
                    'class': 'btn btn-sm btn-outline-primary btn-cambiar mr-1 mb-1',
                    'data-id': d.idusuario,
                    'data-nombre': d.nombre,
                    'data-alias': d.alias
                }).append($('<i>', {'class': 'fas fa-key mr-1'}))
                  .append(document.createTextNode('Cambiar contraseña'))
                  .appendTo($acciones);

                $('<button>', {
                    type: 'button',
                    'class': 'btn btn-sm btn-outline-info btn-alias mb-1',
                    'data-id': d.idusuario,
                    'data-nombre': d.nombre,
                    'data-alias': d.alias
                }).append($('<i>', {'class': 'fas fa-user-edit mr-1'}))
                  .append(document.createTextNode('Cambiar alias'))
                  .appendTo($acciones);
            } else {
                $('<button>', {
                    type: 'button',
                    'class': 'btn btn-sm btn-outline-success btn-agregar',
                    'data-id': d.idDocente,
                    'data-nombre': d.nombre
                }).append($('<i>', {'class': 'fas fa-user-plus mr-1'}))
                  .append(document.createTextNode('Agregar usuario'))
                  .appendTo($acciones);
            }

            $acciones.appendTo($tr);
            $tbody.append($tr);
        });
    }

    $(document).on('click', '.btn-agregar', function () {
        $('#crearIdDocente').val($(this).data('id'));
        $('#crearNombreDocente').val($(this).data('nombre'));
        $('#formCrear')[0].reset();
        $('#crearIdDocente').val($(this).data('id'));
        $('#crearNombreDocente').val($(this).data('nombre'));
        $('#modalCrear').modal('show');
    });

    $(document).on('click', '.btn-cambiar', function () {
        $('#formContrasena')[0].reset();
        $('#cambiarIdUsuario').val($(this).data('id'));
        $('#cambiarNombreDocente').val($(this).data('nombre'));
        $('#cambiarAlias').val($(this).data('alias'));
        $('#modalContrasena').modal('show');
    });

    $('#formCrear').on('submit', function (e) {
        e.preventDefault();

        var $boton = $('#btnGuardarCuenta').prop('disabled', true);

        $.ajax({
            url: 'api_crear_cuenta.php',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            headers: {'X-CSRF-Token': csrfToken}
        }).done(function (respuesta) {
            $('#modalCrear').modal('hide');
            mostrarAlerta('success', respuesta.message);
            $('#formCrear')[0].reset();
            cargarDocentes();
        }).fail(function (xhr) {
            var respuesta = xhr.responseJSON;
            mostrarAlerta('danger', respuesta && respuesta.message
                ? respuesta.message : 'No fue posible crear la cuenta.');
        }).always(function () {
            $boton.prop('disabled', false);
        });
    });

    $('#formContrasena').on('submit', function (e) {
        e.preventDefault();

        var $boton = $('#btnGuardarContrasena').prop('disabled', true);

        $.ajax({
            url: 'api_cambiar_contrasena.php',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            headers: {'X-CSRF-Token': csrfToken}
        }).done(function (respuesta) {
            $('#modalContrasena').modal('hide');
            mostrarAlerta('success', respuesta.message);
            $('#formContrasena')[0].reset();
        }).fail(function (xhr) {
            var respuesta = xhr.responseJSON;
            mostrarAlerta('danger', respuesta && respuesta.message
                ? respuesta.message : 'No fue posible actualizar la contraseña.');
        }).always(function () {
            $boton.prop('disabled', false);
        });
    });

    $(document).on('click', '.btn-alias', function () {
        $('#formAlias')[0].reset();
        $('#aliasIdUsuario').val($(this).data('id'));
        $('#aliasNombreDocente').val($(this).data('nombre'));
        $('#nuevoAlias').val($(this).data('alias'));
        $('#modalAlias').modal('show');
    });

    $('#formAlias').on('submit', function (e) {
        e.preventDefault();
        var $boton = $('#btnGuardarAlias').prop('disabled', true);

        $.ajax({
            url: 'api_cambiar_alias.php',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            headers: {'X-CSRF-Token': csrfToken}
        }).done(function (respuesta) {
            $('#modalAlias').modal('hide');
            mostrarAlerta('success', respuesta.message);
            $('#formAlias')[0].reset();
            cargarDocentes();
        }).fail(function (xhr) {
            var respuesta = xhr.responseJSON;
            mostrarAlerta('danger', respuesta && respuesta.message
                ? respuesta.message : 'No fue posible actualizar el alias.');
        }).always(function () {
            $boton.prop('disabled', false);
        });
    });

    $('#buscar').on('input', renderizarTabla);
    $('#btnRecargar').on('click', cargarDocentes);

    cargarDocentes();

})(jQuery);
</script>
</body>
</html>
