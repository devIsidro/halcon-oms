<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['admin', 'almacen']);

$db   = getDB();
$user = currentUser();

$msg   = '';
$error = '';

// Crear producto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'create') {
    $nombre = trim($_POST['nombre']);
    $precio = (float)$_POST['precio'];
    $stock  = (int)$_POST['stock'];
    $unidad = trim($_POST['unidad']);
    $desc   = trim($_POST['descripcion'] ?? '');
    if ($nombre && $precio > 0) {
        $db->prepare("INSERT INTO productos (nombre, descripcion, precio, stock, unidad) VALUES (?,?,?,?,?)")
           ->execute([$nombre, $desc, $precio, $stock, $unidad]);
        $msg = 'Producto creado.';
    } else { $error = 'Nombre y precio son obligatorios.'; }
}

// Editar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $db->prepare("UPDATE productos SET nombre=?, precio=?, stock=?, unidad=?, descripcion=? WHERE id=?")
       ->execute([$_POST['nombre'], $_POST['precio'], $_POST['stock'], $_POST['unidad'], $_POST['descripcion'], $_POST['id']]);
    $msg = 'Producto actualizado.';
}

$productos = $db->query("SELECT * FROM productos ORDER BY nombre")->fetchAll();

$navItems = [
  ['href' => 'views/admin/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Dashboard'],
  ['section' => 'Gestión'],
  ['href' => 'views/admin/ordenes.php',   'icon' => icon('orders'),    'label' => 'Órdenes'],
  ['href' => 'views/admin/productos.php', 'icon' => icon('products'),  'label' => 'Productos'],
  ['href' => 'views/admin/usuarios.php',  'icon' => icon('users'),     'label' => 'Usuarios'],
];

renderHead('Productos');
renderSidebar($user, $navItems);
renderTopbar('Inventario de Productos', count($productos) . ' productos registrados');
?>
<div class="content">
  <?php if ($msg): ?><div class="alert alert-success"><?= icon('check') ?> <?= $msg ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error">⚠ <?= $error ?></div><?php endif; ?>

  <div class="grid-2 mb-6" style="align-items:start;">
    <!-- Formulario nuevo -->
    <div class="card">
      <div class="card-title mb-4">Agregar producto</div>
      <form method="POST">
        <input type="hidden" name="action" value="create">
        <div class="form-group">
          <label class="form-label">Nombre *</label>
          <input type="text" name="nombre" class="form-control" required placeholder="Ej. Cemento Portland 50kg">
        </div>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Precio (MXN) *</label>
            <input type="number" name="precio" class="form-control" step="0.01" required placeholder="0.00">
          </div>
          <div class="form-group">
            <label class="form-label">Stock inicial</label>
            <input type="number" name="stock" class="form-control" value="0" min="0">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Unidad de medida</label>
          <select name="unidad" class="form-control">
            <option>pieza</option><option>saco</option><option>tonelada</option>
            <option>m³</option><option>kg</option><option>litro</option><option>rollo</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Descripción</label>
          <textarea name="descripcion" class="form-control" placeholder="Descripción opcional..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Guardar producto</button>
      </form>
    </div>

    <!-- Lista -->
    <div class="card">
      <div class="card-title mb-4">Catálogo actual</div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Producto</th><th>Precio</th><th>Stock</th><th>Unidad</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($productos as $p): ?>
            <tr>
              <td>
                <div style="font-weight:500;"><?= htmlspecialchars($p['nombre']) ?></div>
                <?php if ($p['descripcion']): ?><div class="text-sm text-muted"><?= htmlspecialchars($p['descripcion']) ?></div><?php endif; ?>
              </td>
              <td class="money">$<?= number_format($p['precio'],2) ?></td>
              <td>
                <span style="<?= $p['stock'] < 10 ? 'color:var(--danger)' : 'color:var(--success)' ?>; font-weight:600;">
                  <?= $p['stock'] ?>
                </span>
              </td>
              <td class="text-muted"><?= $p['unidad'] ?></td>
              <td>
                <button class="btn btn-outline btn-sm" onclick="editarProducto(<?= htmlspecialchars(json_encode($p)) ?>)">Editar</button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal editar -->
<div id="modalEditar" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:999;align-items:center;justify-content:center;">
  <div class="card" style="width:440px;max-width:90vw;max-height:90vh;overflow-y:auto;">
    <div class="flex-between mb-4">
      <div class="card-title">Editar producto</div>
      <button onclick="cerrarModal()" style="background:none;border:none;color:var(--text3);cursor:pointer;font-size:20px;">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="form-group"><label class="form-label">Nombre</label><input type="text" name="nombre" id="editNombre" class="form-control" required></div>
      <div class="grid-2">
        <div class="form-group"><label class="form-label">Precio</label><input type="number" name="precio" id="editPrecio" class="form-control" step="0.01" required></div>
        <div class="form-group"><label class="form-label">Stock</label><input type="number" name="stock" id="editStock" class="form-control"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Unidad</label>
        <select name="unidad" id="editUnidad" class="form-control">
          <option>pieza</option><option>saco</option><option>tonelada</option><option>m³</option><option>kg</option><option>litro</option><option>rollo</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Descripción</label><textarea name="descripcion" id="editDesc" class="form-control"></textarea></div>
      <button type="submit" class="btn btn-primary">Actualizar</button>
    </form>
  </div>
</div>

<script>
function editarProducto(p) {
  document.getElementById('editId').value     = p.id;
  document.getElementById('editNombre').value = p.nombre;
  document.getElementById('editPrecio').value = p.precio;
  document.getElementById('editStock').value  = p.stock;
  document.getElementById('editUnidad').value = p.unidad;
  document.getElementById('editDesc').value   = p.descripcion || '';
  document.getElementById('modalEditar').style.display = 'flex';
}
function cerrarModal() {
  document.getElementById('modalEditar').style.display = 'none';
}
</script>
<?php renderFooter(); ?>
