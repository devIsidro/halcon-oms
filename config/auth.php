<?php
// config/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . rootUrl('index.php'));
        exit;
    }
}

function requireRole(array $roles): void {
    requireLogin();
    if (!in_array($_SESSION['user_rol'], $roles)) {
        header('Location: ' . rootUrl('dashboard.php'));
        exit;
    }
}

function currentUser(): array {
    return [
        'id'     => $_SESSION['user_id']     ?? null,
        'nombre' => $_SESSION['user_nombre'] ?? '',
        'email'  => $_SESSION['user_email']  ?? '',
        'rol'    => $_SESSION['user_rol']    ?? '',
    ];
}

// Calcula la URL raíz del proyecto dinámicamente
function rootUrl(string $path = ''): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    // Detectar cuántos niveles estamos por debajo de la raíz del proyecto
    // La raíz es donde está index.php (ej: /halcon-oms/)
    // Subimos hasta encontrar el directorio que contiene index.php
    $parts = explode('/', trim($script, '/'));
    // Buscar la carpeta raíz del proyecto (contiene index.php o config/)
    // Asumimos estructura: /halcon-oms/views/admin/archivo.php = 3 niveles
    // /halcon-oms/views/archivo.php = 2 niveles
    // /halcon-oms/archivo.php = 1 nivel
    $depth = count($parts) - 1; // cantidad de directorios desde la raíz web
    // La raíz del proyecto está 'depth - 1' niveles arriba (el primer segmento es la carpeta del proyecto)
    // Mejor: usar DOCUMENT_ROOT y __FILE__ para calcular
    $docRoot  = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $projRoot = str_replace('\\', '/', dirname(dirname(__FILE__))); // config/../ = raíz
    $baseUrl  = str_replace($docRoot, '', $projRoot);
    return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
}

function rolLabel(string $rol): string {
    return match($rol) {
        'admin'      => 'Administrador',
        'vendedor'   => 'Vendedor',
        'almacen'    => 'Almacén',
        'repartidor' => 'Repartidor',
        'cliente'    => 'Cliente',
        default      => $rol,
    };
}

function estadoLabel(string $estado): string {
    return match($estado) {
        'pendiente'   => 'Pendiente',
        'confirmada'  => 'Confirmada',
        'en_almacen'  => 'En Almacén',
        'en_ruta'     => 'En Ruta',
        'entregada'   => 'Entregada',
        'cancelada'   => 'Cancelada',
        default       => $estado,
    };
}

function redirectByRole(string $rol): void {
    $map = [
        'admin'      => 'views/admin/dashboard.php',
        'vendedor'   => 'views/vendedor/dashboard.php',
        'almacen'    => 'views/almacen/dashboard.php',
        'repartidor' => 'views/repartidor/dashboard.php',
        'cliente'    => 'views/cliente/dashboard.php',
    ];
    header('Location: ' . rootUrl($map[$rol] ?? 'index.php'));
    exit;
}
