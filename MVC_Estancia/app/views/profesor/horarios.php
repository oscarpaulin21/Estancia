<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Mi horario (PDF)</title>
  <link rel="stylesheet" href="../public/css/profe_horarios.css">
</head>
<body>
<div class="wrap">
  <h1>Mi horario (PDF)</h1>

  <?php if (!empty($_SESSION['flash_ok'])): ?>
    <div class="alert ok"><?= htmlspecialchars($_SESSION['flash_ok']); unset($_SESSION['flash_ok']); ?></div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['flash_err'])): ?>
    <div class="alert err"><?= htmlspecialchars($_SESSION['flash_err']); unset($_SESSION['flash_err']); ?></div>
  <?php endif; ?>

  <div class="card">
    <h3 style="margin-top:0">Horario actual:</h3>
    <?php if (!empty($disp)): ?>
      <div class="row" style="justify-content:space-between">
        <div>
          <strong><?= htmlspecialchars($disp['archivo_nombre']) ?></strong>
          <span class="muted"> · <?= htmlspecialchars($disp['periodo']) ?></span>
        </div>
        <div class="actions">
          <?php if (!empty($disp_ver_url)): ?>
            <a class="btn btn-primary" target="_blank" href="<?= htmlspecialchars($disp_ver_url) ?>">Ver</a>
          <?php endif; ?>
          <a class="btn btn-danger" href="?action=prof.horario.del"
            onclick="return confirm('¿Eliminar el horario actual?');">Eliminar</a>

        </div>
      </div>

      <div style="margin-top:12px">
        <?php if (!empty($disp_file_exists) && !empty($disp_ver_url)): ?>
          <iframe src="<?= htmlspecialchars($disp_ver_url) ?>" title="Horario PDF"></iframe>
        <?php else: ?>
          <div class="muted">Archivo no disponible.</div>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="muted">Aún no has subido un horario.</div>
    <?php endif; ?>

    <hr style="border:none;border-top:1px solid var(--line);margin:16px 0">

    <form method="post" enctype="multipart/form-data" action="?action=prof.horario.save" class="row">
      <label class="filebox">
        <span class="fake">Seleccionar archivo (PDF)</span>
        <input type="file" name="pdf" accept="application/pdf" required>
      </label>
      <button class="btn btn-primary" type="submit">Subir</button>
      <a class="btn" href="?action=prof.home">Volver</a>
    </form>
    <p class="muted" style="margin-top:8px">Se almacenará bajo <code>/public/files/disp/&lt;PERIODO&gt;/</code>.</p>
  </div>
</div>
</body>
</html>
