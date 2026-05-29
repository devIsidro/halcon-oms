<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['admin', 'vendedor']);

$db   = getDB();
$user = currentUser();

// Filtros
$filtroEstado = $_GET['estado'] ?? '';
$filtroBuscar = $_GET['q'] ?? '';

$where  = ['1=1'];
$params = [];
if ($filtroEstado) { $where[] = 'o.estado = ?'; $params[] = $filtroEstado; }
if ($filtroBuscar) { $where[] = '(o.folio LIKE ? OR u.nombre LIKE ?)'; $params[] = "%$filtroBuscar%"; $params[] = "%$filtroBuscar%"; }
$whereSQL = implode(' AND ', $where);

$ordenes = $db->prepare("
  SELECT o.*, u.nombre AS cliente_nombre, v.nombre AS vendedor_nombre
  FROM ordenes o
  JOIN usuarios u ON o.cliente_id = u.id
  LEFT JOIN usuarios v ON o.vendedor_id = v.id
  WHERE {$whereSQL}
  ORDER BY o.created_at DESC
");
$ordenes->execute($params);
$ordenes = $ordenes->fetchAll();

$estados = ['pendiente','confirmada','en_almacen','en_ruta','entregada','cancelada'];

$navItems = [
  ['href' => 'views/admin/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Dashboard'],
  ['section' => 'Gestión'],
  ['href' => 'views/admin/ordenes.php',   'icon' => icon('orders'),    'label' => 'Órdenes'],
  ['href' => 'views/admin/productos.php', 'icon' => icon('products'),  'label' => 'Productos'],
  ['href' => 'views/admin/usuarios.php',  'icon' => icon('users'),     'label' => 'Usuarios'],
  ['section' => 'Reportes'],
  ['href' => 'views/admin/facturas.php',  'icon' => icon('invoice'),   'label' => 'Facturas'],
];

renderHead('Órdenes');
renderSidebar($user, $navItems);
renderTopbar('Gestión de Órdenes', count($ordenes) . ' órdenes encontradas');
?>
<div class="content">
  <!-- Filtros -->
  <div class="card mb-6">
    <form method="GET" class="flex gap-3" style="flex-wrap:wrap;align-items:flex-end;">
      <div class="form-group" style="margin:0;flex:1;min-width:200px;">
        <label class="form-label">Buscar</label>
        <input type="text" name="q" class="form-control" placeholder="Folio o cliente..." value="<?= htmlspecialchars($filtroBuscar) ?>">
      </div>
      <div class="form-group" style="margin:0;min-width:160px;">
        <label class="form-label">Estado</label>
        <select name="estado" class="form-control">
          <option value="">Todos</option>
          <?php foreach ($estados as $e): ?>
            <option value="<?= $e ?>" <?= $filtroEstado === $e ? 'selected' : '' ?>><?= estadoLabel($e) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary" style="margin-bottom:0;">Filtrar</button>
      <a href="ordenes.php" class="btn btn-outline" style="margin-bottom:0;">Limpiar</a>
      <?php if (in_array($user['rol'], ['admin','vendedor'])): ?>
      <a href="orden_nueva.php" class="btn btn-primary" style="margin-bottom:0;margin-left:auto;">
        <?= icon('plus') ?> Nueva Orden
      </a>
      <?php endif; ?>
    </form>
  </div>

  <div class="card">
    <div class="table-wrap">
      <?php if (empty($ordenes)): ?>
        <div class="empty-state">
          <?= icon('orders') ?>
          <p>No se encontraron órdenes</p>
        </div>
      <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Folio</th>
            <th>Cliente</th>
            <th>Vendedor</th>
            <th>Estado</th>
            <th>Total</th>
            <th>Dirección</th>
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
            <td class="text-muted text-sm" style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($o['direccion_entrega']) ?></td>
            <td class="text-muted text-sm"><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
            <td>
              <a href="orden_detalle.php?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm btn-icon"><?= icon('eye') ?></a>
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
