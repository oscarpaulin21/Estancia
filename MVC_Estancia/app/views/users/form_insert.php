<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Registrar usuario</title>
<link rel="stylesheet" href="../public/css/form_insert.css"> 
</head>
<body>

<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<a href="?action=consult" class="btn btn-gray">← Volver a la lista</a>

<?php if(!empty($_SESSION['error'])): ?>
  <div class="flash errmsg"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
<?php endif; ?>

<form method="POST" action="?action=usuario.guardar">
  <h2 style="margin:0 0 8px">Registrar nuevo usuario</h2>

  <!-- SIN id_usuario en alta -->

  <label>Nombre</label>
  <input type="text" name="nombre" required>

  <label>Usuario</label>
  <input type="text" name="usuario" required>

  <label>Rol</label>
  <select name="rol" id="rol" required>
    <option value="ADMIN">ADMIN</option>
    <option value="PROFESOR">PROFESOR</option>
    <option value="ALUMNO" selected>ALUMNO</option>
  </select>

  <div class="row">
    <div>
      <label>Sexo</label>
      <select name="sexo" id="sexo">
        <option value="O" selected>No especifica</option>
        <option value="M">M</option>
        <option value="F">F</option>
      </select>
    </div>

    <!-- Matrícula OBLIGATORIA -->
    <div id="matriculaBox">
      <label>Matrícula</label>
      <input
        type="text"
        name="matricula"
        id="matricula"
        required
        minlength="4"
        maxlength="20"
        pattern="[A-Za-z0-9\-]+"
        placeholder="Ej. 2023-ABC123"
      >
      <small class="hint">Solo letras/números (y guiones), 4–20 caracteres.</small>
    </div>
  </div>

  <!-- Solo PROFESOR -->
  <div id="profesorBox" class="hidden">
    <label>Área académica</label>
    <input type="text" name="area_academica" id="area_academica" placeholder="Ej. Ciencias Básicas">
  </div>

  <!-- Solo ALUMNO -->
  <div id="alumnoBox">
    <div class="row">
      <div>
        <label>Cuatrimestre</label>
        <select name="cuatrimestre" id="cuatrimestre">
          <option value="" disabled selected>Elige…</option>
          <?php for ($i=1; $i<=10; $i++): ?>
            <option value="<?= $i ?>"><?= $i ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div>
        <label>Grupo</label>
        <input type="text" name="grupo" id="grupo" placeholder="Ej. A">
      </div>
    </div>
    <p class="hint">Para ALUMNO, Cuatrimestre y Grupo son obligatorios.</p>
  </div>

  <!-- En ALTA la contraseña debe ser OBLIGATORIA -->
  <label>Contraseña</label>
  <input type="password" name="password" required>

  <div style="margin-top:12px">
    <button type="submit" class="btn btn-blue">Registrar</button>
  </div>
</form>

<script>
(function(){
  const rolSel = document.getElementById('rol');
  const profBox = document.getElementById('profesorBox');
  const aluBox  = document.getElementById('alumnoBox');
  const area    = document.getElementById('area_academica');
  const cua     = document.getElementById('cuatrimestre');
  const grp     = document.getElementById('grupo');

  function toggleFields(){
    // Limpia requeridos antes de setear
    area && area.removeAttribute('required');
    cua  && cua.removeAttribute('required');
    grp  && grp.removeAttribute('required');

    const v = rolSel.value;
    if (v === 'PROFESOR'){
      profBox.classList.remove('hidden');
      aluBox.classList.add('hidden');
      area && area.setAttribute('required','required');
    } else if (v === 'ALUMNO'){
      aluBox.classList.remove('hidden');
      profBox.classList.add('hidden');
      cua && cua.setAttribute('required','required');
      grp && grp.setAttribute('required','required');
    } else {
      profBox.classList.add('hidden');
      aluBox.classList.add('hidden');
    }
  }

  rolSel.addEventListener('change', toggleFields);
  toggleFields(); // inicial
})();
</script>

</body>
</html>
