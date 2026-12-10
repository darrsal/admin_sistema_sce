<?php
require_once __DIR__ . '/funciones.php';
$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Administración de cuentas de alumnos</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body { background: #f4f6f9; }
        .card { border: 0; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .table thead th { border-top: 0; white-space: nowrap; }
        .acciones { white-space: nowrap; }
        .loading { opacity: .55; pointer-events: none; }
        .estado-sin { color: #856404; background: #fff3cd; }
        .estado-con { color: #155724; background: #d4edda; }
    </style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container"><a class="navbar-brand" href="index.php">Administración de alumnos</a></div>
</nav>

<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h3 class="mb-1">Cuentas de alumnos</h3>
            <p class="text-muted mb-0">Consulta y administra las cuentas de acceso.</p>
        </div>
        <button type="button" class="btn btn-outline-secondary mt-2 mt-md-0" id="btnRecargar">Actualizar</button>
    </div>

    <div id="alertas"></div>

    <div class="card">
        <div class="card-header bg-white">
            <div class="form-row align-items-center">
                <div class="col-md-5 mb-2 mb-md-0"><strong>Buscar alumno</strong></div>
                <div class="col-md-7">
                    <input type="search" class="form-control" id="buscar" autocomplete="off"
                           placeholder="Escriba nombre o no. control (mín. 4 caracteres)...">
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                <tr>
                    <th>ID Alumno</th>
                    <th>No. control</th>
                    <th>Nombre del alumno</th>
                    <th>Alias</th>
                    <th class="text-center">Estado</th>
                    <th class="text-right">Opciones</th>
                </tr>
                </thead>
                <tbody id="tabla">
                <tr><td colspan="6" class="text-center text-muted py-4">Escriba en el buscador para mostrar alumnos.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white text-muted small" id="resumen"></div>
    </div>
</main>

<!-- Modal: crear cuenta -->
<div class="modal fade" id="modalCrear" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <form id="formCrear" autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title">Crear cuenta de alumno</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="idAlumno" id="crearIdAlumno">
                <div class="form-group"><label>Alumno</label>
                    <input type="text" class="form-control" id="crearNombre" disabled></div>
                <div class="form-group"><label for="crearAlias">Alias</label>
                    <input type="text" class="form-control" id="crearAlias" name="alias" maxlength="30" required></div>
                <div class="form-group mb-0"><label for="crearContrasena">Contraseña</label>
                    <input type="password" class="form-control" id="crearContrasena" name="contrasena" required autocomplete="new-password"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardarCuenta">Guardar cuenta</button>
            </div>
        </form>
    </div></div>
</div>

<!-- Modal: cambiar contraseña -->
<div class="modal fade" id="modalContrasena" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <form id="formContrasena" autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title">Cambiar contraseña</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="idusuario" id="cambiarIdUsuario">
                <div class="form-group"><label>Alumno</label>
                    <input type="text" class="form-control" id="cambiarNombre" disabled></div>
                <div class="form-group"><label>Alias</label>
                    <input type="text" class="form-control" id="cambiarAlias" disabled></div>
                <div class="form-group mb-0"><label for="cambiarContrasena">Nueva contraseña</label>
                    <input type="password" class="form-control" id="cambiarContrasena" name="contrasena" required autocomplete="new-password"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardarContrasena">Actualizar contraseña</button>
            </div>
        </form>
    </div></div>
</div>

<!-- Modal: cambiar alias -->
<div class="modal fade" id="modalAlias" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <form id="formAlias" autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title">Cambiar alias</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="idusuario" id="aliasIdUsuario">
                <div class="form-group"><label>Alumno</label>
                    <input type="text" class="form-control" id="aliasNombre" disabled></div>
                <div class="form-group mb-0"><label for="nuevoAlias">Nuevo alias</label>
                    <input type="text" class="form-control" id="nuevoAlias" name="alias" maxlength="30" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardarAlias">Guardar alias</button>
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
    var peticion = 0;      // descarta respuestas atrasadas
    var temporizador = null;

    function mostrarAlerta(tipo, mensaje) {
        var $a = $('<div>', {'class': 'alert alert-' + tipo + ' alert-dismissible fade show', role: 'alert'}).text(mensaje);
        $a.append($('<button>', {type: 'button', 'class': 'close', 'data-dismiss': 'alert', 'aria-label': 'Cerrar'})
            .append($('<span>').html('&times;')));
        $('#alertas').empty().append($a);
        window.scrollTo(0, 0);
    }

    function textoBusqueda() {
        return $.trim($('#buscar').val());
    }

    // Consulta al servidor con el texto actual del buscador.
    // Sin texto suficiente el servidor no devuelve alumnos.
    function cargar() {
        var id = ++peticion;
        $('#tabla').addClass('loading');
        $.ajax({url: 'api_listar.php', method: 'GET', dataType: 'json', cache: false, data: {q: textoBusqueda()}})
            .done(function (r) {
                if (id !== peticion) { return; }
                if (!r.success) { mostrarAlerta('danger', r.message || 'No fue posible realizar la consulta.'); return; }
                pintar(r.data);
            })
            .fail(function () {
                if (id !== peticion) { return; }
                mostrarAlerta('danger', 'Error de comunicación al consultar los alumnos.');
                $('#tabla').html('<tr><td colspan="6" class="text-center text-danger py-4">No fue posible cargar los datos.</td></tr>');
            })
            .always(function () {
                if (id === peticion) { $('#tabla').removeClass('loading'); }
            });
    }

    function filaMensaje(texto) {
        return $('<tr>').append($('<td>', {colspan: 6, 'class': 'text-center text-muted py-4', text: texto}));
    }

    function pintar(d) {
        var $tb = $('#tabla').empty();

        if (!d.buscado) {
            $tb.append(filaMensaje('Escriba al menos ' + d.minBusqueda + ' caracteres en el buscador para mostrar alumnos.'));
            $('#resumen').text('');
            return;
        }
        if (!d.items.length) {
            $tb.append(filaMensaje('No hay alumnos que coincidan con la búsqueda.'));
            $('#resumen').text('0 resultados.');
            return;
        }

        $.each(d.items, function (i, a) {
            var con = a.idusuario !== null;
            var $tr = $('<tr>');
            $('<td>').text(a.idAlumno).appendTo($tr);
            $('<td>').text(a.no_control).appendTo($tr);
            $('<td>').text(a.nombre_completo).appendTo($tr);
            $('<td>').text(con ? a.alias : 'Sin usuario').appendTo($tr);
            $('<td>', {'class': 'text-center'}).append(
                $('<span>', {'class': 'badge ' + (con ? 'estado-con' : 'estado-sin'), text: con ? 'Con cuenta' : 'Pendiente'})
            ).appendTo($tr);

            var $ac = $('<td>', {'class': 'text-right acciones'});
            if (con) {
                $('<button>', {type: 'button', 'class': 'btn btn-sm btn-outline-primary btn-cambiar mr-1', text: 'Cambiar contraseña'})
                    .data({id: a.idusuario, nombre: a.nombre_completo, alias: a.alias}).appendTo($ac);
                $('<button>', {type: 'button', 'class': 'btn btn-sm btn-outline-info btn-alias', text: 'Cambiar alias'})
                    .data({id: a.idusuario, nombre: a.nombre_completo, alias: a.alias}).appendTo($ac);
            } else {
                $('<button>', {type: 'button', 'class': 'btn btn-sm btn-outline-success btn-agregar', text: 'Agregar usuario'})
                    .data({id: a.idAlumno, nombre: a.nombre_completo}).appendTo($ac);
            }
            $ac.appendTo($tr);
            $tb.append($tr);
        });

        $('#resumen').text(d.truncado
            ? 'Mostrando los primeros ' + d.maxResultados + ' resultados. Refine la búsqueda para acotar la lista.'
            : d.items.length + (d.items.length === 1 ? ' resultado.' : ' resultados.'));
    }

    $(document).on('click', '.btn-agregar', function () {
        var $b = $(this);
        $('#formCrear')[0].reset();
        $('#crearIdAlumno').val($b.data('id'));
        $('#crearNombre').val($b.data('nombre'));
        $('#modalCrear').modal('show');
    });

    $(document).on('click', '.btn-cambiar', function () {
        var $b = $(this);
        $('#formContrasena')[0].reset();
        $('#cambiarIdUsuario').val($b.data('id'));
        $('#cambiarNombre').val($b.data('nombre'));
        $('#cambiarAlias').val($b.data('alias'));
        $('#modalContrasena').modal('show');
    });

    function enviar(url, $form, $boton, $modal, msgError, recargar) {
        $boton.prop('disabled', true);
        $.ajax({url: url, method: 'POST', data: $form.serialize(), dataType: 'json', headers: {'X-CSRF-Token': csrfToken}})
            .done(function (r) {
                $modal.modal('hide');
                mostrarAlerta('success', r.message);
                $form[0].reset();
                if (recargar) { cargar(); }
            })
            .fail(function (xhr) {
                var r = xhr.responseJSON;
                mostrarAlerta('danger', r && r.message ? r.message : msgError);
            })
            .always(function () { $boton.prop('disabled', false); });
    }

    $(document).on('click', '.btn-alias', function () {
        var $b = $(this);
        $('#formAlias')[0].reset();
        $('#aliasIdUsuario').val($b.data('id'));
        $('#aliasNombre').val($b.data('nombre'));
        $('#nuevoAlias').val($b.data('alias'));
        $('#modalAlias').modal('show');
    });

    $('#formAlias').on('submit', function (e) {
        e.preventDefault();
        enviar('api_cambiar_alias.php', $(this), $('#btnGuardarAlias'), $('#modalAlias'), 'No fue posible actualizar el alias.', true);
    });

    $('#formCrear').on('submit', function (e) {
        e.preventDefault();
        enviar('api_crear_cuenta.php', $(this), $('#btnGuardarCuenta'), $('#modalCrear'), 'No fue posible crear la cuenta.', true);
    });

    $('#formContrasena').on('submit', function (e) {
        e.preventDefault();
        enviar('api_cambiar_contrasena.php', $(this), $('#btnGuardarContrasena'), $('#modalContrasena'), 'No fue posible actualizar la contraseña.', false);
    });

    $('#buscar').on('input', function () {
        clearTimeout(temporizador);
        temporizador = setTimeout(cargar, 300);
    });
    $('#btnRecargar').on('click', cargar);
})(jQuery);
</script>
</body>
</html>
