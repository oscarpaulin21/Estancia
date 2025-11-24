<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Catálogo de asignaturas</title>
  <link rel="stylesheet" href="../public/css/admin.css">
  <style>
    .wrap{max-width:980px;margin:24px auto;padding:0 16px}
    .flash{padding:10px 12px;border-radius:8px;margin:10px 0;font-weight:600}
    .flash-ok{background:#dcfce7;border:1px solid #86efac;color:#166534}
    .flash-err{background:#fee2e2;border:1px solid #fecaca;color:#991b1b}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px}
    .row{display:flex;gap:10px;flex-wrap:wrap}
    .row>label{display:flex;flex-direction:column;gap:6px}
    input{padding:10px;border:1px solid #e5e7eb;border-radius:10px}
    .btn{border:0;border-radius:10px;padding:.6rem .9rem;font-weight:700;cursor:pointer}
    .btn-primary{background:#2563eb;color:#fff}
    .btn-light{background:#f1f5f9}
    .btn-danger{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
    table{width:100%;border-collapse:separate;border-spacing:0;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden}
    th,td{padding:10px 12px;border-bottom:1px solid #e5e7eb}
    thead th{background:#f8fafc;text-transform:uppercase;font-size:12px;letter-spacing:.02em}
    .num{text-align:right}
  </style>
</head>
<body>
<div class="wrap">
  <h1>Catálogo de asignaturas</h1>

  <?php if (!empty($_SESSION['flash_ok'])): ?>
    <p class="flash flash-ok"><?= htmlspecialchars($_SESSION['flash_ok']); unset($_SESSION['flash_ok']); ?></p>
  <?php endif; ?>
  <?php if (!empty($_SESSION['flash_err'])): ?>
    <p class="flash flash-err"><?= htmlspecialchars($_SESSION['flash_err']); unset($_SESSION['flash_err']); ?></p>
  <?php endif; ?>

  <div class="card" style="margin:10px 0 14px">
    <h3 style="margin:0 0 10px">Nueva asignatura</h3>
    <form class="row" method="post" action="?action=admin.asigs.add" autocomplete="off">
      <label><span>Clave</span><input name="clave" placeholder="Ej. PROG2" required></label>
      <label><span>Nombre</span><input name="nombre" placeholder="Ej. Programación II" required></label>
      <button class="btn btn-primary">Crear</button>
      <a class="btn btn-light" href="?action=admin.dashboard">← Volver</a>
    </form>
  </div>

  <div class="card">
    <h3 style="margin:0 0 10px">Listado</h3>
    <div class="table-responsive">
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Clave</th><th>Nombre</th><th class="num">Profesores</th><th>Acciones</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!empty($rows)): foreach ($rows as $r): ?>
          <tr>
            <td class="num"><?= (int)$r['id_asignatura'] ?></td>
            <td><?= htmlspecialchars($r['clave']) ?></td>
            <td><?= htmlspecialchars($r['nombre']) ?></td>
            <td class="num"><?= (int)$r['profesores'] ?></td>
            <td>
              <a class="btn btn-danger"
                 href="?action=admin.asigs.del&id=<?= (int)$r['id_asignatura'] ?>"
                 onclick="return confirm('Se eliminará del catálogo y de los profesores que la tengan. ¿Continuar?')">
                 Eliminar
              </a>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="5">(sin asignaturas)</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
