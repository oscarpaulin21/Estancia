<?php
// rep_profes.php
// Espera: $rows (del controller) y opcionalmente $anio, $cuat, $forPdf
$anio   = $anio   ?? ($_GET['anio'] ?? '');
$cuat   = $cuat   ?? ($_GET['cua']  ?? '');
$forPdf = $forPdf ?? false;

// QS para exportar con filtros
$qs = ($anio!=='' || $cuat!=='') ? ('&anio='.urlencode($anio).'&cuatri='.urlencode($cuat)) : '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reporte de Profesores</title>

  <?php if (!$forPdf): ?>
    <link rel="stylesheet" href="../public/css/rep_profes.css">
  <?php else: ?>
    
  <?php endif; ?>
</head>
<body>
<div class="wrap">

  <h2 style="margin:0 0 10px">Reporte de Profesores</h2>
  <?php if ($anio!=='' || $cuat!==''): ?>
    <p class="muted">Periodo: <?= htmlspecialchars($anio ?: '—') ?><?= $cuat!=='' ? (' · Cuatrimestre: '.htmlspecialchars($cuat)) : '' ?></p>
  <?php endif; ?>

  <?php if (!$forPdf): ?>
  <div class="card p-3 mb-3">
    <form method="get" class="flex gap-2 filters">
      <input type="hidden" name="action" value="rep_profes">

      <label class="field">
        <span>Año</span>
        <input class="form-control" type="number" name="anio" placeholder="2025"
               value="<?= htmlspecialchars($anio) ?>">
      </label>

      <label class="field">
        <span>Cuatrimestre</span>
        <select class="form-control" name="cua">
          <option value="">Todos</option>
          <option value="1" <?= $cuat==='1'?'selected':''; ?>>1 · Ene–Abr</option>
          <option value="2" <?= $cuat==='2'?'selected':''; ?>>2 · May–Ago</option>
          <option value="3" <?= $cuat==='3'?'selected':''; ?>>3 · Sep–Dic</option>
        </select>
      </label>

      <button class="btn btn-primary" type="submit">Aplicar</button>
      <a class="btn btn-light" href="?action=rep_profes">Limpiar</a>

      <div class="spacer"></div>

    </form>
  </div>
  <?php endif; ?>

  <div class="card p-3">
    <div class="titlebar">
      <h5>Listado</h5>
      <?php if (!$forPdf): ?>
      <div class="flex gap-2">
        <a class="btn btn-outline-secondary" href="?action=rep_profes.xlsx<?= $qs ?>">Exportar Excel</a>
        <a class="btn btn-outline-secondary" href="?action=rep_profes.pdf<?= $qs ?>">Exportar PDF</a>
        <a class="btn btn-light" href="?action=admin.dashboard">← Volver</a>
      </div>
      <?php endif; ?>
    </div>

    <div class="table-responsive">
      <table class="table table-sm table-hover">
  <thead>
    <tr>
      <th>ID</th>
      <th>Profesor</th>
      <th>Pendientes</th>
      <th>Aceptadas</th>
      <th>Rechazadas</th>
      <th>Total</th>
      <th>% Aceptación (total)</th>
      <th>% Rechazo (total)</th>        <!-- NUEVO -->
      <th>% Pendientes (total)</th>     <!-- NUEVO -->
      <th>% Aceptación (resueltas)</th>
    </tr>
  </thead>
  <tbody>
    <?php if (!empty($rows)): foreach ($rows as $r):
      $total  = (int)($r['total'] ?? 0);
      $pend   = (int)($r['pendientes'] ?? 0);
      $acept  = (int)($r['aceptadas'] ?? 0);
      $rech   = (int)($r['rechazadas'] ?? 0);
      $res    = $acept + $rech;

      $pctTot     = $total>0 ? round(100*$acept/$total, 2) : 0;
      $pctRechTot = $total>0 ? round(100*$rech/$total,  2) : 0;  // NUEVO
      $pctPendTot = $total>0 ? round(100*$pend/$total,  2) : 0;  // NUEVO
      $pctRes     = $res>0   ? round(100*$acept/$res,    2) : 0;
    ?>
      <tr>
        <td class="num"><?= (int)$r['id_usuario'] ?></td>
        <td><?= htmlspecialchars($r['profesor']) ?></td>
        <td class="num"><?= $pend ?></td>
        <td class="num"><?= $acept ?></td>
        <td class="num"><?= $rech ?></td>
        <td class="num"><?= $total ?></td>
        <td class="num"><?= number_format($pctTot, 2) ?>%</td>
        <td class="num"><?= number_format($pctRechTot, 2) ?>%</td>   <!-- NUEVO -->
        <td class="num"><?= number_format($pctPendTot, 2) ?>%</td>   <!-- NUEVO -->
        <td class="num"><?= number_format($pctRes, 2) ?>%</td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="10">Sin datos con estos filtros.</td></tr>
    <?php endif; ?>
  </tbody>
</table>

    </div>
  </div>

</div>
</body>
</html>
