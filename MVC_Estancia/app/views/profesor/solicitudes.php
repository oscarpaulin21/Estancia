<!DOCTYPE html><html lang="es"><meta charset="utf-8">
<head>
  <title>Profesor · Solicitudes</title>
  <style>
    :root{--bg:#f7f7fb;--card:#fff;--ink:#111827;--mut:#6b7280;--line:#e5e7eb;
          --ok:#16a34a;--okh:#15803d;--dang:#ef4444;--danh:#dc2626;--warn:#f59e0b}
    *{box-sizing:border-box}
    body{margin:24px;background:var(--bg);color:var(--ink);font:14px/1.45 system-ui,Segoe UI,Roboto,Arial}
    .wrap{max-width:1000px;margin:auto}
    h2{margin:0 0 8px}.sub{color:var(--mut);margin:0 0 16px}
    .card{background:var(--card);border:1px solid var(--line);border-radius:12px;box-shadow:0 6px 20px rgba(0,0,0,.05);padding:16px}
    table{width:100%;border-collapse:separate;border-spacing:0;border:1px solid var(--line);border-radius:10px;overflow:hidden}
    th,td{padding:10px 12px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
    thead th{background:#f3f4f6;font-size:12px;text-transform:uppercase;color:#374151;letter-spacing:.02em}
    tbody tr:last-child td{border-bottom:0}
    .actions{display:flex;gap:6px;flex-wrap:wrap}
    .btn{appearance:none;border:0;border-radius:10px;padding:8px 12px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block}
    .btn-accept{background:var(--ok);color:#fff}.btn-accept:hover{background:var(--okh)}
    .btn-reject{background:var(--dang);color:#fff}.btn-reject:hover{background:var(--danh)}
    .btn-outline{background:#fff;border:1px solid var(--line);color:#111}
    .btn-follow{background:#2563eb;color:#fff} .btn-follow:hover{background:#1d4ed8}
    .pill{border-radius:999px;padding:2px 10px;font-size:12px;border:1px solid transparent}
    .pill-pend{background:#fff7ed;border-color:#fed7aa;color:#9a3412}
    .pill-acc{background:#dcfce7;border-color:#86efac;color:#065f46}
    .pill-rej{background:#fee2e2;border-color:#fecaca;color:#7f1d1d}
    .pill-det{background:#eef2ff;border-color:#c7d2fe;color:#3730a3}
    .filters{display:flex;gap:10px;margin:0 0 12px}
    .filters a{color:#2563eb;text-decoration:none}
    .filters a.active{font-weight:700;text-decoration:underline}
    .top{display:flex;justify-content:space-between;align-items:center;margin:0 0 12px}
  </style>
</head>
<body>
<div class="wrap">
  <div class="top">
    <div>
      <h2>Solicitudes</h2>
      <p class="sub">Acepta, rechaza o da seguimiento a las asesorías.</p>
    </div>
    <div>
      <a class="btn-outline btn" href="?action=prof.home">« Volver</a>
    </div>
  </div>

  <!-- Filtros rápidos -->
  <?php
    $seg = $filtroSeg ?? 'todas';
    $estatusSel = $estatusSel ?? 'ALL';
    function act($v,$cur){ return $v===$cur ? 'active' : ''; }
  ?>
  <div class="filters">
    <strong>Seguimiento:</strong>
    <a class="<?=act('sin',$seg)?>"   href="?action=prof.solicitudes&seg=sin">Sin seguimiento</a>
    <a class="<?=act('hoy',$seg)?>"   href="?action=prof.solicitudes&seg=hoy">Hoy</a>
    <a class="<?=act('todas',$seg)?>" href="?action=prof.solicitudes&seg=todas">Todas</a>
    <span style="color:#9ca3af">|</span>
    <strong>Estatus:</strong>
    <?php
      foreach (['ALL'=>'Todas','PENDIENTE'=>'Pendientes','ACEPTADA'=>'Aceptadas','RECHAZADA'=>'Rechazadas','CANCELADA'=>'Canceladas'] as $k=>$lbl){
        $qs = http_build_query(['action'=>'prof.solicitudes','seg'=>$seg,'estatus'=>$k]);
        echo '<a class="'.act($k,$estatusSel).'" href="?'.$qs.'">'.$lbl.'</a>';
      }
    ?>
  </div>

  <div class="card">
    <table>
      <thead>
        <tr>
          <th>Fecha</th><th>Hora</th><th>Asignatura</th><th>Alumno</th>
          <th>Estatus</th><th>Acciones</th>
        </tr>
      </thead>
      <tbody>
      <?php if(!empty($solicitudes)): foreach($solicitudes as $r):
        $st = strtoupper($r['estatus'] ?? '');
        $pill = $st==='PENDIENTE' ? 'pill-pend' : ($st==='ACEPTADA'?'pill-acc':($st==='RECHAZADA'?'pill-rej':''));
      ?>
        <tr>
          <td><?= htmlspecialchars($r['fecha']) ?></td>
          <td><?= htmlspecialchars(substr($r['hora'],0,5)) ?></td>
          <td><?= htmlspecialchars($r['asignatura']) ?></td>
          <td><?= htmlspecialchars($r['alumno']) ?></td>
          <td>
            <span class="pill <?=$pill?>"><?= htmlspecialchars($st) ?></span>
            <?php if (!empty($r['tiene_detalle'])): ?>
              <span class="pill pill-det" title="Ya tiene seguimiento">Con seguimiento</span>
            <?php endif; ?>
          </td>
          <td class="actions">
            <?php if ($st==='PENDIENTE'): ?>
              <a class="btn btn-accept" href="?action=prof.aceptar&id=<?= (int)$r['id_solicitud'] ?>">Aceptar</a>
              <a class="btn btn-reject" href="?action=prof.rechazar&id=<?= (int)$r['id_solicitud'] ?>">Rechazar</a>
            <?php endif; ?>

            <?php if ($st==='ACEPTADA' || $st==='PENDIENTE'): ?>
              <a class="btn btn-follow" href="?action=prof.seguimiento&id=<?= (int)$r['id_solicitud'] ?>">
                <?= !empty($r['tiene_detalle']) ? 'Editar seguimiento' : 'Seguimiento' ?>
              </a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="6">No hay solicitudes.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body></html>
