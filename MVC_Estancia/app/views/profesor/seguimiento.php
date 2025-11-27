<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Seguimiento de la solicitud</title>
  <link rel="stylesheet" href="../public/css/profe_seguimiento.css">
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
