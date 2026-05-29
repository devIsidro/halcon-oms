<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['almacen']);

$db   = getDB();
$user = currentUser();

$msg = '';
// Avanzar a "en_almacen"
if (isset($_POST['preparar'])) {
    $oid = (int)$_POST['orden_id'];
    $db->prepare("UPDATE ordenes SET estado='en_almacen' WHERE id=? AND estado='confirmada'")->execute([$oid]);
    $db->prepare("INSERT INTO orden_tracking (orden_id, estado, comentario, usuario_id) VALUES (?,'en_almacen','Material preparado en almacén',?)")->execute([$oid, $user['id']]);
    $msg = 'Orden marcada como preparada en almacén.';
}

// Avanzar a "en_ruta"
if (isset($_POST['despachar'])) {
    $oid = (int)$_POST['orden_id'];
    $db->prepare("UPDATE ordenes SET estado='en_ruta' WHERE id=? AND estado='en_almacen'")->execute([$oid]);
    $db->prepare("INSERT INTO orden_tracking (orden_id, estado, comentario, usuario_id) VALUES (?,'en_ruta','Despachado desde almacén',?)")->execute([$oid, $user['id']]);
    $msg = 'Orden despachada.';
}

$confirmadas = $db->query("SELECT o.*, u.nombre AS cliente_nombre FROM ordenes o JOIN usuarios u ON o.cliente_id=u.id WHERE o.estado='confirmada' ORDER BY o.created_at")->fetchAll();
$enAlmacen   = $db->query("SELECT o.*, u.nombre AS cliente_nombre FROM ordenes o JOIN usuarios u ON o.cliente_id=u.id WHERE o.estado='en_almacen' ORDER BY o.created_at")->fetchAll();

$productos   = $db->query("SELECT * FROM productos ORDER BY stock ASC LIMIT 5")->fetchAll();

$navItems = [
  ['href' => 'views/almacen/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Dashboard'],
  ['href' => 'views/admin/productos.php',   'icon' => icon('products'),  'label' => 'Inventario'],
];

renderHead('Almacén');
renderSidebar($user, $navItems);
renderTopbar('Panel de Almacén', 'Gestión de preparación y despacho');
?>
<div class="content">
  <?php if ($msg): ?><div class="alert alert-success"><?= icon('check') ?> <?= $msg ?></div><?php endif; ?>

  <div class="stats-grid mb-6">
    <div class="stat-card"><div class="stat-label">Por preparar</div><div class="stat-value"><?= count($confirmadas) ?></div></div>
    <div class="stat-card blue"><div class="stat-label">En almacén</div><div class="stat-value"><?= count($enAlmacen) ?></div></div>
  </div>

  <div class="grid-2 mb-6" style="align-items:start;">
    <!-- Por preparar -->
    <div class="card">
      <div class="card-header"><div class="card-title">Por preparar</div><span class="badge badge-confirmada"><?= count($confirmadas) ?></span></div>
      <?php if (empty($confirmadas)): ?>
        <div class="empty-state"><?= icon('check') ?><p>Sin órdenes pendientes</p></div>
      <?php else: ?>
        <?php foreach ($confirmadas as $o): ?>
        <div style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;padding:14px;margin-bottom:10px;">
          <div class="flex-between mb-4">
            <span class="folio"><?= $o['folio'] ?></span>
            <span class="money">$<?= number_format($o['total'],2) ?></span>
          </div>
          <div class="text-sm text-muted mb-4"><?= htmlspecialchars($o['cliente_nombre']) ?></div>
          <div class="text-sm text-muted mb-4"><?= htmlspecialchars($o['direccion_entrega']) ?></div>
          <form method="POST" style="display:flex;gap:8px;">
            <input type="hidden" name="orden_id" value="<?= $o['id'] ?>">
            <button name="preparar" class="btn btn-primary btn-sm">Marcar preparado</button>
            <a href="<?= rootUrl('views/admin/orden_detalle.php') ?>?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm"><?= icon('eye') ?></a>
          </form>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- En almacén -->
    <div class="card">
      <div class="card-header"><div class="card-title">Listos para despachar</div><span class="badge badge-en_almacen"><?= count($enAlmacen) ?></span></div>
      <?php if (empty($enAlmacen)): ?>
        <div class="empty-state"><?= icon('truck') ?><p>Sin órdenes listas</p></div>
      <?php else: ?>
        <?php foreach ($enAlmacen as $o): ?>
        <div style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;padding:14px;margin-bottom:10px;">
          <div class="flex-between mb-4">
            <span class="folio"><?= $o['folio'] ?></span>
            <span class="money">$<?= number_format($o['total'],2) ?></span>
          </div>
          <div class="text-sm text-muted mb-4"><?= htmlspecialchars($o['cliente_nombre']) ?></div>
          <form method="POST" style="display:flex;gap:8px;">
            <input type="hidden" name="orden_id" value="<?= $o['id'] ?>">
            <button name="despachar" class="btn btn-success btn-sm">Despachar</button>
            <a href="<?= rootUrl('views/admin/orden_detalle.php') ?>?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm"><?= icon('eye') ?></a>
          </form>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Stock bajo -->
  <div class="card">
    <div class="card-header"><div class="card-title">Productos con stock bajo</div></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Producto</th><th>Unidad</th><th>Stock</th></tr></thead>
        <tbody>
          <?php foreach ($productos as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['nombre']) ?></td>
            <td class="text-muted"><?= $p['unidad'] ?></td>
            <td>
              <span style="color:<?= $p['stock'] < 20 ? 'var(--danger)' : 'var(--warning)' ?>;font-weight:700;">
                <?= $p['stock'] ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
