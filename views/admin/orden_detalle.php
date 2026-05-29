<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['admin', 'vendedor', 'almacen', 'repartidor']);

$db   = getDB();
$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

$orden = $db->prepare("
  SELECT o.*, u.nombre AS cliente_nombre, u.email AS cliente_email,
         v.nombre AS vendedor_nombre, r.nombre AS repartidor_nombre
  FROM ordenes o
  JOIN usuarios u ON o.cliente_id = u.id
  LEFT JOIN usuarios v ON o.vendedor_id = v.id
  LEFT JOIN usuarios r ON o.repartidor_id = r.id
  WHERE o.id = ?
");
$orden->execute([$id]);
$orden = $orden->fetch();

if (!$orden) { header('Location: ordenes.php'); exit; }

$items = $db->prepare("
  SELECT oi.*, p.nombre AS producto_nombre, p.unidad
  FROM orden_items oi JOIN productos p ON oi.producto_id = p.id
  WHERE oi.orden_id = ?
");
$items->execute([$id]);
$items = $items->fetchAll();

$tracking = $db->prepare("
  SELECT t.*, u.nombre AS usuario_nombre
  FROM orden_tracking t LEFT JOIN usuarios u ON t.usuario_id = u.id
  WHERE t.orden_id = ? ORDER BY t.created_at ASC
");
$tracking->execute([$id]);
$tracking = $tracking->fetchAll();

$evidencias = $db->prepare("SELECT * FROM evidencias WHERE orden_id = ? ORDER BY uploaded_at DESC");
$evidencias->execute([$id]);
$evidencias = $evidencias->fetchAll();

// Cambio de estado (admin)
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nuevo_estado'])) {
    $nuevoEstado = $_POST['nuevo_estado'];
    $comentario  = trim($_POST['comentario'] ?? '');
    $estados_validos = ['pendiente','confirmada','en_almacen','en_ruta','entregada','cancelada'];
    if (in_array($nuevoEstado, $estados_validos)) {
        $db->prepare("UPDATE ordenes SET estado = ? WHERE id = ?")->execute([$nuevoEstado, $id]);
        $db->prepare("INSERT INTO orden_tracking (orden_id, estado, comentario, usuario_id) VALUES (?,?,?,?)")
           ->execute([$id, $nuevoEstado, $comentario, $user['id']]);
        $msg = 'Estado actualizado correctamente.';
        header("Location: orden_detalle.php?id={$id}&msg=ok");
        exit;
    }
}

$navItems = [
  ['href' => 'views/admin/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Dashboard'],
  ['section' => 'Gestión'],
  ['href' => 'views/admin/ordenes.php',   'icon' => icon('orders'),    'label' => 'Órdenes'],
  ['href' => 'views/admin/productos.php', 'icon' => icon('products'),  'label' => 'Productos'],
  ['href' => 'views/admin/usuarios.php',  'icon' => icon('users'),     'label' => 'Usuarios'],
];

renderHead('Orden ' . $orden['folio']);
renderSidebar($user, $navItems);
renderTopbar($orden['folio'], 'Detalle de orden · ' . estadoLabel($orden['estado']));
?>
<div class="content">
  <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= icon('check') ?> Estado actualizado correctamente.</div>
  <?php endif; ?>

  <div class="grid-2 mb-6" style="align-items:start;">
    <!-- Info principal -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Información de la orden</div>
        <span class="badge badge-<?= $orden['estado'] ?>"><?= estadoLabel($orden['estado']) ?></span>
      </div>
      <table style="font-size:13px;">
        <tr><td style="padding:6px 0;color:var(--text3);width:130px;">Cliente</td><td><?= htmlspecialchars($orden['cliente_nombre']) ?></td></tr>
        <tr><td style="padding:6px 0;color:var(--text3);">Vendedor</td><td><?= htmlspecialchars($orden['vendedor_nombre'] ?? '—') ?></td></tr>
        <tr><td style="padding:6px 0;color:var(--text3);">Repartidor</td><td><?= htmlspecialchars($orden['repartidor_nombre'] ?? '—') ?></td></tr>
        <tr><td style="padding:6px 0;color:var(--text3);">Dirección</td><td><?= htmlspecialchars($orden['direccion_entrega']) ?></td></tr>
        <tr><td style="padding:6px 0;color:var(--text3);">Fecha</td><td><?= date('d/m/Y H:i', strtotime($orden['created_at'])) ?></td></tr>
        <?php if ($orden['notas']): ?>
        <tr><td style="padding:6px 0;color:var(--text3);">Notas</td><td><?= htmlspecialchars($orden['notas']) ?></td></tr>
        <?php endif; ?>
      </table>

      <hr class="divider">

      <!-- Cambiar estado -->
      <div class="card-title mb-4">Actualizar estado</div>
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Nuevo Estado</label>
          <select name="nuevo_estado" class="form-control">
            <?php foreach (['pendiente','confirmada','en_almacen','en_ruta','entregada','cancelada'] as $e): ?>
              <option value="<?= $e ?>" <?= $orden['estado'] === $e ? 'selected' : '' ?>><?= estadoLabel($e) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Comentario</label>
          <textarea name="comentario" class="form-control" placeholder="Observaciones del cambio..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Guardar cambio</button>
      </form>
    </div>

    <!-- Timeline -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Historial de seguimiento</div>
      </div>
      <div class="timeline">
        <?php foreach ($tracking as $t): ?>
        <div class="timeline-item">
          <div class="timeline-dot done"><?= icon('check') ?></div>
          <div class="timeline-body">
            <div class="timeline-title"><?= estadoLabel($t['estado']) ?></div>
            <div class="timeline-meta"><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?> · <?= htmlspecialchars($t['usuario_nombre'] ?? 'Sistema') ?></div>
            <?php if ($t['comentario']): ?><div class="timeline-comment"><?= htmlspecialchars($t['comentario']) ?></div><?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Productos -->
  <div class="card mb-6">
    <div class="card-header">
      <div class="card-title">Productos de la orden</div>
      <div class="money" style="color:var(--accent);font-size:18px;">Total: $<?= number_format($orden['total'], 2) ?></div>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Producto</th><th>Unidad</th><th>Cantidad</th><th>Precio Unit.</th><th>Subtotal</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $it): ?>
          <tr>
            <td><?= htmlspecialchars($it['producto_nombre']) ?></td>
            <td class="text-muted"><?= $it['unidad'] ?></td>
            <td><?= number_format($it['cantidad'], 2) ?></td>
            <td class="money">$<?= number_format($it['precio_unitario'], 2) ?></td>
            <td class="money">$<?= number_format($it['subtotal'], 2) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Evidencias -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Evidencias de entrega</div>
      <a href="<?= rootUrl('views/repartidor/subir_evidencia.php') ?>?orden_id=<?= $id ?>" class="btn btn-outline btn-sm">
        <?= icon('upload') ?> Subir evidencia
      </a>
    </div>
    <?php if (empty($evidencias)): ?>
      <div class="empty-state">
        <?= icon('upload') ?>
        <p>Sin evidencias aún</p>
      </div>
    <?php else: ?>
      <div style="display:flex;flex-wrap:wrap;gap:12px;">
        <?php foreach ($evidencias as $ev): ?>
        <div style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;padding:12px;width:180px;">
          <?php
            $ext = strtolower(pathinfo($ev['archivo'], PATHINFO_EXTENSION));
            $isImg = in_array($ext, ['jpg','jpeg','png','gif','webp']);
          ?>
          <?php if ($isImg): ?>
            <img src="<?= rootUrl('uploads/evidencia/' . htmlspecialchars($ev['archivo'])) ?>" style="width:100%;border-radius:6px;margin-bottom:8px;">
          <?php else: ?>
            <div style="height:80px;display:flex;align-items:center;justify-content:center;color:var(--text3);"><?= icon('upload') ?></div>
          <?php endif; ?>
          <div style="font-size:11px;color:var(--text3);font-family:'DM Mono',monospace;"><?= date('d/m/Y', strtotime($ev['uploaded_at'])) ?></div>
          <?php if ($ev['descripcion']): ?>
          <div style="font-size:12px;color:var(--text2);margin-top:4px;"><?= htmlspecialchars($ev['descripcion']) ?></div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php renderFooter(); ?>
