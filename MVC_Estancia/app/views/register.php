<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registro de usuario</title>
  <link rel="stylesheet" href="../public/css/register.css">
</head>
<body>
<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<?php $old = $_SESSION['old_reg'] ?? []; $rolOld = $old['rol'] ?? 'ALUMNO'; ?>

<div class="card">
  <div class="brand">
    <div class="logo">A</div>
    <div>
      <h1>Crear cuenta</h1>
      <p class="sub">Solo alumnos y profesores</p>
    </div>
  </div>

  <?php if (!empty($_SESSION['error'])): ?>
    <div class="error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
  <?php endif; ?>

  <form method="post" action="?action=doRegister" autocomplete="off" id="regForm">
    <label>Rol</label>
    <select name="rol" id="rol">
      <option value="ALUMNO"   <?= $rolOld==='ALUMNO'?'selected':'' ?>>ALUMNO</option>
      <option value="PROFESOR" <?= $rolOld==='PROFESOR'?'selected':'' ?>>PROFESOR</option>
    </select>

    <label>Nombre</label>
    <input name="nombre" required placeholder="Tu nombre completo"
           value="<?= htmlspecialchars($old['nombre'] ?? '') ?>">

    <label>Usuario</label>
    <input name="username" required placeholder="tu.usuario"
           value="<?= htmlspecialchars($old['username'] ?? '') ?>">

    <div class="row">
      <div>
        <label>Matrícula</label>
        <input name="matricula" placeholder="Ej. ALU123 / PROF123"
               value="<?= htmlspecialchars($old['matricula'] ?? '') ?>">
      </div>
      <div>
        <label>Sexo</label>
        <?php $sx = $old['sexo'] ?? 'O'; ?>
        <select name="sexo">
          <option value="M" <?= $sx==='M'?'selected':'' ?>>M</option>
          <option value="F" <?= $sx==='F'?'selected':'' ?>>F</option>
          <option value="O" <?= $sx==='O'?'selected':'' ?>>O</option>
        </select>
      </div>
    </div>

    <!-- BLOQUE ALUMNO -->
    <div id="camposAlumno" class="<?= $rolOld==='ALUMNO' ? '' : 'hidden' ?>">
      <div class="row">
        <div>
          <label>Cuatrimestre</label>
          <select name="cuatrimestre" id="cuatrimestre">
            <option value="">Selecciona…</option>
            <?php
              $cuaOld = isset($old['cuatrimestre']) ? (string)$old['cuatrimestre'] : '';
              for ($i=1; $i<=10; $i++):
            ?>
              <option value="<?= $i ?>" <?= $cuaOld===(string)$i ? 'selected' : '' ?>><?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div>
          <label>Grupo</label>
          <input name="grupo" id="grupo" placeholder="Ej. 3A"
                 value="<?= htmlspecialchars($old['grupo'] ?? '') ?>">
        </div>
      </div>
    </div>

    <!-- BLOQUE PROFESOR -->
    <div id="camposProfesor" class="<?= $rolOld==='PROFESOR' ? '' : 'hidden' ?>">
      <label>Área Académica</label>
      <input name="area_academica" id="area_academica"
             placeholder="Ej. Matemáticas / Informática"
             value="<?= htmlspecialchars($old['area_academica'] ?? '') ?>">
    </div>

    <label>Contraseña</label>
    <input type="password" name="password" required placeholder="••••••••">

    <button class="btn" type="submit">Registrarme</button>
  </form>

  <a class="link" href="?action=login">Ya tengo cuenta</a>
</div>

<script>
  // Toggle de bloques y requisitos
  const rolSel   = document.getElementById('rol');
  const aluBox   = document.getElementById('camposAlumno');
  const profBox  = document.getElementById('camposProfesor');
  const cuaSel   = document.getElementById('cuatrimestre');
  const grupoInp = document.getElementById('grupo');
  const areaInp  = document.getElementById('area_academica');

  function setAlumnoRequired(on){
    if (!cuaSel || !grupoInp) return;
    if (on){
      cuaSel.setAttribute('required','required');
      grupoInp.setAttribute('required','required');
      areaInp && areaInp.removeAttribute('required');
    } else {
      cuaSel.removeAttribute('required');
      grupoInp.removeAttribute('required');
    }
  }

  function setProfesorRequired(on){
    if (areaInp){
      if (on){ areaInp.setAttribute('required','required'); }
      else { areaInp.removeAttribute('required'); }
    }
  }

  function toggleRole(){
    const isProf = rolSel.value === 'PROFESOR';
    if (isProf){
      profBox.classList.remove('hidden');
      aluBox.classList.add('hidden');
      setAlumnoRequired(false);
      setProfesorRequired(true);
    } else {
      aluBox.classList.remove('hidden');
      profBox.classList.add('hidden');
      setAlumnoRequired(true);
      setProfesorRequired(false);
    }
  }

  rolSel.addEventListener('change', toggleRole);
  // Estado inicial según $rolOld
  toggleRole();
</script>
</body>
</html>
