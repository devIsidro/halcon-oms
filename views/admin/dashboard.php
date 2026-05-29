<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['admin']);

$db   = getDB();
$user = currentUser();

// Métricas
$stats = $db->query("
  SELECT
    COUNT(*) AS total_ordenes,
    SUM(total) AS ingresos_totales,
    SUM(CASE WHEN estado = 'pendiente'  THEN 1 ELSE 0 END) AS pendientes,
    SUM(CASE WHEN estado = 'en_ruta'    THEN 1 ELSE 0 END) AS en_ruta,
    SUM(CASE WHEN estado = 'entregada'  THEN 1 ELSE 0 END) AS entregadas,
    SUM(CASE WHEN estado = 'cancelada'  THEN 1 ELSE 0 END) AS canceladas
  FROM ordenes
")->fetch();

$totalUsuarios  = $db->query("SELECT COUNT(*) FROM usuarios WHERE activo=1")->fetchColumn();
$totalProductos = $db->query("SELECT COUNT(*) FROM productos")->fetchColumn();

$ordenes = $db->query("
  SELECT o.*, u.nombre AS cliente_nombre, v.nombre AS vendedor_nombre
  FROM ordenes o
  JOIN usuarios u ON o.cliente_id = u.id
  LEFT JOIN usuarios v ON o.vendedor_id = v.id
  ORDER BY o.created_at DESC LIMIT 10
")->fetchAll();

$navItems = [
  ['href' => 'views/admin/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Dashboard'],
  ['section' => 'Gestión'],
  ['href' => 'views/admin/ordenes.php',   'icon' => icon('orders'),    'label' => 'Órdenes'],
  ['href' => 'views/admin/productos.php', 'icon' => icon('products'),  'label' => 'Productos'],
  ['href' => 'views/admin/usuarios.php',  'icon' => icon('users'),     'label' => 'Usuarios'],
  ['section' => 'Reportes'],
  ['href' => 'views/admin/facturas.php',  'icon' => icon('invoice'),   'label' => 'Facturas'],
];

renderHead('Dashboard');
renderSidebar($user, $navItems);
renderTopbar('Dashboard', 'Resumen general del sistema');
?>
<div class="content">

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-label">Total Órdenes</div>
      <div class="stat-value"><?= $stats['total_ordenes'] ?></div>
      <div class="stat-hint">Historial completo</div>
    </div>
    <div class="stat-card green">
      <div class="stat-label">Ingresos</div>
      <div class="stat-value money">$<?= number_format($stats['ingresos_totales'], 0) ?></div>
      <div class="stat-hint">MXN en órdenes</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Pendientes</div>
      <div class="stat-value"><?= $stats['pendientes'] ?></div>
      <div class="stat-hint">Esperando confirmación</div>
    </div>
    <div class="stat-card blue">
      <div class="stat-label">En Ruta</div>
      <div class="stat-value"><?= $stats['en_ruta'] ?></div>
      <div class="stat-hint">En camino al cliente</div>
    </div>
    <div class="stat-card green">
      <div class="stat-label">Entregadas</div>
      <div class="stat-value"><?= $stats['entregadas'] ?></div>
      <div class="stat-hint">Completadas</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Usuarios</div>
      <div class="stat-value"><?= $totalUsuarios ?></div>
      <div class="stat-hint"><?= $totalProductos ?> productos</div>
    </div>
  </div>

  <!-- Tabla de órdenes recientes -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Órdenes Recientes</div>
        <div class="card-sub">Últimas 10 órdenes del sistema</div>
      </div>
      <a href="<?= rootUrl('views/admin/ordenes.php') ?>" class="btn btn-outline btn-sm">Ver todas</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Folio</th>
            <th>Cliente</th>
            <th>Vendedor</th>
            <th>Estado</th>
            <th>Total</th>
            <th>Fecha</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($ordenes as $o): ?>
          <tr>
            <td class="folio"><?= $o['folio'] ?></td>
            <td><?= htmlspecialchars($o['cliente_nombre']) ?></td>
            <td class="text-muted"><?= htmlspecialchars($o['vendedor_nombre'] ?? '—') ?></td>
            <td><span class="badge badge-<?= $o['estado'] ?>"><?= estadoLabel($o['estado']) ?></span></td>
            <td class="money">$<?= number_format($o['total'], 2) ?></td>
            <td class="text-muted text-sm"><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
            <td>
              <a href="<?= rootUrl('views/admin/orden_detalle.php') ?>?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm btn-icon">
                <?= icon('eye') ?>
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
