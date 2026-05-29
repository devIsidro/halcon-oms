<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    redirectByRole($_SESSION['user_rol']);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON u.rol_id = r.id WHERE u.email = ? AND u.activo = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['user_nombre'] = $user['nombre'];
            $_SESSION['user_email']  = $user['email'];
            $_SESSION['user_rol']    = $user['rol'];
            redirectByRole($user['rol']);
        } else {
            $error = 'Credenciales incorrectas.';
        }
    } else {
        $error = 'Por favor completa todos los campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Halcon OMS — Acceso</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-box">
    <div class="login-logo">
      <h1>Halcon OMS</h1>
      <p>Sistema de Gestión de Órdenes · Materiales de Construcción</p>
    </div>
    <div class="login-card">
      <h2>Iniciar sesión</h2>
      <p class="hint">Ingresa con tus credenciales asignadas</p>

      <?php if ($error): ?>
        <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="form-group">
          <label class="form-label">Correo electrónico</label>
          <input type="email" name="email" id="emailInput" class="form-control"
                 placeholder="usuario@halcon.com"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Contraseña</label>
          <input type="password" name="password" id="passInput" class="form-control"
                 placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:11px;">
          Entrar al sistema
        </button>
      </form>

      <div class="login-demo">
        <p>Cuentas de demostración</p>
        <div class="demo-accounts">
          <button onclick="setDemo('admin@halcon.com')">admin@halcon.com — Administrador</button>
          <button onclick="setDemo('vendedor@halcon.com')">vendedor@halcon.com — Vendedor</button>
          <button onclick="setDemo('almacen@halcon.com')">almacen@halcon.com — Almacén</button>
          <button onclick="setDemo('repartidor@halcon.com')">repartidor@halcon.com — Repartidor</button>
          <button onclick="setDemo('cliente@halcon.com')">cliente@halcon.com — Cliente</button>
        </div>
        <p style="margin-top:10px;color:var(--text3)">Contraseña: <code style="color:var(--accent);font-family:'DM Mono',monospace">password</code></p>
      </div>
    </div>
  </div>
</div>
<script>
function setDemo(email) {
  document.getElementById('emailInput').value = email;
  document.getElementById('passInput').value  = 'password';
}
</script>
</body>
</html>
