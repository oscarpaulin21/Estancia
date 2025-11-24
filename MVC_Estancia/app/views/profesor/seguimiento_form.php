<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Capturar seguimiento · Solicitud #<?= (int)$solicitud['id_solicitud'] ?></title>
  <link rel="stylesheet" href="../public/css/profe_dashboard.css">
</head>
<body>
<div class="wrap">
  <header class="top">
    <div><h1>Seguimiento · Solicitud #<?= (int)$solicitud['id_solicitud'] ?></h1>
      <p class="sub">Alumno: <b><?= htmlspecialchars($solicitud['alumno']??'-') ?></b> ·
      Asignatura: <b><?= htmlspecialchars($solicitud['asignatura']??'-') ?></b> ·
      Fecha: <b><?= htmlspecialchars($solicitud['fecha']??'-') ?></b> ·
      Hora: <b><?= htmlspecialchars(substr($solicitud['hora']??'-',0,5)) ?></b></p>
    </div>
    <nav class="actions">
      <a class="btn btn-ghost" href="?action=prof.seguimiento">Volver</a>
    </nav>
  </header>

  <?php if (!empty($_SESSION['flash_err'])): ?>
    <div class="alert err"><?= htmlspecialchars($_SESSION['flash_err']); unset($_SESSION['flash_err']); ?></div>
  <?php endif; ?>

  <section class="card">
    <form method="post" action="?action=prof.seguimiento.save" class="form-grid">
      <input type="hidden" name="id_solicitud" value="<?= (int)$solicitud['id_solicitud'] ?>">

      <label>Estatus
        <select name="estatus">
          <?php foreach(['PENDIENTE','ACEPTADA','RECHAZADA','CANCELADA'] as $op): ?>
            <option value="<?= $op ?>" <?= ($solicitud['estatus']??'')===$op?'selected':'' ?>><?= $op ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>Año
        <input type="number" name="anio" min="2000" max="2100" value="<?= htmlspecialchars($detalle['anio'] ?? date('Y')) ?>">
      </label>

      <label>Cuatrimestre / Periodo
        <input name="cuatrimestre" placeholder="2025Q4 o 1-2025"
               value="<?= htmlspecialchars($detalle['cuatrimestre'] ?? '') ?>" required>
      </label>

      <label>Hora de entrada
        <input type="time" name="hora_entrada" value="<?= htmlspecialchars($detalle['hora_entrada'] ?? ($solicitud['hora']??'')) ?>" required>
      </label>

      <label>Hora de salida
        <input type="time" name="hora_salida"  value="<?= htmlspecialchars($detalle['hora_salida']  ?? '') ?>" required>
      </label>

      <label>Calificación P1 (opcional)
        <input type="number" step="0.01" name="calificacion_p1" value="<?= htmlspecialchars($detalle['calificacion_p1'] ?? '') ?>">
      </label>

      <label style="grid-column:1/-1">Recomendaciones
        <textarea name="recomendaciones" rows="3" placeholder="Observaciones, acuerdos, etc."><?= htmlspecialchars($detalle['recomendaciones'] ?? '') ?></textarea>
      </label>

      <div style="grid-column:1/-1">
        <button class="btn btn-primary" type="submit">Guardar</button>
        <a class="btn btn-ghost" href="?action=prof.seguimiento">Cancelar</a>
      </div>
    </form>
  </section>
</div>
</body>
</html>
