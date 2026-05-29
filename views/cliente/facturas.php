<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['cliente']);

$db   = getDB();
$user = currentUser();

$facturas = $db->prepare("
  SELECT f.*, o.folio AS orden_folio, o.direccion_entrega
  FROM facturas f
  JOIN ordenes o ON f.orden_id = o.id
  WHERE o.cliente_id = ?
  ORDER BY f.created_at DESC
");
$facturas->execute([$user['id']]);
$facturas = $facturas->fetchAll();

$totalPagado = array_sum(array_column(array_filter($facturas, fn($f) => $f['estado']==='pagada'), 'total'));
$totalPendiente = array_sum(array_column(array_filter($facturas, fn($f) => $f['estado']==='emitida'), 'total'));

$navItems = [
  ['href' => 'views/cliente/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Mis Pedidos'],
  ['href' => 'views/cliente/facturas.php',  'icon' => icon('invoice'),   'label' => 'Mis Facturas'],
];

renderHead('Mis Facturas');
renderSidebar($user, $navItems);
renderTopbar('Mis Facturas', 'Historial de facturas y pagos');
?>
<div class="content">
  <div class="stats-grid mb-6">
    <div class="stat-card"><div class="stat-label">Total facturas</div><div class="stat-value"><?= count($facturas) ?></div></div>
    <div class="stat-card green"><div class="stat-label">Total pagado</div><div class="stat-value money">$<?= number_format($totalPagado,0) ?></div></div>
    <div class="stat-card"><div class="stat-label">Por pagar</div><div class="stat-value money">$<?= number_format($totalPendiente,0) ?></div></div>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title">Historial de facturas</div></div>
    <?php if (empty($facturas)): ?>
      <div class="empty-state"><?= icon('invoice') ?><p>Sin facturas aún</p></div>
    <?php else: ?>
      <?php foreach ($facturas as $f): ?>
      <div style="border:1px solid var(--border);border-radius:10px;padding:18px;margin-bottom:12px;background:var(--bg3);">
        <div class="flex-between mb-4">
          <div>
            <div style="font-weight:700;font-size:15px;"><?= $f['folio_factura'] ?></div>
            <div class="folio" style="margin-top:4px;">Orden: <?= $f['orden_folio'] ?></div>
          </div>
          <span class="badge badge-<?= $f['estado'] ?>"><?= ucfirst($f['estado']) ?></span>
        </div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:16px;">
          <div>
            <div class="text-sm text-muted">Fecha emisión</div>
            <div style="font-weight:500;"><?= date('d/m/Y', strtotime($f['fecha_emision'])) ?></div>
          </div>
          <div>
            <div class="text-sm text-muted">Subtotal</div>
            <div class="money">$<?= number_format($f['subtotal'],2) ?></div>
          </div>
          <div>
            <div class="text-sm text-muted">IVA (16%)</div>
            <div class="money">$<?= number_format($f['iva'],2) ?></div>
          </div>
        </div>
        <div class="flex-between">
          <div>
            <span class="text-muted text-sm">Total: </span>
            <span class="money" style="font-size:18px;color:var(--accent);">$<?= number_format($f['total'],2) ?></span>
          </div>
          <?php if ($f['estado'] === 'emitida'): ?>
          <span class="badge badge-pendiente" style="font-size:11px;">Pendiente de pago</span>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?php renderFooter(); ?>
