<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Alumno · Dashboard</title>
  <!-- Estilos del panel de alumno -->
  <link rel="stylesheet" href="../public/css/alumno.css">
</head>
<body>
<div class="wrap">

  <h1 class="hi">
    Bienvenido Alumno<?= $alumnoNombre ? ', ' . htmlspecialchars($alumnoNombre) : '' ?>
  </h1>
  <p class="subtle">Panel de seguimiento de asesorías</p>

  <!-- Acciones -->
  <div class="actions">
    <a class="btn btn-primary" href="?action=alu.nueva">Nueva solicitud</a>
    <a class="btn" href="?action=alu.solicitudes">Mis solicitudes</a>
    <a class="btn" href="?action=alu.horarios">Horarios de profesores</a>
    <a class="btn" href="?action=alu.perfil">Mi perfil</a>
    <a class="btn" href="?action=logout">Cerrar sesión</a>
  </div>


  <!-- Asesorías próximas -->
  <div class="card">
    <h3 style="margin:0 0 8px">Asesorías próximas</h3>

    <table class="table">
      <thead>
        <tr>
          <th>Fecha</th>
          <th>Hora</th>
          <th>Asignatura</th>
          <th>Profesor</th>
          <th>Estatus</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($proximas)): ?>
          <tr><td colspan="5">No tienes asesorías próximas.</td></tr>
        <?php else: foreach ($proximas as $r):
              $estatusTxt = trim($r['estatus'] ?? '-');
              $st = strtolower($estatusTxt);
              if ($st === 'pendiente') $pill = 'pendiente';
              elseif ($st === 'aceptada' || $st === 'aceptado') $pill = 'aceptada';
              elseif ($st === 'rechazada' || $st === 'rechazado') $pill = 'rechazada';
              else $pill = '';
        ?>
          <tr>
            <td><?= htmlspecialchars($r['fecha'] ?? '-') ?></td>
            <td><?= htmlspecialchars($r['hora'] ?? '-') ?></td>
            <td><?= htmlspecialchars($r['asignatura'] ?? '-') ?></td>
            <td><?= htmlspecialchars($r['profesor'] ?? '-') ?></td>
            <td>
              <span class="pill <?= $pill ?>"><?= htmlspecialchars(strtoupper($estatusTxt)) ?></span>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

</div>
</body>
</html>
