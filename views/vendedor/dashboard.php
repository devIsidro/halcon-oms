<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['vendedor']);

$db   = getDB();
$user = currentUser();

$stats = $db->prepare("
  SELECT COUNT(*) AS total, SUM(total) AS ingresos,
         SUM(CASE WHEN estado='pendiente' THEN 1 ELSE 0 END) AS pendientes,
         SUM(CASE WHEN estado='entregada' THEN 1 ELSE 0 END) AS entregadas
  FROM ordenes WHERE vendedor_id = ?
");
$stats->execute([$user['id']]);
$stats = $stats->fetch();

$misOrdenes = $db->prepare("
  SELECT o.*, u.nombre AS cliente_nombre
  FROM ordenes o JOIN usuarios u ON o.cliente_id = u.id
  WHERE o.vendedor_id = ? ORDER BY o.created_at DESC LIMIT 8
");
$misOrdenes->execute([$user['id']]);
$misOrdenes = $misOrdenes->fetchAll();

$navItems = [
  ['href' => 'views/vendedor/dashboard.php',  'icon' => icon('dashboard'), 'label' => 'Dashboard'],
  ['section' => 'Órdenes'],
  ['href' => 'views/admin/ordenes.php',        'icon' => icon('orders'),    'label' => 'Mis órdenes'],
  ['href' => 'views/admin/orden_nueva.php',    'icon' => icon('plus'),      'label' => 'Nueva orden'],
  ['href' => 'views/admin/facturas.php',       'icon' => icon('invoice'),   'label' => 'Facturas'],
];

renderHead('Dashboard Vendedor');
renderSidebar($user, $navItems);
renderTopbar('Mi Dashboard', 'Resumen de tus ventas');
?>
<div class="content">
  <div class="stats-grid mb-6">
    <div class="stat-card"><div class="stat-label">Mis Órdenes</div><div class="stat-value"><?= $stats['total'] ?></div></div>
    <div class="stat-card green"><div class="stat-label">Ingresos</div><div class="stat-value money">$<?= number_format($stats['ingresos'],0) ?></div></div>
    <div class="stat-card"><div class="stat-label">Pendientes</div><div class="stat-value"><?= $stats['pendientes'] ?></div></div>
    <div class="stat-card green"><div class="stat-label">Entregadas</div><div class="stat-value"><?= $stats['entregadas'] ?></div></div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Mis órdenes recientes</div>
      <a href="<?= rootUrl('views/admin/orden_nueva.php') ?>" class="btn btn-primary btn-sm"><?= icon('plus') ?> Nueva</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Folio</th><th>Cliente</th><th>Estado</th><th>Total</th><th>Fecha</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($misOrdenes as $o): ?>
          <tr>
            <td class="folio"><?= $o['folio'] ?></td>
            <td><?= htmlspecialchars($o['cliente_nombre']) ?></td>
            <td><span class="badge badge-<?= $o['estado'] ?>"><?= estadoLabel($o['estado']) ?></span></td>
            <td class="money">$<?= number_format($o['total'],2) ?></td>
            <td class="text-muted text-sm"><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
            <td><a href="<?= rootUrl('views/admin/orden_detalle.php') ?>?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm btn-icon"><?= icon('eye') ?></a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
