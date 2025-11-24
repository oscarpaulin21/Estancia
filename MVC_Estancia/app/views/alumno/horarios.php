<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Horarios de profesores</title>
  <link rel="stylesheet" href="../public/css/alumno.css">
  <style>
    .wrap{max-width:980px;margin:32px auto;padding:0 16px}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px}
    .table{width:100%;border-collapse:collapse}
    .table th,.table td{padding:10px 12px;border-bottom:1px solid #eef0f2;text-align:left}
    .table thead th{background:#f5f7fb;font-weight:600}
    .btn{display:inline-block;padding:6px 10px;border-radius:8px;border:1px solid #d0d7e2;text-decoration:none}
    .btn-primary{border-color:#2563eb;background:#2563eb;color:#fff}
  </style>
</head>
<body>
  <div class="wrap">
    <h1>Horarios de profesores</h1>
    <div class="card">
      <table class="table">
        <thead>
          <tr>
            <th>Profesor</th>
            <th>Periodo</th>
            <th>Subido</th>
            <th>Acción</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($profes)): ?>
            <tr><td colspan="4">No hay horarios cargados.</td></tr>
          <?php else: foreach ($profes as $p): ?>
            <tr>
              <td><?= htmlspecialchars($p['nombre']) ?></td>
              <td><?= htmlspecialchars($p['periodo'] ?? '-') ?></td>
              <td><?= htmlspecialchars($p['subido_en'] ?? '-') ?></td>
              <td>
                <?php if (!empty($p['id_disp'])): ?>
                  <a class="btn btn-primary" href="?action=alu.horario.ver&id_profesor=<?= (int)$p['id_usuario'] ?>">Ver PDF</a>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <p style="margin-top:16px"><a class="btn" href="?action=alu.home">Volver</a></p>
  </div>
</body>
</html>
