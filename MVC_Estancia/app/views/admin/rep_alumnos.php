<?php
/* ---------- Helpers CSV (igual que tenías) ---------- */
function csvAlumnos($rows){
  $out = fopen('php://temp', 'r+');
  fputcsv($out, ['Año','Cuatrimestre','Alumnos con solicitud','Aceptadas','Rechazadas','Pendientes','Sesiones con asistencia','Alumnos que asistieron','% Asistieron']);
  foreach($rows as $r){
    fputcsv($out, [
      $r['anio'],$r['cuatrimestre'],$r['alumnos_con_solicitud'],
      $r['total_aceptadas'],$r['total_rechazadas'],$r['total_pendientes'],
      $r['sesiones_con_asistencia'],$r['alumnos_asistieron'],
      $r['pct_alumnos_asistieron']
    ]);
  }
  rewind($out);
  return stream_get_contents($out);
}

/* ---------- Variables del controller ---------- */
$rows            = $rows            ?? [];
$topAsignaturas  = $topAsignaturas  ?? [];
$anio            = $anio            ?? ($_GET['anio'] ?? '');
$cuat            = $cuat            ?? ($_GET['cua']  ?? '');
$forPdf          = isset($forPdf) ? (bool)$forPdf : false;

/* QS para export links */
$qs = ($anio!=='' || $cuat!=='') ? ('&anio='.urlencode($anio).'&cuatri='.urlencode($cuat)) : '';

/* Datos para gráficas (web) y barras CSS (PDF) */
$labels = []; $acc=[]; $rej=[]; $pen=[]; $totResumen=[];
foreach ($rows as $r){
  $labels[] = $r['anio'].' '.$r['cuatrimestre'];
  $acc[]    = (int)$r['total_aceptadas'];
  $rej[]    = (int)$r['total_rechazadas'];
  $pen[]    = (int)$r['total_pendientes'];
  $totResumen[] = (int)$r['total_aceptadas'] + (int)$r['total_rechazadas'] + (int)$r['total_pendientes'];
}
$topLabels=[]; $topVals=[];
foreach ($topAsignaturas as $t){
  $topLabels[] = $t['asignatura'];
  $topVals[]   = (int)$t['solicitudes'];
}
$maxTop = max($topVals ?: [1]);

