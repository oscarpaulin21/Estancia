<?php if (session_status()===PHP_SESSION_NONE) session_start(); ?>
<?php $u = $user ?? []; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Editar usuario #<?= (int)($u['id_usuario'] ?? 0) ?></title>
  <link rel="stylesheet" href="../public/css/user_form.css">
</head>
<body>

<a href="?action=usuarios" class="btn btn-gray">← Volver al listado</a>

<?php if (!empty($_SESSION['error'])): ?>
  <div class="flash errmsg"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
<?php endif; ?>

<form method="post" action="?action=usuario.update">
  <input type="hidden" name="id_usuario" value="<?= (int)($u['id_usuario'] ?? 0) ?>">

  <label>Nombre</label>
  <input name="nombre" value="<?= htmlspecialchars($u['nombre'] ?? '') ?>" required>

  <label>Usuario (username)</label>
  <input name="username" value="<?= htmlspecialchars($u['username'] ?? '') ?>" required>

  <label>Rol</label>
  <select name="rol" id="rol">
    <?php $r = $u['rol'] ?? 'ALUMNO'; ?>
    <option value="ADMIN"    <?= $r==='ADMIN'?'selected':'' ?>>ADMIN</option>
    <option value="PROFESOR" <?= $r==='PROFESOR'?'selected':'' ?>>PROFESOR</option>
    <option value="ALUMNO"   <?= $r==='ALUMNO'?'selected':'' ?>>ALUMNO</option>
  </select>

  <!-- Activo como switch -->
  <div class="row-inline">
    <label class="label" style="margin:0;">Activo</label>
    <label class="switch" aria-label="Activo">
      <input type="checkbox" id="activo" name="activo" <?= !empty($u['activo']) ? 'checked' : '' ?>>
      <span class="slider"></span>
    </label>
  </div>

  <div class="row">
    <div>
      <label>Sexo</label>
      <?php $sx = $u['sexo'] ?? 'O'; ?>
      <select name="sexo">
        <option value="O" <?= $sx==='O'?'selected':'' ?>>No especifica</option>
        <option value="M" <?= $sx==='M'?'selected':'' ?>>M</option>
        <option value="F" <?= $sx==='F'?'selected':'' ?>>F</option>
      </select>
    </div>

    <div>
      <label>Matrícula</label>
      <input name="matricula" id="matricula" value="<?= htmlspecialchars($u['matricula'] ?? '') ?>">
    </div>
  </div>

  <div id="alumnoBox" class="row">
    <div>
      <label>Cuatrimestre</label>
      <?php $cuaSel = (string)($u['cuatrimestre'] ?? ''); ?>
      <select name="cuatrimestre" id="cuatrimestre">
        <option value="">Selecciona…</option>
        <?php for($i=1;$i<=10;$i++): ?>
          <option value="<?= $i ?>" <?= $cuaSel===(string)$i ? 'selected':'' ?>><?= $i ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div>
      <label>Grupo</label>
      <input name="grupo" id="grupo" value="<?= htmlspecialchars($u['grupo'] ?? '') ?>">
    </div>
  </div>

  <div id="profesorBox">
    <label>Área académica</label>
    <input name="area_academica" id="area_academica" value="<?= htmlspecialchars($u['area_academica'] ?? '') ?>">
  </div>

  <fieldset>
    <legend>Cambiar contraseña (opcional)</legend>
    <label>Nueva contraseña</label>
    <input type="password" name="password">
    <label>Confirmar</label>
    <input type="password" name="password2">
  </fieldset>

  <div style="margin-top:12px;display:flex;gap:8px">
    <button type="submit" class="btn btn-blue">Guardar cambios</button>
    <a href="?action=usuarios" class="btn btn-gray">Cancelar</a>
  </div>
</form>

<script>
(function(){
  const rolSel = document.getElementById('rol');
  const aluBox = document.getElementById('alumnoBox');
  const profBox= document.getElementById('profesorBox');
  const area   = document.getElementById('area_academica');
  const cua    = document.getElementById('cuatrimestre');
  const grp    = document.getElementById('grupo');

  function toggle(){
    const v = rolSel.value;
    // Limpia requeridos
    area && area.removeAttribute('required');
    cua  && cua.removeAttribute('required');
    grp  && grp.removeAttribute('required');

    if (v==='ALUMNO'){
      aluBox.style.display='grid';
      profBox.style.display='none';
      cua && cua.setAttribute('required','required');
      grp && grp.setAttribute('required','required');
    } else if (v==='PROFESOR'){
      aluBox.style.display='none';
      profBox.style.display='block';
      area && area.setAttribute('required','required');
    } else {
      aluBox.style.display='none';
      profBox.style.display='none';
    }
  }
  rolSel.addEventListener('change', toggle);
  toggle(); // inicial
})();
</script>
</body>
</html>
