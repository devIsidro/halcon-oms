<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['admin', 'vendedor']);

$db   = getDB();
$user = currentUser();
$msg  = '';

// Emitir factura a una orden entregada
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['emitir_orden_id'])) {
    $oid = (int)$_POST['emitir_orden_id'];
    $orden = $db->prepare("SELECT * FROM ordenes WHERE id = ? AND estado = 'entregada'")->execute([$oid]) ? $db->prepare("SELECT * FROM ordenes WHERE id = ? AND estado = 'entregada'"): null;
    $stmt = $db->prepare("SELECT total FROM ordenes WHERE id = ? AND estado = 'entregada'");
    $stmt->execute([$oid]);
    $total = (float)$stmt->fetchColumn();
    if ($total > 0) {
        $subtotal = round($total / 1.16, 2);
        $iva      = round($total - $subtotal, 2);
        $folio    = 'FAC-' . date('Y') . '-' . str_pad($db->query("SELECT COUNT(*)+1 FROM facturas")->fetchColumn(), 3, '0', STR_PAD_LEFT);
        try {
            $db->prepare("INSERT INTO facturas (orden_id, folio_factura, fecha_emision, subtotal, iva, total, estado) VALUES (?,?,NOW(),?,?,?,'emitida')")
               ->execute([$oid, $folio, $subtotal, $iva, $total]);
            $msg = "Factura {$folio} emitida.";
        } catch (Exception $e) { $msg = 'Ya existe factura para esa orden.'; }
    }
}

// Marcar como pagada
if (isset($_GET['pagar'])) {
    $db->prepare("UPDATE facturas SET estado='pagada' WHERE id=?")->execute([(int)$_GET['pagar']]);
    header('Location: facturas.php'); exit;
}

$facturas = $db->query("
  SELECT f.*, o.folio AS orden_folio, u.nombre AS cliente_nombre
  FROM facturas f
  JOIN ordenes o ON f.orden_id = o.id
  JOIN usuarios u ON o.cliente_id = u.id
  ORDER BY f.created_at DESC
")->fetchAll();

// Órdenes entregadas sin factura
$sinFactura = $db->query("
  SELECT o.id, o.folio, o.total, u.nombre AS cliente
  FROM ordenes o
  JOIN usuarios u ON o.cliente_id = u.id
  LEFT JOIN facturas f ON o.id = f.orden_id
  WHERE o.estado = 'entregada' AND f.id IS NULL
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

renderHead('Facturas');
renderSidebar($user, $navItems);
renderTopbar('Gestión de Facturas', count($facturas) . ' facturas emitidas');
?>
<div class="content">
  <?php if ($msg): ?><div class="alert alert-success"><?= icon('check') ?> <?= $msg ?></div><?php endif; ?>

  <?php if (!empty($sinFactura)): ?>
  <div class="card mb-6">
    <div class="card-header">
      <div class="card-title">Órdenes pendientes de facturar</div>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Orden</th><th>Cliente</th><th>Total</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($sinFactura as $sf): ?>
          <tr>
            <td class="folio"><?= $sf['folio'] ?></td>
            <td><?= htmlspecialchars($sf['cliente']) ?></td>
            <td class="money">$<?= number_format($sf['total'],2) ?></td>
            <td>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="emitir_orden_id" value="<?= $sf['id'] ?>">
                <button type="submit" class="btn btn-primary btn-sm">Emitir factura</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header"><div class="card-title">Facturas emitidas</div></div>
    <div class="table-wrap">
      <?php if (empty($facturas)): ?>
        <div class="empty-state"><?= icon('invoice') ?><p>Sin facturas aún</p></div>
      <?php else: ?>
      <table>
        <thead><tr><th>Folio</th><th>Orden</th><th>Cliente</th><th>Fecha</th><th>Subtotal</th><th>IVA</th><th>Total</th><th>Estado</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($facturas as $f): ?>
          <tr>
            <td class="folio"><?= $f['folio_factura'] ?></td>
            <td class="folio"><?= $f['orden_folio'] ?></td>
            <td><?= htmlspecialchars($f['cliente_nombre']) ?></td>
            <td class="text-muted text-sm"><?= date('d/m/Y', strtotime($f['fecha_emision'])) ?></td>
            <td class="money">$<?= number_format($f['subtotal'],2) ?></td>
            <td class="money text-muted">$<?= number_format($f['iva'],2) ?></td>
            <td class="money" style="color:var(--accent);">$<?= number_format($f['total'],2) ?></td>
            <td><span class="badge badge-<?= $f['estado'] ?>"><?= ucfirst($f['estado']) ?></span></td>
            <td>
              <?php if ($f['estado'] === 'emitida'): ?>
                <a href="?pagar=<?= $f['id'] ?>" class="btn btn-success btn-sm">Marcar pagada</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
