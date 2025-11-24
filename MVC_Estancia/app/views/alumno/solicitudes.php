<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Mis solicitudes</title>
  <link rel="stylesheet" href="../public/css/mis_solicitudes.css">
</head>
<body>

<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>

<h1>Mis solicitudes</h1>

<?php if (!empty($_SESSION['flash_ok'])): ?>
  <div class="flash ok"><?= htmlspecialchars($_SESSION['flash_ok']); unset($_SESSION['flash_ok']); ?></div>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_err'])): ?>
  <div class="flash err"><?= htmlspecialchars($_SESSION['flash_err']); unset($_SESSION['flash_err']); ?></div>
<?php endif; ?>

<form method="get" action="">
  <input type="hidden" name="action" value="alu.solicitudes">
  <label>Estatus:
    <select name="estatus" onchange="this.form.submit()">
      <?php foreach (['ALL','PENDIENTE','ACEPTADA','RECHAZADA','CANCELADA'] as $opt): ?>
        <option value="<?= $opt ?>" <?= ($estatusSel??'ALL')===$opt?'selected':'' ?>><?= $opt ?></option>
      <?php endforeach; ?>
    </select>
  </label>
</form>

<?php
  // Para mantener el filtro al regresar tras cancelar
  $f = urlencode($estatusSel ?? 'ALL');
?>

<table border="1" cellpadding="6">
  <thead>
    <tr>
      <th>#</th>
      <th>Fecha</th>
      <th>Hora</th>
      <th>Asignatura</th>
      <th>Profesor</th>
      <th>Estatus</th>
      <th>Acciones</th>
    </tr>
  </thead>
  <tbody>
  <?php if (empty($solicitudes)): ?>
    <tr><td colspan="7">Sin registros.</td></tr>
  <?php else: foreach ($solicitudes as $s): ?>
    <tr>
      <td><?= (int)$s['id_solicitud'] ?></td>
      <td><?= htmlspecialchars($s['fecha']) ?></td>
      <td><?= htmlspecialchars(substr($s['hora'],0,5)) ?></td>
      <td><?= htmlspecialchars($s['asignatura']) ?></td>
      <td><?= htmlspecialchars($s['profesor']) ?></td>
      <td><?= htmlspecialchars($s['estatus']) ?></td>
      <td>
        <?php if ($s['estatus']==='PENDIENTE'): ?>
          <a class="btn-link danger"
             href="?action=alu.cancelar&id=<?= (int)$s['id_solicitud'] ?>&f=<?= $f ?>"
             onclick="return confirm('¿Cancelar esta solicitud?');">Cancelar</a>
        <?php else: ?>
          —
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; endif; ?>
  </tbody>
</table>

<p><a href="?action=alu.home">Volver</a></p>

</body>
</html>
