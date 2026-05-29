<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/layout.php';
requireLogin();

$db   = getDB();
$user = currentUser();
$msg  = '';
$error = '';

$ordenId = (int)($_GET['orden_id'] ?? $_POST['orden_id'] ?? 0);
$orden   = null;
if ($ordenId) {
    $stmt = $db->prepare("SELECT o.*, u.nombre AS cliente_nombre FROM ordenes o JOIN usuarios u ON o.cliente_id=u.id WHERE o.id=?");
    $stmt->execute([$ordenId]);
    $orden = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ordenId && isset($_FILES['evidencia'])) {
    $files  = $_FILES['evidencia'];
    $desc   = trim($_POST['descripcion'] ?? '');
    $allowed = ['jpg','jpeg','png','gif','webp','pdf'];
    $uploaded = 0;

    $names = is_array($files['name']) ? $files['name'] : [$files['name']];
    $tmps  = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
    $errors= is_array($files['error']) ? $files['error'] : [$files['error']];

    foreach ($names as $i => $name) {
        if ($errors[$i] !== UPLOAD_ERR_OK) continue;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) continue;

        $newName = 'ev_' . $ordenId . '_' . time() . '_' . $i . '.' . $ext;
        $dest    = __DIR__ . '/../../uploads/evidencia/' . $newName;

        if (move_uploaded_file($tmps[$i], $dest)) {
            $tipo = in_array($ext, ['jpg','jpeg','png','gif','webp']) ? 'foto' : 'documento';
            $db->prepare("INSERT INTO evidencias (orden_id, archivo, tipo, descripcion) VALUES (?,?,?,?)")
               ->execute([$ordenId, $newName, $tipo, $desc]);
            $uploaded++;
        }
    }
    $msg = $uploaded > 0 ? "Se subieron {$uploaded} archivo(s) correctamente." : '';
    if (!$uploaded) $error = 'No se pudieron subir los archivos. Verifica el formato.';
}

$evidencias = $ordenId ? $db->prepare("SELECT * FROM evidencias WHERE orden_id=? ORDER BY uploaded_at DESC") : null;
if ($evidencias) { $evidencias->execute([$ordenId]); $evidencias = $evidencias->fetchAll(); }

$navItems = [
  ['href' => 'views/repartidor/dashboard.php',    'icon' => icon('dashboard'), 'label' => 'Dashboard'],
  ['href' => 'views/repartidor/subir_evidencia.php','icon' => icon('upload'),   'label' => 'Subir evidencia'],
];

if ($user['rol'] !== 'repartidor') {
    $navItems = [
      ['href' => 'views/admin/dashboard.php', 'icon' => icon('dashboard'), 'label' => 'Dashboard'],
      ['href' => 'views/admin/ordenes.php',   'icon' => icon('orders'),    'label' => 'Órdenes'],
    ];
}

