<?php
define('SIN_AUTENTICACION', true);
require_once __DIR__ . '/../ini/params.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_json_acceso(false, 'Método no permitido.', array(), 405);
}

const MAX_INTENTOS = 5;
const MINUTOS_BLOQUEO = 5;

try {
    validar_csrf_acceso();

    $alias = isset($_POST['alias']) ? trim($_POST['alias']) : '';
    $contrasena = isset($_POST['contrasena']) ? (string) $_POST['contrasena'] : '';

    if ($alias === '' || $contrasena === '') {
        responder_json_acceso(false, 'Ingrese el alias y la contraseña.', array(), 400);
    }

    $pdo = conexion_pdo(DB_AUTH);

    $stmt = $pdo->prepare(
        'SELECT id, nombre_completo, alias, contrasena, intentos,
                (bloqueado_hasta IS NOT NULL AND bloqueado_hasta > NOW()) AS bloqueado
         FROM `super` WHERE alias = ? LIMIT 1'
    );
    $stmt->execute(array($alias));
    $u = $stmt->fetch();

    if ($u && (int) $u['bloqueado'] === 1) {
        responder_json_acceso(false, 'Cuenta bloqueada temporalmente por intentos fallidos. Intente más tarde.', array(), 429);
    }

    // Se verifica siempre (hash ficticio si no existe el usuario) para igualar tiempos.
    $hash = $u ? $u['contrasena'] : '$2y$10$usesomesillystringforsalt.u0Xb3rQ4w9rXJ0n1aK3M5eYpV1n2O';
    $valido = password_verify($contrasena, $hash) && $u;

    if (!$valido) {
        usleep(400000);
        if ($u) {
            $intentos = (int) $u['intentos'] + 1;
            if ($intentos >= MAX_INTENTOS) {
                $pdo->prepare('UPDATE `super` SET intentos = 0, bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ' . MINUTOS_BLOQUEO . ' MINUTE) WHERE id = ?')
                    ->execute(array($u['id']));
            } else {
                $pdo->prepare('UPDATE `super` SET intentos = ? WHERE id = ?')->execute(array($intentos, $u['id']));
            }
        }
        responder_json_acceso(false, 'Alias o contraseña incorrectos.', array(), 401);
    }

    $pdo->prepare('UPDATE `super` SET intentos = 0, bloqueado_hasta = NULL WHERE id = ?')->execute(array($u['id']));

    if (password_needs_rehash($u['contrasena'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE `super` SET contrasena = ? WHERE id = ?')
            ->execute(array(password_hash($contrasena, PASSWORD_DEFAULT), $u['id']));
    }

    session_regenerate_id(true);
    $_SESSION['super'] = array(
        'id' => (int) $u['id'],
        'nombre_completo' => $u['nombre_completo'],
        'alias' => $u['alias']
    );
    $_SESSION['ultimo_acceso'] = time();
    if (!isset($_SESSION['db_name'])) {
        $_SESSION['db_name'] = DB_DEFAULT;
    }

    responder_json_acceso(true, 'Acceso concedido.', array('redirect' => 'menu.php'));
} catch (PDOException $e) {
    error_log($e->getMessage());
    responder_json_acceso(false, 'No fue posible conectar con la base de datos.', array(), 500);
} catch (Exception $e) {
    error_log($e->getMessage());
    responder_json_acceso(false, $e->getMessage(), array(), 400);
}