/* Mini-resumen (totales sencillos) */
$totAcep = array_sum(array_map(fn($x)=>(int)$x['total_aceptadas'],   $rows));
$totRech = array_sum(array_map(fn($x)=>(int)$x['total_rechazadas'],  $rows));
$totPend = array_sum(array_map(fn($x)=>(int)$x['total_pendientes'],  $rows));
$totSes  = array_sum(array_map(fn($x)=>(int)$x['sesiones_con_asistencia'], $rows));
$totAlum = array_sum(array_map(fn($x)=>(int)$x['alumnos_con_solicitud'],   $rows));
$totSol  = $totAcep + $totRech + $totPend;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reporte de Alumnos</title>

  <?php if (!$forPdf): ?>
    <!-- Hoja de estilos normal (web) -->
    <link rel="stylesheet" href="../public/css/rep_alumnos.css">
    <!-- Chart.js solo en web -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
  <?php endif; ?>

  <style>
    /* Estilos base mínimos (válidos en web y PDF) */
    *{box-sizing:border-box}
    body{font:14.5px/1.45 system-ui,-apple-system,Segoe UI,Roboto,Arial;color:#0f172a;margin:0;background:#f6f7fb}
    .wrap{max-width:1100px;margin:18px auto;padding:0 16px}
    .p-3{padding:16px}.mb-3{margin-bottom:14px}.flex{display:flex}.gap-2{gap:8px}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 8px 24px rgba(2,6,23,.08)}
    .titlebar{display:flex;justify-content:space-between;align-items:center;gap:10px;margin:6px 0 14px}
    .form-control{width:200px;padding:10px 12px;border:1px solid #e5e7eb;border-radius:10px}
    .btn{appearance:none;border:0;border-radius:10px;padding:.6rem .9rem;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
    .btn-primary{background:#2563eb;color:#fff}
    .btn-outline-secondary{background:#fff;border:1px solid #e5e7eb;color:#0f172a}
    .btn-light{background:#f1f5f9;border:1px solid #e5e7eb}
    .muted{color:#64748b}
    .table-responsive{width:100%;overflow:auto}
    .table{width:100%;border-collapse:separate;border-spacing:0;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden}
    .table th,.table td{padding:10px 12px;border-bottom:1px solid #e5e7eb;white-space:nowrap}
    .table thead th{background:#f3f4f6;text-transform:uppercase;font-size:12px;letter-spacing:.02em;color:#374151}
    .table tbody tr:last-child td{border-bottom:0}
    .table-hover tbody tr:hover{background:#f9fafb}
    .table-sm th,.table-sm td{padding:8px 10px}
    .num{text-align:right}
    .kmini{width:100%;border-collapse:separate;border-spacing:0;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden}
    .kmini th,.kmini td{padding:8px 10px;border-bottom:1px solid #e5e7eb}
    .kmini thead th{background:#f3f4f6;font-size:12px;letter-spacing:.02em;text-transform:uppercase;color:#374151}
    .kmini tbody tr:last-child td{border-bottom:0}

    /* Fallback de barras SOLO para PDF (mPDF friendly) */
    <?php if ($forPdf): ?>
      .bar-wrap{display:flex;align-items:center;gap:10px;margin:6px 0}
      .bar-label{min-width:150px}
      .stack-track{flex:1;height:16px;background:#eef2f7;border-radius:8px;overflow:hidden;border:1px solid #dbe1ea;display:flex}
      .stack-a{background:#16a34a}.stack-r{background:#ef4444}.stack-p{background:#f59e0b}
      .bar-track{flex:1;height:16px;background:#eef2f7;border-radius:8px;overflow:hidden;border:1px solid #dbe1ea}
      .bar-fill{height:100%;background:#2563eb}
    <?php endif; ?>
  </style>
</head>
<body>
<div class="wrap">

  <h2 style="margin:0 0 10px">Reporte de Alumnos</h2>

  <?php if (!$forPdf): ?>
    <!-- Filtros (web) -->
    <div class="card p-3 mb-3">
      <form method="get" class="flex gap-2" style="flex-wrap:wrap">
        <input type="hidden" name="action" value="rep_alumnos">
        <input class="form-control" type="number" name="anio" placeholder="Año" value="<?= htmlspecialchars($anio) ?>">
        <input class="form-control" type="text"   name="cua"  placeholder="Cuatrimestre (1|2|3 o Ene-Abr/May-Ago/Sep-Dic)" value="<?= htmlspecialchars($cuat) ?>">
        <button class="btn btn-primary">Aplicar</button>
      </form>
    </div>
  <?php else: ?>
    <p class="muted">Periodo: <?= ($anio!=='') ? 'Año '.$anio : 'Todos' ?> <?= ($cuat!=='') ? '· Cuat '.$cuat : '' ?></p>
  <?php endif; ?>

  <!-- Visualización / Export -->
  <div class="card p-3 mb-3">
    <div class="titlebar">
      <h5 class="m-0">Visualización</h5>
      <?php if (!$forPdf): ?>
      <div class="flex gap-2">
        <a class="btn btn-outline-secondary"
           href="data:text/csv;charset=utf-8,<?= urlencode(csvAlumnos($rows)) ?>"
           download="reporte_alumnos.csv">Exportar CSV</a>
        <a class="btn btn-outline-secondary" href="?action=rep_alumnos.xlsx<?= $qs ?>">Exportar Excel</a>
        <a class="btn btn-outline-secondary" href="?action=rep_alumnos.pdf<?= $qs ?>">Exportar PDF</a>
        <a class="btn btn-light" href="?action=admin.dashboard">← Volver</a>
      </div>
      <?php endif; ?>
    </div>

    <?php if (!$forPdf): ?>
      <!-- Canvas para Chart.js (web) -->
      <div class="table-responsive" style="padding:6px 0">
        <canvas id="chartResumen" height="120"></canvas>
      </div>
      <div class="table-responsive" style="padding:12px 0 0">
        <canvas id="chartTop" height="130"></canvas>
      </div>
    <?php else: ?>
      <!-- Barras CSS (PDF) -->
      <h6 style="margin:0 0 6px">Resumen (barras apiladas)</h6>
      <?php foreach ($rows as $i=>$r):
        $t  = max(1, $totResumen[$i] ?? 0);
        $pa = round(100 * (($r['total_aceptadas']  ?? 0) / $t), 2);
        $pr = round(100 * (($r['total_rechazadas'] ?? 0) / $t), 2);
        $pp = round(100 * (($r['total_pendientes'] ?? 0) / $t), 2);
      ?>
        <div class="bar-wrap">
          <div class="bar-label"><?= htmlspecialchars($r['anio'].' '.$r['cuatrimestre']) ?></div>
          <div class="stack-track">
            <div class="stack-a" style="width:<?= $pa ?>%"></div>
            <div class="stack-r" style="width:<?= $pr ?>%"></div>
            <div class="stack-p" style="width:<?= $pp ?>%"></div>
          </div>
        </div>
      <?php endforeach; ?>

      <h6 style="margin:12px 0 6px">Top asignaturas (barras)</h6>
      <?php foreach ($topAsignaturas as $t):
        $pct = $maxTop ? round(100 * ($t['solicitudes'] / $maxTop), 2) : 0;
      ?>
        <div class="bar-wrap">
          <div class="bar-label"><?= htmlspecialchars($t['asignatura']) ?></div>
          <div class="bar-track"><div class="bar-fill" style="width:<?= $pct ?>%"></div></div>
          <div style="min-width:36px;text-align:right"><?= (int)$t['solicitudes'] ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Mini-resumen (la tablita que faltaba) -->
  <div class="card p-3 mb-3">
    <div class="titlebar"><h5 class="m-0">Mini-resumen</h5></div>
    <div class="table-responsive">
      <table class="kmini">
        <thead><tr><th>Métrica</th><th class="num">Total</th></tr></thead>
        <tbody>
          <tr><td>Alumnos con solicitud (suma por periodo)</td><td class="num"><?= $totAlum ?></td></tr>
          <tr><td>Solicitudes aceptadas</td>   <td class="num"><?= $totAcep ?></td></tr>
          <tr><td>Solicitudes rechazadas</td>  <td class="num"><?= $totRech ?></td></tr>
          <tr><td>Solicitudes pendientes</td>  <td class="num"><?= $totPend ?></td></tr>
          <tr><td>Solicitudes totales</td>     <td class="num"><?= $totSol  ?></td></tr>
          <tr><td>Sesiones con asistencia</td> <td class="num"><?= $totSes  ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Resumen por cuatrimestre (tabla) -->
  <div class="card p-3">
    <div class="titlebar"><h5 class="m-0">Resumen por cuatrimestre</h5></div>
    <div class="table-responsive">
      <table class="table table-sm table-hover">
        <thead>
          <tr>
            <th>Año</th><th>Cuat.</th><th>Alum. c/solicitud</th>
            <th>Aceptadas</th><th>Rechazadas</th><th>Pendientes</th>
            <th>Sesiones c/asistencia</th><th>Alumnos asistieron</th><th>% Asistieron</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($rows)): foreach ($rows as $r): ?>
            <tr>
              <td class="num"><?= (int)$r['anio'] ?></td>
              <td><?= htmlspecialchars($r['cuatrimestre']) ?></td>
              <td class="num"><?= (int)$r['alumnos_con_solicitud'] ?></td>
              <td class="num"><?= (int)$r['total_aceptadas'] ?></td>
              <td class="num"><?= (int)$r['total_rechazadas'] ?></td>
              <td class="num"><?= (int)$r['total_pendientes'] ?></td>
              <td class="num"><?= (int)$r['sesiones_con_asistencia'] ?></td>
              <td class="num"><?= (int)$r['alumnos_asistieron'] ?></td>
              <td class="num"><?= number_format((float)$r['pct_alumnos_asistieron'], 2) ?>%</td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="9">Sin datos para los filtros seleccionados.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Top asignaturas (tabla) -->
  <div class="card p-3" style="margin-top:14px">
    <div class="titlebar"><h5 class="m-0">Top asignaturas con mayor demanda</h5></div>
    <div class="table-responsive">
      <table class="table table-sm table-hover">
        <thead>
          <tr><th>Asignatura</th><th class="num">Solicitudes</th><th class="num">Aceptadas</th><th class="num">Rechazadas</th></tr>
        </thead>
        <tbody>
          <?php if (!empty($topAsignaturas)): foreach ($topAsignaturas as $t): ?>
            <tr>
              <td><?= htmlspecialchars($t['asignatura']) ?></td>
              <td class="num"><?= (int)$t['solicitudes'] ?></td>
              <td class="num"><?= (int)$t['aceptadas']   ?></td>
              <td class="num"><?= (int)$t['rechazadas']  ?></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="4">Sin datos para estos filtros.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php if (!$forPdf): ?>
<script>
  const labels = <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>;
  const acc    = <?= json_encode($acc) ?>;
  const rej    = <?= json_encode($rej) ?>;
  const pen    = <?= json_encode($pen) ?>;
  const topL   = <?= json_encode($topLabels, JSON_UNESCAPED_UNICODE) ?>;
  const topV   = <?= json_encode($topVals) ?>;

  if (labels.length) {
    new Chart(document.getElementById('chartResumen'), {
      type: 'bar',
      data: { labels, datasets: [
        { label:'Aceptadas',   data: acc, borderWidth:1, stack:'s' },
        { label:'Rechazadas',  data: rej, borderWidth:1, stack:'s' },
        { label:'Pendientes',  data: pen, borderWidth:1, stack:'s' },
      ]},
      options: {
        responsive:true, maintainAspectRatio:false,
        scales:{ x:{ stacked:true }, y:{ stacked:true, beginAtZero:true } },
        plugins:{ legend:{ position:'bottom' } }
      }
    });
  }

  if (topL.length) {
    new Chart(document.getElementById('chartTop'), {
      type: 'bar',
      data: { labels: topL, datasets: [{ label:'Solicitudes', data: topV, borderWidth:1 }] },
      options: {
        indexAxis:'y', responsive:true, maintainAspectRatio:false,
        scales:{ x:{ beginAtZero:true } }, plugins:{ legend:{ display:false } }
      }
    });
  }
</script>
<?php endif; ?>
</body>
</html>
