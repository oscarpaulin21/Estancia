<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Seguimiento de la solicitud</title>
  <style>
    :root{
      --bg:#f6f7fb; --card:#ffffff; --ink:#0f172a; --muted:#64748b; --line:#e5e7eb;
      --brand:#2563eb; --brand-700:#1d4ed8; --ok:#16a34a; --warn:#f59e0b; --danger:#ef4444;
      --radius:14px; --shadow:0 8px 24px rgba(2,6,23,.08);
    }
    *{box-sizing:border-box}
    html,body{margin:0;height:100%}
    body{
      font:14.5px/1.45 system-ui,-apple-system,Segoe UI,Roboto,Arial;
      color:var(--ink);
      background:
        radial-gradient(800px 400px at 10% -10%, #e8edff 0%, #f6f7fb 60%),
        radial-gradient(800px 400px at 110% 10%, #eef7ff 0%, #f6f7fb 60%);
      min-height:100%;
    }
    .wrap{max-width:980px;margin:28px auto;padding:0 16px}

    /* Header */
    .head{display:flex;gap:12px;align-items:baseline;justify-content:space-between;margin:0 0 10px}
    h1{font-size:24px;margin:0}
    .sub{color:var(--muted);margin:0 0 18px}

    /* Card */
    .card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:18px}
    .info{display:flex;flex-wrap:wrap;gap:10px;color:var(--muted);margin:0 0 12px}
    .info b{color:var(--ink)}
    .status{display:inline-block;border-radius:999px;padding:.25rem .6rem;font-size:.78rem;font-weight:600}
    .status--pend{background:#fff3cd;color:#7a5c00;border:1px solid #facc15}
    .status--ok  {background:#dcfce7;color:#166534;border:1px solid #86efac}
    .status--rech{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}

    /* Form grid */
    .field-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
    @media (max-width:740px){ .field-grid{grid-template-columns:1fr} }
    label small{display:block;color:var(--muted);margin:0 0 6px}
    input,textarea{width:100%;padding:11px 12px;border:1px solid var(--line);border-radius:10px;background:#fff;transition:border-color .15s,box-shadow .15s}
    input:focus,textarea:focus{outline:0;border-color:var(--brand);box-shadow:0 0 0 4px rgba(37,99,235,.12)}
    textarea{min-height:110px;resize:vertical}

    /* Actions */
    .actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
    .btn{appearance:none;border:0;border-radius:10px;padding:.7rem 1rem;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
    .btn-primary{background:var(--brand);color:#fff}
    .btn-primary:hover{background:var(--brand-700)}
    .btn-outline{background:#fff;border:1px solid var(--line);color:var(--ink)}
    .btn-outline:hover{border-color:#cbd5e1}
    .btn-ghost{background:#f1f5f9;color:#0f172a}
    .btn-ghost:hover{background:#e2e8f0}

    .sep{height:1px;background:var(--line);margin:14px 0}
    .muted{color:var(--muted)}

    /* Flash */
    .alert{margin:12px 0 16px;padding:10px 12px;border-radius:10px;font-weight:600;border:1px solid}
    .alert-ok{background:#ecfdf5;color:#065f46;border-color:#34d399}
    .alert-err{background:#fef2f2;color:#991b1b;border-color:#fca5a5}
  </style>
</head>
<body>
<div class="wrap">

  <?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
  <?php if (!empty($_SESSION['flash_ok']) || !empty($_SESSION['flash_err'])): ?>
    <div class="alert <?= !empty($_SESSION['flash_ok']) ? 'alert-ok' : 'alert-err' ?>">
      <?= htmlspecialchars($_SESSION['flash_ok'] ?? $_SESSION['flash_err']) ?>
    </div>
    <?php unset($_SESSION['flash_ok'], $_SESSION['flash_err']); ?>
  <?php endif; ?>

  <?php
    $estatus = strtoupper($sol['estatus'] ?? '');
    $stClass = ($estatus==='PENDIENTE') ? 'status--pend'
            : (in_array($estatus,['ACEPTADA','ACEPTADO']) ? 'status--ok'
            : (in_array($estatus,['RECHAZADA','RECHAZADO']) ? 'status--rech' : ''));
  ?>

  <div class="head">
    <h1>Seguimiento · Solicitud #<?= (int)$sol['id_solicitud'] ?></h1>
  </div>

  <p class="sub">
    <span class="info">
      <span>Alumno: <b><?= htmlspecialchars($sol['alumno']) ?></b></span> ·
      <span>Cuatrimestre: <b><?= htmlspecialchars($sol['cuatri_alumno'] ?? '-') ?></b></span>
      <?php if (!empty($sol['grupo_alumno'])): ?> ·
        <span>Grupo: <b><?= htmlspecialchars($sol['grupo_alumno']) ?></b></span>
      <?php endif; ?> ·
      <span>Asignatura: <b><?= htmlspecialchars($sol['asignatura']) ?></b></span> ·
      <span>Fecha: <b><?= htmlspecialchars($sol['fecha']) ?></b></span> ·
      <span>Hora: <b><?= htmlspecialchars(substr($sol['hora'],0,5)) ?></b></span> ·
      <span>Estatus: <span class="status <?= $stClass ?>"><?= htmlspecialchars($estatus) ?></span></span>
    </span>
  </p>

  <form class="card" method="post" action="?action=prof.seguimiento.save">
    <input type="hidden" name="id_solicitud" value="<?= (int)$sol['id_solicitud'] ?>">

    <div class="field-grid">
      <label><small>Cuatrimestre</small>
        <input type="number" name="cuatrimestre" min="1" max="12"
               value="<?= htmlspecialchars($det['cuatrimestre'] ?? '') ?>">
      </label>
      <label><small>Año</small>
        <input type="number" name="anio" min="2000" max="2100"
               value="<?= htmlspecialchars($det['anio'] ?? date('Y')) ?>">
      </label>

      <label><small>Hora de entrada</small>
        <input type="time" name="hora_entrada"
               value="<?= htmlspecialchars(substr($det['hora_entrada'] ?? '',0,5)) ?>">
      </label>
      <label><small>Hora de salida</small>
        <input type="time" name="hora_salida"
               value="<?= htmlspecialchars(substr($det['hora_salida'] ?? '',0,5)) ?>">
      </label>

      <label><small>Calificación P1</small>
        <input type="number" step="0.01" min="0" max="100" name="calificacion_p1"
               value="<?= htmlspecialchars($det['calificacion_p1'] ?? '') ?>">
      </label>
      <label><small>Total de horas (se calcula)</small>
        <input type="text" name="total_horas" value="<?= htmlspecialchars($det['total_horas'] ?? '') ?>" readonly>
      </label>
    </div>

    <div class="sep"></div>

    <label style="display:block"><small>Recomendaciones</small>
      <textarea name="recomendaciones"><?= htmlspecialchars($det['recomendaciones'] ?? '') ?></textarea>
    </label>

    <div class="actions">
      <button class="btn btn-primary" type="submit">Guardar seguimiento</button>
      <a class="btn btn-outline" href="?action=prof.seg.export&id=<?= (int)($sol['id_solicitud'] ?? 0) ?>">Exportar Excel</a>
      <a class="btn btn-ghost" href="?action=prof.solicitudes">Volver</a>
    </div>
  </form>

  <p class="muted" style="margin:10px 2px 0">🛈 El total de horas se calcula automáticamente al modificar entrada/salida (si cruza medianoche también se cuenta).</p>
</div>

<script>
  // Autocerrar flash
  setTimeout(()=>{ const a=document.querySelector('.alert'); if(a) a.style.display='none'; }, 2500);

  // Recalcular total de horas
  const he=document.querySelector('[name=hora_entrada]');
  const hs=document.querySelector('[name=hora_salida]');
  const th=document.querySelector('[name=total_horas]');

  function toMinutes(v){ if(!v) return null; const [h,m]=v.split(':').map(Number); return (isNaN(h)||isNaN(m))?null:(h*60+m); }
  function calc(){
    const e=toMinutes(he.value), s=toMinutes(hs.value);
    if(e===null || s===null){ th.value=''; return; }
    let mins=s-e; if(mins<0) mins+=24*60; th.value=(mins/60).toFixed(2);
  }
  he?.addEventListener('input',calc);
  hs?.addEventListener('input',calc);
  calc();
</script>
</body>
</html>
