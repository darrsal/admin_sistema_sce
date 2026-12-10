<?php
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administración de parciales</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #202733; background: #f4f6f9; }
        header { background: #183153; color: #fff; padding: 18px 24px; }
        header h1 { margin: 0 0 12px; font-size: 22px; }
        nav a { color: #fff; text-decoration: none; margin-right: 18px; }
        nav a:hover { text-decoration: underline; }
        main { max-width: 1100px; margin: 24px auto; padding: 0 16px 32px; }
        .panel { background: #fff; border: 1px solid #dfe4ea; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        h2 { margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; background: #fff; }
        th, td { border-bottom: 1px solid #e1e6ed; text-align: left; padding: 11px 10px; vertical-align: middle; }
        th { background: #edf2f7; }
        label { display: block; font-weight: bold; margin: 12px 0 6px; }
        input, select { width: 100%; max-width: 440px; padding: 9px 10px; border: 1px solid #b9c3cf; border-radius: 4px; font-size: 15px; }
        button, .button { display: inline-block; padding: 9px 14px; border: 0; border-radius: 4px; background: #1769aa; color: white; text-decoration: none; cursor: pointer; font-size: 14px; }
        button:hover, .button:hover { background: #0f4f83; }
        .button-secondary { background: #5c6773; }
        .button-danger { background: #b42318; }
        .button-danger:hover { background: #8f1c13; }
        .inline-form { display: inline; }
        .alert { padding: 12px 14px; border-radius: 4px; margin-bottom: 16px; }
        .alert-success { background: #e6f6ec; color: #17653a; }
        .alert-danger { background: #fdebea; color: #9f1d18; }
        .alert-warning { background: #fff5d8; color: #775600; }
        .actions { white-space: nowrap; }
        .muted { color: #5c6773; font-size: 13px; }
        @media (max-width: 700px) {
            .table-wrap { overflow-x: auto; }
            th, td { white-space: nowrap; }
            header { padding: 16px; }
            nav a { display: inline-block; margin: 5px 12px 5px 0; }
        }
    </style>
</head>
<body>
<header>
    <h1>Administración de parciales</h1>
    <nav>
        <a href="index.php">Inicio</a>
        <a href="configuracion.php">Configuración de parciales</a>
        <a href="parciales_extra.php">Parciales extra</a>
    </nav>
</header>
<main>
<?php mostrar_flash(); ?>
