<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['cliente']);

$db   = getDB();
$user = currentUser();

$ordenes = $db->prepare("
  SELECT o.*, f.folio_factura, f.estado AS factura_estado, f.total AS factura_total
  FROM ordenes o
  LEFT JOIN facturas f ON o.id = f.orden_id
  WHERE o.cliente_id = ?
  ORDER BY o.created_at DESC
");
$ordenes->execute([$user['id']]);
$ordenes = $ordenes->fetchAll();

$stats = [
  'total'     => count($ordenes),
  'activas'   => count(array_filter($ordenes, fn($o) => !in_array($o['estado'], ['entregada','cancelada']))),
  'entregadas'=> count(array_filter($ordenes, fn($o) => $o['estado'] === 'entregada')),
];

$navItems = [
  ['href' => 'views/cliente/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Mis Pedidos'],
  ['href' => 'views/cliente/facturas.php',  'icon' => icon('invoice'),   'label' => 'Mis Facturas'],
];

renderHead('Portal Cliente');
renderSidebar($user, $navItems);
renderTopbar('Mis Pedidos', 'Portal de cliente — ' . htmlspecialchars($user['nombre']));
?>
<div class="content">
  <div class="stats-grid mb-6">
    <div class="stat-card"><div class="stat-label">Total pedidos</div><div class="stat-value"><?= $stats['total'] ?></div></div>
    <div class="stat-card blue"><div class="stat-label">En proceso</div><div class="stat-value"><?= $stats['activas'] ?></div></div>
    <div class="stat-card green"><div class="stat-label">Entregados</div><div class="stat-value"><?= $stats['entregadas'] ?></div></div>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title">Estado de mis órdenes</div></div>
    <?php if (empty($ordenes)): ?>
      <div class="empty-state"><?= icon('orders') ?><p>Sin pedidos aún</p></div>
    <?php else: ?>
      <?php foreach ($ordenes as $o): ?>
      <div style="border:1px solid var(--border);border-radius:10px;padding:18px;margin-bottom:12px;background:var(--bg3);">
        <div class="flex-between mb-4">
          <div>
            <span class="folio"><?= $o['folio'] ?></span>
            <span class="badge badge-<?= $o['estado'] ?>" style="margin-left:10px;"><?= estadoLabel($o['estado']) ?></span>
          </div>
          <span class="money" style="color:var(--accent);font-size:16px;">$<?= number_format($o['total'],2) ?></span>
        </div>

        <!-- Barra de progreso visual -->
        <?php
        $pasos = ['pendiente','confirmada','en_almacen','en_ruta','entregada'];
        $idx   = array_search($o['estado'], $pasos);
        if ($idx === false) $idx = -1;
        ?>
        <?php if ($o['estado'] !== 'cancelada'): ?>
        <div style="display:flex;gap:4px;margin-bottom:12px;align-items:center;">
          <?php foreach ($pasos as $i => $paso): ?>
            <div style="
              flex:1;height:4px;border-radius:2px;
              background:<?= $i <= $idx ? 'var(--accent)' : 'var(--border)' ?>;
              transition:background .3s;
            "></div>
            <?php if ($i < count($pasos)-1): ?><div style="width:4px;height:4px;border-radius:50%;background:<?= $i < $idx ? 'var(--accent)' : 'var(--border)' ?>"></div><?php endif; ?>
          <?php endforeach; ?>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--text3);margin-bottom:12px;font-family:'DM Mono',monospace;">
          <span>Pendiente</span><span>Confirmada</span><span>Almacén</span><span>En Ruta</span><span>Entregada</span>
        </div>
        <?php endif; ?>

        <div class="text-sm text-muted mb-4"><?= htmlspecialchars($o['direccion_entrega']) ?></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="<?= rootUrl('views/cliente/orden_detalle.php') ?>?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm"><?= icon('eye') ?> Ver detalle</a>
          <?php if ($o['folio_factura']): ?>
            <a href="<?= rootUrl('views/cliente/facturas.php') ?>" class="btn btn-outline btn-sm"><?= icon('invoice') ?> Factura <?= $o['folio_factura'] ?></a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?php renderFooter(); ?>
