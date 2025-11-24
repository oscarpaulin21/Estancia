<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Mi perfil · Profesor</title>
  <link rel="stylesheet" href="../public/css/profe_perfil.css">
</head>
<body>
  <?php if (session_status()===PHP_SESSION_NONE) session_start(); ?>

  <div class="wrap">
    <h1>Mi perfil</h1>
    <p class="sub">
      <span>Nombre:</span>
      <strong><?= htmlspecialchars($_SESSION['user']['nombre'] ?? ($user['nombre'] ?? '')) ?></strong>
    </p>

    <?php if (!empty($_SESSION['flash_err'])): ?>
      <div class="flash err"><?= htmlspecialchars($_SESSION['flash_err']); unset($_SESSION['flash_err']); ?></div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_ok'])): ?>
      <div class="flash ok"><?= htmlspecialchars($_SESSION['flash_ok']); unset($_SESSION['flash_ok']); ?></div>
    <?php endif; ?>

    <form class="card" method="post" action="?action=prof.perfil.save" autocomplete="off">
      <label>Nombre
        <input name="nombre" required value="<?= htmlspecialchars($user['nombre'] ?? '') ?>">
      </label>

      <label>Usuario
        <input name="username" required value="<?= htmlspecialchars($user['username'] ?? '') ?>">
      </label>

      <label>Matrícula
        <input name="matricula" value="<?= htmlspecialchars($user['matricula'] ?? '') ?>">
      </label>

      <div class="row">
        <label>Sexo
          <?php $sx = strtoupper($user['sexo'] ?? 'O'); ?>
          <select name="sexo">
            <option value="M" <?= $sx==='M'?'selected':'' ?>>M</option>
            <option value="F" <?= $sx==='F'?'selected':'' ?>>F</option>
            <option value="O" <?= $sx==='O'?'selected':'' ?>>O</option>
          </select>
        </label>

        <label>Área académica
          <input name="area_academica" value="<?= htmlspecialchars($user['area_academica'] ?? '') ?>">
        </label>
      </div>

      <fieldset class="pw">
        <legend>Cambiar contraseña (opcional)</legend>
        <label>Nueva contraseña
          <input type="password" name="password" placeholder="••••••••">
        </label>
        <label>Confirmar contraseña
          <input type="password" name="password2" placeholder="••••••••">
        </label>
      </fieldset>

      <div class="actions">
        <button class="btn btn-primary" type="submit">Guardar</button>
        <a class="btn btn-ghost" href="?action=prof.home">Cancelar</a>
      </div>

      <p class="note">Nota: este perfil no incluye cuatrimestre ni grupo (sólo alumnos).</p>
    </form>
  </div>
</body>
</html>
