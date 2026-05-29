<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['admin', 'vendedor']);

$db   = getDB();
$user = currentUser();

$clientes   = $db->query("SELECT id, nombre FROM usuarios WHERE rol_id = (SELECT id FROM roles WHERE nombre='cliente') AND activo=1 ORDER BY nombre")->fetchAll();
$productos  = $db->query("SELECT * FROM productos ORDER BY nombre")->fetchAll();
$repartidores = $db->query("SELECT id, nombre FROM usuarios WHERE rol_id = (SELECT id FROM roles WHERE nombre='repartidor') AND activo=1 ORDER BY nombre")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clienteId   = (int)$_POST['cliente_id'];
    $repartId    = (int)($_POST['repartidor_id'] ?? 0) ?: null;
    $direccion   = trim($_POST['direccion_entrega']);
    $notas       = trim($_POST['notas'] ?? '');
    $productosIds = $_POST['producto_id'] ?? [];
    $cantidades   = $_POST['cantidad'] ?? [];

    if (!$clienteId || !$direccion || empty($productosIds)) {
        $error = 'Completa los campos obligatorios y agrega al menos un producto.';
    } else {
        $folio = 'ORD-' . date('Y') . '-' . str_pad(rand(100, 999), 3, '0', STR_PAD_LEFT);
        $total = 0;
        $lineas = [];

        foreach ($productosIds as $idx => $pid) {
            $pid = (int)$pid;
            $qty = (float)($cantidades[$idx] ?? 0);
            if ($pid && $qty > 0) {
                $prod = $db->prepare("SELECT precio FROM productos WHERE id = ?");
                $prod->execute([$pid]);
                $precio = (float)$prod->fetchColumn();
                $subtotal = $precio * $qty;
                $total += $subtotal;
                $lineas[] = [$pid, $qty, $precio, $subtotal];
            }
        }

        if (empty($lineas)) { $error = 'Agrega al menos un producto con cantidad válida.'; }
        else {
            $db->prepare("INSERT INTO ordenes (folio, cliente_id, vendedor_id, repartidor_id, direccion_entrega, notas, total) VALUES (?,?,?,?,?,?,?)")
               ->execute([$folio, $clienteId, $user['id'], $repartId, $direccion, $notas, $total]);
            $ordenId = $db->lastInsertId();

            foreach ($lineas as $l) {
                $db->prepare("INSERT INTO orden_items (orden_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?,?,?,?,?)")
                   ->execute([$ordenId, ...$l]);
            }
            $db->prepare("INSERT INTO orden_tracking (orden_id, estado, comentario, usuario_id) VALUES (?,?,?,?)")
               ->execute([$ordenId, 'pendiente', 'Orden creada por ' . $user['nombre'], $user['id']]);

            header("Location: orden_detalle.php?id={$ordenId}&msg=ok");
            exit;
        }
    }
}

$navItems = [
  ['href' => 'views/admin/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Dashboard'],
  ['section' => 'Gestión'],
  ['href' => 'views/admin/ordenes.php',   'icon' => icon('orders'),    'label' => 'Órdenes'],
  ['href' => 'views/admin/orden_nueva.php','icon' => icon('plus'),     'label' => 'Nueva Orden'],
  ['href' => 'views/admin/productos.php', 'icon' => icon('products'),  'label' => 'Productos'],
];

renderHead('Nueva Orden');
renderSidebar($user, $navItems);
renderTopbar('Nueva Orden', 'Crear una nueva orden de materiales');
?>
<div class="content">
  <?php if ($error): ?>
    <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="grid-2 mb-6" style="align-items:start;">
      <div class="card">
        <div class="card-title mb-4">Datos del cliente</div>
        <div class="form-group">
          <label class="form-label">Cliente *</label>
          <select name="cliente_id" class="form-control" required>
            <option value="">Seleccionar...</option>
            <?php foreach ($clientes as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Dirección de entrega *</label>
          <textarea name="direccion_entrega" class="form-control" required placeholder="Calle, colonia, ciudad..."></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Repartidor (opcional)</label>
          <select name="repartidor_id" class="form-control">
            <option value="">Asignar después</option>
            <?php foreach ($repartidores as $r): ?>
              <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Notas internas</label>
          <textarea name="notas" class="form-control" placeholder="Instrucciones especiales..."></textarea>
        </div>
      </div>

      <div class="card">
        <div class="flex-between mb-4">
          <div class="card-title">Productos</div>
          <button type="button" class="btn btn-outline btn-sm" onclick="addLinea()"><?= icon('plus') ?> Agregar</button>
        </div>
        <div id="lineas">
          <div class="linea" style="display:grid;grid-template-columns:1fr 80px;gap:8px;margin-bottom:10px;">
            <select name="producto_id[]" class="form-control" onchange="updatePrecio(this)">
              <option value="">Seleccionar producto...</option>
              <?php foreach ($productos as $p): ?>
                <option value="<?= $p['id'] ?>" data-precio="<?= $p['precio'] ?>">
                  <?= htmlspecialchars($p['nombre']) ?> — $<?= number_format($p['precio'],2) ?>/<?= $p['unidad'] ?>
                </option>
              <?php endforeach; ?>
            </select>
            <input type="number" name="cantidad[]" class="form-control" placeholder="Qty" min="0.01" step="0.01" onchange="calcTotal()">
          </div>
        </div>
        <hr class="divider">
        <div class="flex-between">
          <span class="text-muted text-sm">Total estimado</span>
          <span class="money" id="totalDisplay" style="font-size:18px;color:var(--accent);">$0.00</span>
        </div>
      </div>
    </div>
    <button type="submit" class="btn btn-primary" style="padding:11px 32px;">Crear Orden</button>
    <a href="ordenes.php" class="btn btn-outline" style="margin-left:8px;">Cancelar</a>
  </form>
</div>

<script>
const productos = <?= json_encode(array_column($productos, null, 'id')) ?>;

function addLinea() {
  const div = document.createElement('div');
  div.className = 'linea';
  div.style.cssText = 'display:grid;grid-template-columns:1fr 80px;gap:8px;margin-bottom:10px;';
  div.innerHTML = `
    <select name="producto_id[]" class="form-control" onchange="updatePrecio(this)">
      <option value="">Seleccionar producto...</option>
      <?php foreach ($productos as $p): ?>
        <option value="<?= $p['id'] ?>" data-precio="<?= $p['precio'] ?>"><?= addslashes(htmlspecialchars($p['nombre'])) ?> — $<?= number_format($p['precio'],2) ?>/<?= $p['unidad'] ?></option>
      <?php endforeach; ?>
    </select>
    <input type="number" name="cantidad[]" class="form-control" placeholder="Qty" min="0.01" step="0.01" onchange="calcTotal()">
  `;
  document.getElementById('lineas').appendChild(div);
}

function calcTotal() {
  let total = 0;
  document.querySelectorAll('.linea').forEach(linea => {
    const sel = linea.querySelector('select');
    const qty = parseFloat(linea.querySelector('input')?.value || 0);
    const precio = parseFloat(sel.selectedOptions[0]?.dataset.precio || 0);
    total += precio * qty;
  });
  document.getElementById('totalDisplay').textContent = '$' + total.toLocaleString('es-MX', {minimumFractionDigits:2});
}
</script>
<?php renderFooter(); ?>
