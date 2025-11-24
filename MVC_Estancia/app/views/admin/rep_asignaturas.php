<?php
// $rows, $anio, $cuat, $asigList, $idAsig pueden venir del controller
$anio   = $anio   ?? ($_GET['anio'] ?? '');
$cuat   = $cuat   ?? ($_GET['cua']  ?? '');
$idAsig = $idAsig ?? (int)($_GET['asig'] ?? 0);

// QS para exportar con los mismos filtros
$qs = '';
if ($anio!=='') $qs .= '&anio='.urlencode($anio);
if ($cuat!=='') $qs .= '&cuatri='.urlencode($cuat);
if ($idAsig)    $qs .= '&asig='.$idAsig;

// helper etiqueta periodo
$cuatLabel = ['','Ene-Abr','May-Ago','Sep-Dic'];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reporte por Asignatura</title>
  <link rel="stylesheet" href="../public/css/rep_asignaturas.css">
</head>
<body>
<div class="wrap">

  <h2 style="margin:0 0 10px">Reporte por Asignatura</h2>

  <div class="card p-3 mb-3">
    <form method="get" class="flex gap-2" style="flex-wrap:wrap">
      <input type="hidden" name="action" value="rep_asig">
      <input class="form-control" type="number" name="anio" placeholder="Año" value="<?= htmlspecialchars($anio) ?>">
      <select class="form-control" name="cua" title="Cuatrimestre">
        <option value="">Cuatrimestre (1-2-3)</option>
        <option value="1" <?= $cuat==='1'?'selected':'' ?>>1 · Ene-Abr</option>
        <option value="2" <?= $cuat==='2'?'selected':'' ?>>2 · May-Ago</option>
        <option value="3" <?= $cuat==='3'?'selected':'' ?>>3 · Sep-Dic</option>
      </select>
      <select class="form-control select" name="asig" title="Materia">
        <option value="0">Todas las materias</option>
        <?php foreach (($asigList ?? []) as $a): ?>
          <option value="<?= (int)$a['id_asignatura'] ?>" <?= $idAsig==(int)$a['id_asignatura']?'selected':'' ?>>
            <?= htmlspecialchars($a['nombre']) ?><?= $a['clave']?(' · '.htmlspecialchars($a['clave'])):'' ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-primary">Aplicar</button>
    </form>
    <?php if ($anio!=='' || $cuat!=='' || $idAsig): ?>
      <p class="muted" style="margin:.6rem 0 0">
        Filtros activos:
        <?php if ($anio!==''): ?>Año <b><?= htmlspecialchars($anio) ?></b><?php endif; ?>
        <?php if ($cuat!==''): ?> · Cuatrimestre <b><?= $cuat ?> (<?= $cuatLabel[(int)$cuat] ?? '' ?>)</b><?php endif; ?>
        <?php if ($idAsig): ?> · Materia <b>
            <?php $found = array_values(array_filter($asigList, fn($x)=> (int)$x['id_asignatura']===$idAsig));
                  echo htmlspecialchars($found[0]['nombre'] ?? ('ID '.$idAsig)); ?>
        </b><?php endif; ?>
      </p>
    <?php endif; ?>
  </div>

  <div class="card p-3">
    <div class="titlebar">
      <h5>Listado</h5>
      <div class="flex gap-2">
        <a class="btn btn-outline-secondary" href="?action=rep_asig.xlsx<?= $qs ?>">Exportar Excel</a>
        <a class="btn btn-outline-secondary" href="?action=rep_asig.pdf<?= $qs ?>">Exportar PDF</a>
        <a class="btn btn-light" href="?action=admin.dashboard">← Volver</a>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-sm table-hover">
        <thead>
          <tr>
            <th>ID</th><th>Clave</th><th>Asignatura</th>
            <th>Pendientes</th><th>Aceptadas</th><th>Rechazadas</th><th>Total</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!empty($rows)): foreach ($rows as $r): ?>
          <tr>
            <td class="num"><?= (int)$r['id_asignatura'] ?></td>
            <td><?= htmlspecialchars($r['clave']) ?></td>
            <td><?= htmlspecialchars($r['asignatura']) ?></td>
            <td class="num"><?= (int)$r['pendientes'] ?></td>
            <td class="num"><?= (int)$r['aceptadas'] ?></td>
            <td class="num"><?= (int)$r['rechazadas'] ?></td>
            <td class="num"><?= (int)$r['total'] ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="7">Sin datos para los filtros seleccionados.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>
</body>
</html>
