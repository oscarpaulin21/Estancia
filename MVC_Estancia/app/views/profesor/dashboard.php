<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Profesor · Dashboard</title>
  <link rel="stylesheet" href="../public/css/profe_dashboard.css">
</head>
<body>
  <div class="wrap">

    <header class="top">
      <div>
        <h1>Panel del Profesor</h1>
        <?php if (!empty($_SESSION['user']['nombre'])): ?>
          <p class="sub">Hola, <strong><?= htmlspecialchars($_SESSION['user']['nombre']) ?></strong></p>
        <?php endif; ?>
      </div>

      <nav class="actions">
        <a class="btn btn-ghost" href="?action=prof.asigs">Gestionar asignaturas</a>
        <a class="btn btn-ghost" href="?action=prof.solicitudes">Solicitudes</a>
        <a class="btn btn-ghost" href="?action=prof.horario">Mi horario</a>
        <a class="btn btn-ghost" href="?action=prof.perfil">Mi perfil</a>
        <a class="btn btn-danger" href="?action=logout">Cerrar sesión</a>
      </nav>
    </header>

    <?php
      // Compatibilidad: acepta $stats/$agendaHoy o $kpi/$agenda
      $stats = $stats ?? [
        'recibidas'      => (int)($kpi['total'] ?? 0),
        'pendientes'     => (int)($kpi['pend']  ?? 0),
        'aceptadas'      => (int)($kpi['acept'] ?? 0),
        'rechazadas'     => (int)($kpi['rech']  ?? 0),
        'pct_aceptacion' => isset($kpi['total']) && $kpi['total'] ? (100.0 * ($kpi['acept'] ?? 0) / max(1,$kpi['total'])) : 0
      ];
      $agendaHoy = $agendaHoy ?? ($agenda ?? []);
    ?>

    <section class="card">
      <h2>KPIs del cuatrimestre</h2>
      <div class="kpis">
        <div class="kpi"><div class="num"><?= (int)$stats['recibidas'] ?></div><div class="lbl">Total recibidas</div></div>
        <div class="kpi"><div class="num"><?= (int)$stats['pendientes'] ?></div><div class="lbl">Pendientes</div></div>
        <div class="kpi"><div class="num"><?= (int)$stats['aceptadas'] ?></div><div class="lbl">Aceptadas</div></div>
        <div class="kpi"><div class="num"><?= (int)$stats['rechazadas'] ?></div><div class="lbl">Rechazadas</div></div>
        <div class="kpi"><div class="num"><?= number_format((float)$stats['pct_aceptacion'],0) ?>%</div><div class="lbl">% Aceptación</div></div>
      </div>

      <form class="filter" method="get" action="">
        <input type="hidden" name="action" value="prof.home">
        <label>Año
          <input type="number" name="anio" min="2000" max="2100"
                 value="<?= htmlspecialchars($_GET['anio'] ?? '') ?>" placeholder="2025">
        </label>
        <label>Cuatrimestre
          <input type="number" name="cuatrimestre" min="1" max="12"
                 value="<?= htmlspecialchars($_GET['cuatrimestre'] ?? '') ?>" placeholder="1–12">
        </label>
        <button class="btn btn-primary" type="submit">Filtrar</button>
      </form>
    </section>

    <section class="card">
      <div class="card-head">
        <h2>Solicitudes pendientes</h2>
        <a class="btn btn-ghost" href="?action=prof.solicitudes">Ver todas</a>
      </div>

      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr><th>#</th><th>Alumno</th><th>Asignatura</th><th>Fecha</th><th>Hora</th><th>Acciones</th></tr>
          </thead>
          <tbody>
            <?php if (empty($pendientes)): ?>
              <tr><td colspan="6" class="empty">No hay solicitudes pendientes.</td></tr>
            <?php else: foreach ($pendientes as $p): ?>
              <tr>
                <td><?= (int)$p['id_solicitud'] ?></td>
                <td><?= htmlspecialchars($p['alumno'] ?? '-') ?></td>
                <td><?= htmlspecialchars($p['asignatura'] ?? '-') ?></td>
                <td><?= htmlspecialchars($p['fecha'] ?? '-') ?></td>
                <td><?= htmlspecialchars(substr($p['hora'] ?? '-',0,5)) ?></td>
                <td class="td-actions">
                  <!-- Rutas corregidas -->
                  <a class="btn btn-ok"
                     href="?action=prof.aceptar&id=<?= (int)$p['id_solicitud'] ?>"
                     onclick="return confirm('¿Aceptar esta solicitud?');">Aceptar</a>
                  <a class="btn btn-danger"
                     href="?action=prof.rechazar&id=<?= (int)$p['id_solicitud'] ?>"
                     onclick="return confirm('¿Rechazar esta solicitud?');">Rechazar</a>
                     <td class="td-actions">
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="card">
      <div class="card-head">
        <h2>Agenda de hoy</h2>
        <span class="muted"><?= date('Y-m-d') ?></span>
      </div>

      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr><th>Hora</th><th>Alumno</th><th>Asignatura</th><th>Estatus</th></tr>
          </thead>
          <tbody>
            <?php if (empty($agendaHoy)): ?>
              <tr><td colspan="4" class="empty">Sin sesiones programadas para hoy.</td></tr>
            <?php else: foreach ($agendaHoy as $r): ?>
              <tr>
                <td><?= htmlspecialchars(substr($r['hora'] ?? '-',0,5)) ?></td>
                <td><?= htmlspecialchars($r['alumno'] ?? '-') ?></td>
                <td><?= htmlspecialchars($r['asignatura'] ?? '-') ?></td>
                <td>
                  <?php $st = strtoupper($r['estatus'] ?? ''); ?>
                  <span class="tag <?= $st==='ACEPTADA'?'tag-ok':($st==='PENDIENTE'?'tag-pend':'tag-rech') ?>">
                    <?= htmlspecialchars($st ?: '-') ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </section>

  </div>
</body>
</html>
