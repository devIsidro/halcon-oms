<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['cliente']);

$db   = getDB();
$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

$orden = $db->prepare("
  SELECT o.*, v.nombre AS vendedor_nombre, r.nombre AS repartidor_nombre
  FROM ordenes o
  LEFT JOIN usuarios v ON o.vendedor_id = v.id
  LEFT JOIN usuarios r ON o.repartidor_id = r.id
  WHERE o.id = ? AND o.cliente_id = ?
");
$orden->execute([$id, $user['id']]);
$orden = $orden->fetch();
if (!$orden) { header('Location: dashboard.php'); exit; }

$items = $db->prepare("SELECT oi.*, p.nombre AS prod, p.unidad FROM orden_items oi JOIN productos p ON oi.producto_id=p.id WHERE oi.orden_id=?");
$items->execute([$id]); $items = $items->fetchAll();

$tracking = $db->prepare("SELECT t.*, u.nombre AS quien FROM orden_tracking t LEFT JOIN usuarios u ON t.usuario_id=u.id WHERE t.orden_id=? ORDER BY t.created_at ASC");
$tracking->execute([$id]); $tracking = $tracking->fetchAll();

$evidencias = $db->prepare("SELECT * FROM evidencias WHERE orden_id=? ORDER BY uploaded_at DESC");
$evidencias->execute([$id]); $evidencias = $evidencias->fetchAll();

$navItems = [
  ['href' => 'views/cliente/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Mis Pedidos'],
  ['href' => 'views/cliente/facturas.php',  'icon' => icon('invoice'),   'label' => 'Mis Facturas'],
];

renderHead('Detalle ' . $orden['folio']);
renderSidebar($user, $navItems);
renderTopbar($orden['folio'], 'Detalle del pedido · ' . estadoLabel($orden['estado']));
?>
<div class="content">
  <!-- Progreso -->
  <?php
  $pasos = ['pendiente','confirmada','en_almacen','en_ruta','entregada'];
  $idx   = array_search($orden['estado'], $pasos);
  if ($idx === false) $idx = -1;
  ?>
  <?php if ($orden['estado'] !== 'cancelada'): ?>
  <div class="card mb-6">
    <div class="card-title mb-4">Estado del pedido</div>
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:0;position:relative;">
      <?php foreach ($pasos as $i => $paso): ?>
      <div style="text-align:center;position:relative;">
        <?php if ($i > 0): ?>
          <div style="position:absolute;top:15px;left:-50%;width:100%;height:2px;background:<?= $i <= $idx ? 'var(--accent)' : 'var(--border)' ?>;z-index:0;"></div>
        <?php endif; ?>
        <div style="
          width:32px;height:32px;border-radius:50%;
          background:<?= $i <= $idx ? 'var(--accent)' : 'var(--bg3)' ?>;
          border:2px solid <?= $i <= $idx ? 'var(--accent)' : 'var(--border)' ?>;
          display:flex;align-items:center;justify-content:center;
          margin:0 auto 8px;
          position:relative;z-index:1;
          color:<?= $i <= $idx ? '#000' : 'var(--text3)' ?>;
          font-weight:700;font-size:12px;
        "><?= $i < $idx ? '✓' : ($i+1) ?></div>
        <div style="font-size:11px;color:<?= $i <= $idx ? 'var(--text)' : 'var(--text3)' ?>;font-weight:<?= $i === $idx ? '600' : '400' ?>;">
          <?= estadoLabel($paso) ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="grid-2 mb-6" style="align-items:start;">
    <!-- Tracking -->
    <div class="card">
      <div class="card-title mb-4">Seguimiento</div>
      <div class="timeline">
        <?php foreach ($tracking as $t): ?>
        <div class="timeline-item">
          <div class="timeline-dot done"><?= icon('check') ?></div>
          <div class="timeline-body">
            <div class="timeline-title"><?= estadoLabel($t['estado']) ?></div>
            <div class="timeline-meta"><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></div>
            <?php if ($t['comentario']): ?><div class="timeline-comment"><?= htmlspecialchars($t['comentario']) ?></div><?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Productos -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Productos del pedido</div>
        <span class="money" style="color:var(--accent);">$<?= number_format($orden['total'],2) ?></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Producto</th><th>Qty</th><th>Total</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
            <tr>
              <td><?= htmlspecialchars($it['prod']) ?><br><span class="text-sm text-muted"><?= $it['unidad'] ?> · $<?= number_format($it['precio_unitario'],2) ?></span></td>
              <td><?= number_format($it['cantidad'],2) ?></td>
              <td class="money">$<?= number_format($it['subtotal'],2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Evidencias de entrega -->
  <?php if (!empty($evidencias)): ?>
  <div class="card">
    <div class="card-title mb-4">Evidencias de entrega</div>
    <div style="display:flex;flex-wrap:wrap;gap:12px;">
      <?php foreach ($evidencias as $ev): ?>
      <?php $isImg = in_array(strtolower(pathinfo($ev['archivo'], PATHINFO_EXTENSION)), ['jpg','jpeg','png','gif','webp']); ?>
      <div style="width:160px;background:var(--bg3);border:1px solid var(--border);border-radius:8px;overflow:hidden;">
        <?php if ($isImg): ?>
          <img src="<?= rootUrl('uploads/evidencia/' . htmlspecialchars($ev['archivo'])) ?>" style="width:100%;aspect-ratio:4/3;object-fit:cover;">
        <?php endif; ?>
        <div style="padding:8px;font-size:11px;color:var(--text3);font-family:'DM Mono',monospace;">
          <?= date('d/m/Y H:i', strtotime($ev['uploaded_at'])) ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php renderFooter(); ?>
