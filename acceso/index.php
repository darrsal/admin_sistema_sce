<?php
define('SIN_AUTENTICACION', true);
require_once __DIR__ . '/../ini/params.php';

if (esta_autenticado()) {
    header('Location: menu.php');
    exit;
}
$csrf = csrf_token_acceso();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Acceso al sistema</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body { background: #f4f6f9; min-height: 100vh; display: flex; align-items: center; }
        .login-card { max-width: 400px; width: 100%; margin: 0 auto; border: 0; box-shadow: 0 2px 14px rgba(0,0,0,.08); }
    </style>
</head>
<body>
<div class="container">
    <div class="card login-card">
        <div class="card-body p-4">
            <h4 class="text-center mb-1">Acceso al sistema</h4>
            <p class="text-center text-muted mb-4">Ingrese sus credenciales</p>

            <div id="alertas"></div>

            <form id="formLogin" autocomplete="off">
                <div class="form-group">
                    <label for="alias">Alias</label>
                    <input type="text" class="form-control" id="alias" name="alias" maxlength="30" required autofocus>
                </div>
                <div class="form-group">
                    <label for="contrasena">Contraseña</label>
                    <input type="password" class="form-control" id="contrasena" name="contrasena" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary btn-block" id="btnEntrar">Entrar</button>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(function () {
    var csrf = <?php echo json_encode($csrf); ?>;

    function alerta(msg) {
        $('#alertas').empty().append($('<div class="alert alert-danger"></div>').text(msg));
    }

    $('#formLogin').on('submit', function (e) {
        e.preventDefault();
        var $b = $('#btnEntrar').prop('disabled', true).text('Verificando...');
        $.ajax({
            url: 'api_login.php', method: 'POST', dataType: 'json',
            data: $(this).serialize(), headers: {'X-CSRF-Token': csrf}
        }).done(function (r) {
            window.location.href = r.data.redirect;
        }).fail(function (xhr) {
            var r = xhr.responseJSON;
            alerta(r && r.message ? r.message : 'No fue posible iniciar sesión.');
            $('#contrasena').val('').focus();
            $b.prop('disabled', false).text('Entrar');
        });
    });
});
</script>
</body>
</html>
