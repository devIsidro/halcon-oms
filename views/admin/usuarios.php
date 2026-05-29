<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireRole(['admin']);

$db   = getDB();
$user = currentUser();
$msg  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'create') {
    $nombre   = trim($_POST['nombre']);
    $email    = trim($_POST['email']);
    $pass     = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $rolId    = (int)$_POST['rol_id'];
    if ($nombre && $email && $rolId) {
        try {
            $db->prepare("INSERT INTO usuarios (nombre, email, password, rol_id) VALUES (?,?,?,?)")
               ->execute([$nombre, $email, $pass, $rolId]);
            $msg = 'Usuario creado exitosamente.';
        } catch (Exception $e) { $msg = 'Error: el email ya está registrado.'; }
    }
}

if (isset($_GET['toggle'])) {
    $uid = (int)$_GET['toggle'];
    $db->prepare("UPDATE usuarios SET activo = 1 - activo WHERE id = ? AND id != 1")->execute([$uid]);
    header('Location: usuarios.php'); exit;
}

$usuarios = $db->query("SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON u.rol_id = r.id ORDER BY u.id")->fetchAll();
$roles    = $db->query("SELECT * FROM roles ORDER BY id")->fetchAll();

$navItems = [
  ['href' => 'views/admin/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Dashboard'],
  ['section' => 'Gestión'],
  ['href' => 'views/admin/ordenes.php',   'icon' => icon('orders'),    'label' => 'Órdenes'],
  ['href' => 'views/admin/productos.php', 'icon' => icon('products'),  'label' => 'Productos'],
  ['href' => 'views/admin/usuarios.php',  'icon' => icon('users'),     'label' => 'Usuarios'],
];

renderHead('Usuarios');
renderSidebar($user, $navItems);
renderTopbar('Gestión de Usuarios', count($usuarios) . ' usuarios registrados');
?>
<div class="content">
  <?php if ($msg): ?><div class="alert alert-success"><?= icon('check') ?> <?= htmlspecialchars($msg) ?></div><?php endif; ?>

  <div class="grid-2 mb-6" style="align-items:start;">
    <div class="card">
      <div class="card-title mb-4">Nuevo usuario</div>
      <form method="POST">
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label class="form-label">Nombre completo *</label><input type="text" name="nombre" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Contraseña *</label><input type="password" name="password" class="form-control" required></div>
        <div class="form-group">
          <label class="form-label">Rol *</label>
          <select name="rol_id" class="form-control" required>
            <option value="">Seleccionar...</option>
            <?php foreach ($roles as $r): ?>
              <option value="<?= $r['id'] ?>"><?= rolLabel($r['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Crear usuario</button>
      </form>
    </div>

    <div class="card">
      <div class="card-title mb-4">Usuarios del sistema</div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Nombre</th><th>Email</th><th>Rol</th><th>Estado</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr>
              <td style="font-weight:500;"><?= htmlspecialchars($u['nombre']) ?></td>
              <td class="text-muted folio"><?= htmlspecialchars($u['email']) ?></td>
              <td><span class="badge badge-confirmada"><?= rolLabel($u['rol']) ?></span></td>
              <td>
                <?php if ($u['activo']): ?>
                  <span style="color:var(--success);font-size:12px;">● Activo</span>
                <?php else: ?>
                  <span style="color:var(--danger);font-size:12px;">● Inactivo</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($u['id'] != 1): ?>
                <a href="?toggle=<?= $u['id'] ?>" class="btn <?= $u['activo'] ? 'btn-danger' : 'btn-success' ?> btn-sm">
                  <?= $u['activo'] ? 'Desactivar' : 'Activar' ?>
                </a>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
