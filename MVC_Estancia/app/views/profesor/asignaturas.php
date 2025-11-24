<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Gestionar asignaturas</title>
  <link rel="stylesheet" href="../public/css/profe_asigs.css">
</head>
<body>
  <div class="wrap">
    <h1 class="page-title">Gestionar asignaturas</h1>

    <?php if (!empty($_SESSION['flash_ok'])): ?>
      <p class="flash flash-ok"><?= htmlspecialchars($_SESSION['flash_ok']); unset($_SESSION['flash_ok']); ?></p>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_err'])): ?>
      <p class="flash flash-err"><?= htmlspecialchars($_SESSION['flash_err']); unset($_SESSION['flash_err']); ?></p>
    <?php endif; ?>

    <!-- Agregar desde catálogo (solo seleccionar existente) -->
    <section class="card">
      <h2>Agregar desde catálogo</h2>
      <form class="row row-2" method="post" action="?action=prof.asigs.add">
        <label>
          <span class="sub">Selecciona asignatura</span>
          <select name="id_asignatura" required>
            <option value="">— Selecciona —</option>
            <?php foreach ($catalogo as $c): ?>
              <option value="<?= (int)$c['id_asignatura'] ?>">
                <?= htmlspecialchars($c['clave'].' · '.$c['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="submit" class="btn btn-primary">Agregar</button>
      </form>
    </section>

    <!-- Mis asignaturas -->
    <section class="card">
      <h2>Mis asignaturas</h2>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr><th>Clave</th><th>Nombre</th><th>Acciones</th></tr>
          </thead>
          <tbody>
            <?php foreach ($asigs as $a): ?>
              <tr>
                <td><?= htmlspecialchars($a['clave']) ?></td>
                <td><?= htmlspecialchars($a['nombre']) ?></td>
                <td>
                  <a class="btn btn-danger"
                     href="?action=prof.asigs.del&id=<?= (int)$a['id_asignatura'] ?>"
                     onclick="return confirm('¿Quitar esta asignatura del profesor?')">
                     Quitar
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($asigs)): ?>
              <tr><td colspan="3" class="empty">(sin asignaturas)</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <p class="page-back"><a href="?action=prof.home">← Volver al panel</a></p>
    </section>
  </div>
</body>
</html>