renderHead('Evidencias');
renderSidebar($user, $navItems);
renderTopbar('Subir Evidencia', $orden ? 'Orden: ' . $orden['folio'] : 'Selecciona una orden');
?>
<div class="content">
  <?php if ($msg): ?><div class="alert alert-success"><?= icon('check') ?> <?= $msg ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="grid-2" style="align-items:start;">
    <div class="card">
      <div class="card-title mb-4">Subir archivos</div>

      <?php if (!$orden): ?>
        <div class="form-group">
          <label class="form-label">Seleccionar orden</label>
          <form method="GET">
            <input type="number" name="orden_id" class="form-control" placeholder="ID de la orden" min="1">
            <button type="submit" class="btn btn-primary mt-4">Cargar</button>
          </form>
        </div>
      <?php else: ?>
        <div style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;padding:14px;margin-bottom:20px;">
          <div class="folio mb-4"><?= $orden['folio'] ?></div>
          <div class="text-sm text-muted"><?= htmlspecialchars($orden['cliente_nombre']) ?></div>
          <div class="text-sm text-muted"><?= htmlspecialchars($orden['direccion_entrega']) ?></div>
          <span class="badge badge-<?= $orden['estado'] ?>" style="margin-top:8px;"><?= estadoLabel($orden['estado']) ?></span>
        </div>

        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="orden_id" value="<?= $ordenId ?>">
          <div class="form-group">
            <label class="form-label">Archivos de evidencia *</label>
            <div id="dropzone" style="
              border: 2px dashed var(--border);
              border-radius: 10px;
              padding: 40px 20px;
              text-align: center;
              cursor: pointer;
              transition: all .2s;
              color: var(--text3);
            ">
              <?= icon('upload') ?>
              <p style="margin-top:12px;font-size:14px;">Arrastra archivos aquí o</p>
              <label style="color:var(--accent);cursor:pointer;font-weight:600;">
                haz clic para seleccionar
                <input type="file" name="evidencia[]" id="fileInput" multiple accept="image/*,.pdf" style="display:none;" onchange="updateFileList(this)">
              </label>
              <p style="font-size:11px;margin-top:8px;">JPG, PNG, GIF, WEBP o PDF · Máx 10MB</p>
            </div>
            <div id="fileList" style="margin-top:10px;"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Descripción</label>
            <textarea name="descripcion" class="form-control" placeholder="Ej: Cliente firmó de recibido"></textarea>
          </div>
          <button type="submit" class="btn btn-primary"><?= icon('upload') ?> Subir evidencia</button>
          <a href="<?= rootUrl($user['rol'] === 'repartidor' ? 'views/repartidor/dashboard.php' : 'views/admin/orden_detalle.php') . ($user['rol'] !== 'repartidor' ? '?id='.$ordenId : '') ?>" class="btn btn-outline" style="margin-left:8px;">Cancelar</a>
        </form>
      <?php endif; ?>
    </div>

    <!-- Evidencias existentes -->
    <?php if ($evidencias): ?>
    <div class="card">
      <div class="card-title mb-4">Evidencias de esta orden (<?= count($evidencias) ?>)</div>
      <?php if (empty($evidencias)): ?>
        <div class="empty-state"><?= icon('upload') ?><p>Sin evidencias aún</p></div>
      <?php else: ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <?php foreach ($evidencias as $ev): ?>
          <?php $ext = strtolower(pathinfo($ev['archivo'], PATHINFO_EXTENSION)); $isImg = in_array($ext,['jpg','jpeg','png','gif','webp']); ?>
          <div style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;overflow:hidden;">
            <?php if ($isImg): ?>
              <img src="<?= rootUrl('uploads/evidencia/' . htmlspecialchars($ev['archivo'])) ?>" style="width:100%;display:block;aspect-ratio:4/3;object-fit:cover;">
            <?php else: ?>
              <div style="height:100px;display:flex;align-items:center;justify-content:center;color:var(--text3);flex-direction:column;gap:6px;">
                <?= icon('invoice') ?>
                <span style="font-size:11px;">PDF</span>
              </div>
            <?php endif; ?>
            <div style="padding:8px;">
              <div style="font-size:10px;color:var(--text3);font-family:'DM Mono',monospace;"><?= date('d/m/Y H:i', strtotime($ev['uploaded_at'])) ?></div>
              <?php if ($ev['descripcion']): ?><div style="font-size:12px;color:var(--text2);margin-top:4px;"><?= htmlspecialchars($ev['descripcion']) ?></div><?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
const dz = document.getElementById('dropzone');
if (dz) {
  dz.addEventListener('dragover', e => { e.preventDefault(); dz.style.borderColor = 'var(--accent)'; });
  dz.addEventListener('dragleave', () => { dz.style.borderColor = 'var(--border)'; });
  dz.addEventListener('drop', e => {
    e.preventDefault();
    dz.style.borderColor = 'var(--border)';
    const input = document.getElementById('fileInput');
    input.files = e.dataTransfer.files;
    updateFileList(input);
  });
}

function updateFileList(input) {
  const list = document.getElementById('fileList');
  list.innerHTML = '';
  Array.from(input.files).forEach(f => {
    const div = document.createElement('div');
    div.style.cssText = 'padding:6px 10px;background:var(--bg3);border:1px solid var(--border);border-radius:6px;font-size:12px;color:var(--text2);margin-top:4px;display:flex;justify-content:space-between;';
    div.innerHTML = `<span>📎 ${f.name}</span><span style="color:var(--text3)">${(f.size/1024/1024).toFixed(2)} MB</span>`;
    list.appendChild(div);
  });
}
</script>
<?php renderFooter(); ?>
