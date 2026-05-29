<?php
// config/db.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'halcon_oms');

// Base URL automática — funciona en cualquier subcarpeta
define('BASE_URL', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'));

// Para rutas desde subdirectorios (views/admin/, views/cliente/, etc.)
function base(string $path = ''): string {
    $depth = substr_count(ltrim($_SERVER['SCRIPT_NAME'], '/'), '/');
    $prefix = str_repeat('../', max(0, $depth - 1));
    return $prefix . ltrim($path, '/');
}

// Para usar en header() Location: (siempre absoluta desde raíz del servidor)
function url(string $path = ''): string {
    $base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    // Si estamos en la raíz del proyecto (index.php, dashboard.php)
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    $projectRoot = rtrim(str_replace(['\\','/views/admin','/views/vendedor','/views/almacen','/views/repartidor','/views/cliente','/auth'], '', $scriptDir), '/');
    return $projectRoot . '/' . ltrim($path, '/');
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
