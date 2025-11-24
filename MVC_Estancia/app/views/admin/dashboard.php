<?php
// Usa lo calculado por el controller; si no llegó, cae al flag global
$__ok = isset($db_ok) ? $db_ok : (defined('DB_OK') && DB_OK);
if (session_status() === PHP_SESSION_NONE) session_start();

// Filtros de período (Año/Cuatrimestre) que se pasan a los reportes
$anioSel = trim($_GET['anio'] ?? '');
$cuaSel  = trim($_GET['cuatri'] ?? '');
$qparts  = [];
if ($anioSel !== '') $qparts[] = 'anio=' . urlencode($anioSel);
if ($cuaSel  !== '') $qparts[] = 'cuatri=' . urlencode($cuaSel);
$qstr = $qparts ? '&' . implode('&', $qparts) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Administrador · Dashboard</title>
  <!-- Como navegas por /config/index.php, las rutas relativas van contra /config -->
  <link rel="stylesheet" href="../public/css/admin.css">
  <style>
    /* toquecito para alinear el filtro */
    .filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:10px 0 18px}
    .filters input{padding:.45rem .6rem;border:1px solid #e5e7eb;border-radius:8px}
    .filters .btn{padding:.5rem .8rem;border-radius:8px}
    .group-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px}
    .mini{display:flex;flex-direction:column;gap:8px}
    .mini .btn{width:100%;justify-content:center}
  </style>
</head>
<body>
<div class="wrap">

  <h1>Bienvenido al Panel del Administrador</h1>
  <p class="sub">
    Conexión a la base de datos:
    <?php if ($__ok): ?>
      <span class="badge badge-ok">OK</span>
    <?php else: ?>
      <span class="badge badge-off">FALLÓ</span>
    <?php endif; ?>
  </p>

  <!-- Acciones rápidas -->
  <div class="actions" style="margin-bottom:8px">
    <a class="btn btn-primary" href="?action=usuarios">Gestión de usuarios</a>
    <a class="btn btn-outline" href="?action=usuario.nuevo">Nuevo usuario</a>
    <a class="btn btn-outline" href="?action=admin.asigs">Gestionar asignaturas</a>
    <a class="btn btn-outline" href="?action=backup">Respaldar BD</a>
    <a class="btn btn-danger" href="?action=logout">Salir</a>
  </div>

  <!-- Filtros de periodo para reportes -->


  <!-- Bloque de reportes (FN.11, FN.12, FN.13) -->
  <div class="card">
    <h2 style="margin:0 0 10px">Reportes</h2>
    <div class="group-cards">
      <div class="mini">
        <strong>Reporte de Alumnos</strong>
        <a class="btn btn-outline" href="?action=rep_alumnos<?= $qstr ?>">Ver reporte</a>
        <a class="btn btn-primary" href="?action=rep_alumnos.xlsx<?= $qstr ?>">Descargar Excel</a>
      </div>
      <div class="mini">
        <strong>Reporte por Profesor</strong>
        <a class="btn btn-outline" href="?action=rep_profes<?= $qstr ?>">Ver reporte</a>
        <a class="btn btn-primary" href="?action=rep_profes.xlsx<?= $qstr ?>">Descargar Excel</a>
      </div>
      <div class="mini">
        <strong>Reporte por Asignatura</strong>
        <a class="btn btn-outline" href="?action=rep_asig<?= $qstr ?>">Ver reporte</a>
        <a class="btn btn-primary" href="?action=rep_asig.xlsx<?= $qstr ?>">Descargar Excel</a>
      </div>
    </div>
  </div>

  <!-- KPIs -->
  <div class="kpis">
    <div class="card">
      <div class="klabel">Admins activos</div>
      <div class="k"><?= (int)($u['admins'] ?? 0) ?></div>
    </div>
    <div class="card">
      <div class="klabel">Profesores activos</div>
      <div class="k"><?= (int)($u['profesores'] ?? 0) ?></div>
    </div>
    <div class="card">
      <div class="klabel">Alumnos activos</div>
      <div class="k"><?= (int)($u['alumnos'] ?? 0) ?></div>
    </div>
    <div class="card">
      <div class="klabel">Usuarios activos (total)</div>
      <div class="k"><?= (int)($u['total_activos'] ?? ($u['activos'] ?? 0)) ?></div>
    </div>
  </div>

  <!-- Cambios recientes -->
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
      <div>
        <h2 style="margin:0 0 6px">Cambios recientes en usuarios (10)</h2>
      </div>
    </div>

    <table class="table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Usuario</th>
          <th>Rol</th>
          <th>Activo</th>
          <th>Actualizado</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($ultimosUsuarios)): ?>
        <?php foreach ($ultimosUsuarios as $r): ?>
          <tr>
            <td><?= (int)$r['id_usuario'] ?></td>
            <td><?= htmlspecialchars($r['nombre']) ?></td>
            <td><?= htmlspecialchars($r['username']) ?></td>
            <td><?= htmlspecialchars($r['rol']) ?></td>
            <td>
              <?php if (!empty($r['activo'])): ?>
                <span class="badge badge-ok">Sí</span>
              <?php else: ?>
                <span class="badge badge-off">No</span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($r['actualizado_en'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
          <tr><td colspan="6">Sin cambios recientes.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

</div>
</body>
</html>
