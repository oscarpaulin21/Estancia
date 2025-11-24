<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Horario · <?= htmlspecialchars($profe['nombre']) ?></title>
  <link rel="stylesheet" href="../public/css/alu_horarios.css">
</head>
<body>
  <div class="wrap">
    <h1>Horario de <?= htmlspecialchars($profe['nombre']) ?></h1>

    <?php if (empty($horario) || empty($horario['archivo_ruta'])): ?>
      <div class="flash err">Este profesor aún no ha subido su horario.</div>
      <p><a class="btn btn-ghost" href="?action=alu.horarios">Volver</a></p>
    <?php else: ?>
      <div class="card">
        <div class="meta">
          <div><strong><?= htmlspecialchars($horario['archivo_nombre'] ?? basename($horario['archivo_ruta'])) ?></strong></div>
          <div class="muted">
            <?= htmlspecialchars($horario['anio'] ?? '-') ?>
            <?php if (!empty($horario['periodo'])): ?>· <?= htmlspecialchars($horario['periodo']) ?><?php endif; ?>
            <?php if (!empty($horario['subido_en'])): ?>· Subido: <?= htmlspecialchars($horario['subido_en']) ?><?php endif; ?>
          </div>
          <div class="actions">
            <a class="btn btn-ghost" href="<?= htmlspecialchars($horario['archivo_ruta']) ?>" target="_blank" rel="noopener">Abrir en pestaña</a>
            <a class="btn btn-primary" href="<?= htmlspecialchars($horario['archivo_ruta']) ?>" download>Descargar</a>
          </div>
        </div>

        <div class="viewer">
          <embed src="<?= htmlspecialchars($horario['archivo_ruta']) ?>#toolbar=1"
                 type="application/pdf" class="pdf-viewer">
        </div>
      </div>

      <p><a class="btn btn-ghost" href="?action=alu.horarios">Volver</a></p>
    <?php endif; ?>
  </div>
</body>
</html>
