<!DOCTYPE html><html lang="es"><meta charset="utf-8">
<head>
  <title>Alumno · Historial</title>
  <style>
    :root{--bg:#f7f7fb;--card:#fff;--ink:#111827;--mut:#6b7280;--line:#e5e7eb;--ok:#2563eb;--okh:#1e4fc2;--dang:#ef4444;--danh:#dc2626}
    *{box-sizing:border-box} body{margin:24px;background:var(--bg);color:var(--ink);font:14px/1.45 system-ui,Segoe UI,Roboto,Arial}
    .wrap{max-width:1000px;margin:auto}
    h2{margin:0 0 8px}.sub{color:var(--mut);margin:0 0 16px}
    .card{background:var(--card);border:1px solid var(--line);border-radius:12px;box-shadow:0 6px 20px rgba(0,0,0,.05);padding:16px}
    .filters{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:10px;margin-bottom:12px}
    label{font-weight:600;font-size:13px}
    input,select{width:100%;padding:10px;border:1px solid var(--line);border-radius:10px;margin-top:6px}
    table{width:100%;border-collapse:separate;border-spacing:0;border:1px solid var(--line);border-radius:10px;overflow:hidden}
    th,td{padding:10px 12px;border-bottom:1px solid var(--line);text-align:left}
    thead th{background:#f3f4f6;font-size:12px;text-transform:uppercase;color:#374151;letter-spacing:.02em}
    tbody tr:last-child td{border-bottom:0}
    .actions{display:flex;gap:6px}
    .btn{appearance:none;border:0;border-radius:10px;padding:8px 12px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block}
    .btn-outline{background:#fff;border:1px solid var(--line);color:#111}
    .btn-danger{background:var(--dang);color:#fff}.btn-danger:hover{background:var(--danh)}
    .btn-primary{background:var(--ok);color:#fff}.btn-primary:hover{background:var(--okh)}
    .top{display:flex;justify-content:space-between;align-items:center;margin:0 0 12px}
    .msg{margin:0 0 12px;padding:10px;border-radius:10px}
    .ok{background:#ecfdf5;border:1px solid #bbf7d0;color:#065f46}
    .error{background:#fee2e2;border:1px solid #fecaca;color:#7f1d1d}
  </style>
</head>
<body>
<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<div class="wrap">
  <div class="top">
    <div>
      <h2>Historial de asesorías</h2>
      <p class="sub">Filtra por estatus y fechas.</p>
    </div>
    <div>
      <a class="btn btn-outline" href="?action=alumno.home">« Volver</a>
      <!-- Placeholder export (impleméntalo cuando gustes) -->
      <a class="btn btn-primary" href="#" onclick="alert('Exportar pendiente');return false;">Exportar</a>
    </div>
  </div>

  <?php if(!empty($_SESSION['ok'])): ?>
    <div class="msg ok"><?= htmlspecialchars($_SESSION['ok']); unset($_SESSION['ok']); ?></div>
  <?php endif; ?>
  <?php if(!empty($_SESSION['error'])): ?>
    <div class="msg error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
  <?php endif; ?>

  <div class="card">
    <form method="get" action="">
      <input type="hidden" name="action" value="alumno.hist">
      <div class="filters">
        <div>
          <label>Estatus</label>
          <?php $est = $_GET['estatus'] ?? 'TODOS'; ?>
          <select name="estatus">
            <option value="TODOS"    <?= $est==='TODOS'?'selected':'' ?>>TODOS</option>
            <option value="PENDIENTE"<?= $est==='PENDIENTE'?'selected':'' ?>>PENDIENTE</option>
            <option value="ACEPTADA" <?= $est==='ACEPTADA'?'selected':'' ?>>ACEPTADA</option>
            <option value="RECHAZADA"<?= $est==='RECHAZADA'?'selected':'' ?>>RECHAZADA</option>
          </select>
        </div>
        <div>
          <label>Desde</label>
          <input type="date" name="desde" value="<?= htmlspecialchars($_GET['desde'] ?? date('Y-m-01')) ?>">
        </div>
        <div>
          <label>Hasta</label>
          <input type="date" name="hasta" value="<?= htmlspecialchars($_GET['hasta'] ?? date('Y-m-d')) ?>">
        </div>
        <div style="align-self:end">
          <button class="btn btn-primary" type="submit">Aplicar</button>
        </div>
      </div>
    </form>

    <table>
      <thead><tr><th>Fecha</th><th>Hora</th><th>Asignatura</th><th>Profesor</th><th>Estatus</th><th>Acciones</th></tr></thead>
      <tbody>
        <?php if(!empty($rows)): foreach($rows as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['fecha']) ?></td>
            <td><?= htmlspecialchars($r['hora']) ?></td>
            <td><?= htmlspecialchars($r['asignatura']) ?></td>
            <td><?= htmlspecialchars($r['profesor']) ?></td>
            <td><?= htmlspecialchars($r['estatus']) ?></td>
            <td class="actions">
              <?php if($r['estatus']==='PENDIENTE'): ?>
                <form method="post" action="?action=alumno.cancel" onsubmit="return confirm('¿Cancelar esta solicitud?');">
                  <input type="hidden" name="id" value="<?= (int)$r['id_solicitud'] ?>">
                  <button class="btn btn-danger" type="submit">Cancelar</button>
                </form>
              <?php else: ?>
                —
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="6">No hay registros con esos filtros.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body></html>
