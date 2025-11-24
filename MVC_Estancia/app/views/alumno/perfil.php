<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Mi perfil</title>
  <link rel="stylesheet" href="../public/css/alu_perfil.css">
</head>
<body>
  <h1>Mi Perfil</h1>

  <?php if (!empty($_SESSION['flash_err'])): ?>
    <div style="color:#b91c1c"><?= htmlspecialchars($_SESSION['flash_err']); unset($_SESSION['flash_err']); ?></div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['flash_ok'])): ?>
    <div style="color:#065f46"><?= htmlspecialchars($_SESSION['flash_ok']); unset($_SESSION['flash_ok']); ?></div>
  <?php endif; ?>

  <p><strong>Nombre:</strong> <?= htmlspecialchars($user['nombre'] ?? '') ?></p>

  <form method="post" action="?action=alu.perfil.save" autocomplete="off">
    <label>Usuario</label><br>
    <input name="username" required value="<?= htmlspecialchars($user['username'] ?? '') ?>"><br><br>

    <label>Matrícula</label><br>
    <input name="matricula" value="<?= htmlspecialchars($user['matricula'] ?? '') ?>"><br><br>

    <label>Sexo</label><br>
    <?php $sx = $user['sexo'] ?? 'O'; ?>
    <select name="sexo">
      <option value="M" <?= $sx==='M'?'selected':'' ?>>M</option>
      <option value="F" <?= $sx==='F'?'selected':'' ?>>F</option>
      <option value="O" <?= $sx==='O'?'selected':'' ?>>O</option>
    </select><br><br>

    <label>Cuatrimestre</label><br>
    <?php $cua = (int)($user['cuatrimestre'] ?? 0); ?>
    <select name="cuatrimestre">
      <option value="">-- Selecciona --</option>
      <?php for ($i=1; $i<=10; $i++): ?>
        <option value="<?= $i ?>" <?= $cua===$i?'selected':'' ?>><?= $i ?></option>
      <?php endfor; ?>
    </select><br><br>

    <label>Grupo</label><br>
    <input name="grupo" value="<?= htmlspecialchars($user['grupo'] ?? '') ?>"><br><br>

    <!-- Sin área académica para alumno -->

    <fieldset style="border:1px dashed #ccc; padding:10px;">
      <legend> Cambiar contraseña (opcional) </legend>
      <label>Nueva contraseña</label><br>
      <input type="password" name="password"><br><br>

      <label>Confirmar contraseña</label><br>
      <input type="password" name="password2">
    </fieldset>

    <br>
    <button type="submit">Guardar</button>
    <a href="?action=alu.home">Cancelar</a>
  </form>
</body>
</html>
