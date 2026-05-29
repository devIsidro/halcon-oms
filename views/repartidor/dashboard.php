<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['repartidor']);

$db   = getDB();
$user = currentUser();
$msg  = '';

// Marcar entregada
if (isset($_POST['entregar'])) {
    $oid  = (int)$_POST['orden_id'];
    $nota = trim($_POST['nota_entrega'] ?? 'Entregado exitosamente');
    $db->prepare("UPDATE ordenes SET estado='entregada' WHERE id=? AND repartidor_id=? AND estado='en_ruta'")
       ->execute([$oid, $user['id']]);
    $db->prepare("INSERT INTO orden_tracking (orden_id, estado, comentario, usuario_id) VALUES (?,'entregada',?,?)")
       ->execute([$oid, $nota, $user['id']]);
    $msg = 'Entrega confirmada.';
}

$enRuta = $db->prepare("SELECT o.*, u.nombre AS cliente_nombre, u.email AS cliente_email FROM ordenes o JOIN usuarios u ON o.cliente_id=u.id WHERE o.repartidor_id=? AND o.estado='en_ruta' ORDER BY o.created_at");
$enRuta->execute([$user['id']]);
$enRuta = $enRuta->fetchAll();

$historial = $db->prepare("SELECT o.*, u.nombre AS cliente_nombre FROM ordenes o JOIN usuarios u ON o.cliente_id=u.id WHERE o.repartidor_id=? AND o.estado='entregada' ORDER BY o.updated_at DESC LIMIT 5");
$historial->execute([$user['id']]);
$historial = $historial->fetchAll();

$navItems = [
  ['href' => 'views/repartidor/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Dashboard'],
  ['href' => 'views/repartidor/subir_evidencia.php', 'icon' => icon('upload'), 'label' => 'Subir evidencia'],
];

renderHead('Repartidor');
renderSidebar($user, $navItems);
renderTopbar('Mis Entregas', count($enRuta) . ' órdenes en ruta');
?>
<div class="content">
  <?php if ($msg): ?><div class="alert alert-success"><?= icon('check') ?> <?= $msg ?></div><?php endif; ?>

  <div class="stats-grid mb-6">
    <div class="stat-card blue"><div class="stat-label">En Ruta</div><div class="stat-value"><?= count($enRuta) ?></div></div>
    <div class="stat-card green"><div class="stat-label">Entregadas hoy</div><div class="stat-value"><?= count($historial) ?></div></div>
  </div>

  <?php if (empty($enRuta)): ?>
    <div class="card">
      <div class="empty-state"><?= icon('truck') ?><p>Sin entregas pendientes</p></div>
    </div>
  <?php else: ?>
    <div class="mb-6">
      <div class="card-title mb-4">Órdenes en ruta</div>
      <?php foreach ($enRuta as $o): ?>
      <div class="card mb-4">
        <div class="flex-between mb-4">
          <div>
            <span class="folio"><?= $o['folio'] ?></span>
            <span class="badge badge-en_ruta" style="margin-left:8px;">En Ruta</span>
          </div>
          <span class="money" style="color:var(--accent);">$<?= number_format($o['total'],2) ?></span>
        </div>
        <div style="margin-bottom:12px;">
          <div class="text-sm text-muted">Cliente</div>
          <div style="font-weight:600;"><?= htmlspecialchars($o['cliente_nombre']) ?></div>
        </div>
        <div style="margin-bottom:16px;">
          <div class="text-sm text-muted">Dirección de entrega</div>
          <div><?= htmlspecialchars($o['direccion_entrega']) ?></div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="subir_evidencia.php?orden_id=<?= $o['id'] ?>" class="btn btn-outline btn-sm"><?= icon('upload') ?> Subir evidencia</a>
          <button class="btn btn-primary btn-sm" onclick="mostrarConfirmar(<?= $o['id'] ?>, '<?= addslashes($o['folio']) ?>')">
            <?= icon('check') ?> Confirmar entrega
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($historial)): ?>
  <div class="card">
    <div class="card-header"><div class="card-title">Entregas recientes</div></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Folio</th><th>Cliente</th><th>Total</th><th>Fecha entrega</th></tr></thead>
        <tbody>
          <?php foreach ($historial as $o): ?>
          <tr>
            <td class="folio"><?= $o['folio'] ?></td>
            <td><?= htmlspecialchars($o['cliente_nombre']) ?></td>
            <td class="money">$<?= number_format($o['total'],2) ?></td>
            <td class="text-muted text-sm"><?= date('d/m/Y', strtotime($o['updated_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Modal confirmar entrega -->
<div id="modalEntrega" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:999;align-items:center;justify-content:center;">
  <div class="card" style="width:400px;max-width:90vw;">
    <div class="card-title mb-4">Confirmar entrega</div>
    <p class="text-muted text-sm mb-4" id="modalFolio"></p>
    <form method="POST">
      <input type="hidden" name="orden_id" id="modalOrdenId">
      <div class="form-group">
        <label class="form-label">Nota de entrega</label>
        <textarea name="nota_entrega" class="form-control" placeholder="Ej: Cliente firmó de recibido conforme">Entregado exitosamente</textarea>
      </div>
      <div style="display:flex;gap:8px;">
        <button name="entregar" type="submit" class="btn btn-primary"><?= icon('check') ?> Confirmar</button>
        <button type="button" class="btn btn-outline" onclick="cerrarEntrega()">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<script>
function mostrarConfirmar(id, folio) {
  document.getElementById('modalOrdenId').value = id;
  document.getElementById('modalFolio').textContent = 'Orden: ' + folio;
  document.getElementById('modalEntrega').style.display = 'flex';
}
function cerrarEntrega() {
  document.getElementById('modalEntrega').style.display = 'none';
}
</script>
<?php renderFooter(); ?>
