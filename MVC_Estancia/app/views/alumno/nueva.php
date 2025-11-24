<?php
if (session_status() === PHP_SESSION_NONE) session_start();

/* (Opcional) Si tu controlador guarda los últimos valores tras error:
   $_SESSION['solic_old'] = $_POST;  */
$old = $_SESSION['solic_old'] ?? [];
unset($_SESSION['solic_old']);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Nueva solicitud de asesoría</title>
  <link rel="stylesheet" href="../public/css/nueva_solicitud.css">
</head>
<body>

  <h1>Nueva solicitud de asesoría</h1>

  <?php if (!empty($_SESSION['flash_err'])): ?>
    <div class="alert alert-error">
      <?= htmlspecialchars($_SESSION['flash_err']); unset($_SESSION['flash_err']); ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($_SESSION['flash_ok'])): ?>
    <div class="alert alert-ok">
      <?= htmlspecialchars($_SESSION['flash_ok']); unset($_SESSION['flash_ok']); ?>
    </div>
  <?php endif; ?>

  <div class="ns-card">
    <form method="post" action="?action=alu.nueva.save" id="frmNueva" autocomplete="off">
      <div class="ns-row">
        <div class="ns-field">
          <label for="id_asignatura">Asignatura</label>
          <select name="id_asignatura" id="id_asignatura" required>
            <option value="">— Selecciona —</option>
            <?php foreach ($asignaturas as $a): ?>
              <option value="<?= (int)$a['id_asignatura'] ?>"
                      <?= (($old['id_asignatura'] ?? '') == $a['id_asignatura']) ? 'selected' : '' ?>>
                <?= htmlspecialchars(($a['clave'] ?? '') . ' — ' . $a['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="ns-field">
          <label for="id_profesor">Profesor</label>
          <select name="id_profesor" id="id_profesor" required disabled>
            <option value="">— Selecciona una asignatura primero —</option>
          </select>
        </div>
      </div>

      <div class="ns-row">
        <div class="ns-field">
          <label for="fecha">Fecha</label>
          <input type="date" name="fecha" id="fecha" required
                 value="<?= htmlspecialchars($old['fecha'] ?? '') ?>">
        </div>
        <div class="ns-field">
          <label for="hora">Hora</label>
          <input type="time" name="hora" id="hora" required
                 value="<?= htmlspecialchars($old['hora'] ?? '') ?>">
        </div>
      </div>

      <div class="ns-field">
        <label for="comentarios">Comentarios</label>
        <textarea name="comentarios" id="comentarios" rows="4" placeholder="Opcional..."><?= htmlspecialchars($old['comentarios'] ?? '') ?></textarea>
        <div class="ns-help">Describe brevemente el tema o duda a revisar.</div>
      </div>

      <div class="ns-actions">
        <button type="submit" class="btn btn-primary">Enviar solicitud</button>
        <a href="?action=alu.home" class="btn btn-ghost">Cancelar</a>
      </div>
    </form>
  </div>

<script>
// fecha mínima = hoy
const fecha = document.getElementById('fecha');
fecha.min = new Date().toISOString().slice(0,10);

// dependiente: profesores por asignatura
const selAsig = document.getElementById('id_asignatura');
const selProf = document.getElementById('id_profesor');
const oldProfesor = <?= json_encode($old['id_profesor'] ?? '') ?>;

async function loadProfes(){
  const id = selAsig.value;
  selProf.innerHTML = '<option value="">Cargando…</option>';
  selProf.disabled = true;

  if (!id) {
    selProf.innerHTML = '<option value="">— Selecciona una asignatura primero —</option>';
    return;
  }
  try {
    const resp = await fetch(`?action=api.profesores&id_asignatura=${encodeURIComponent(id)}`, {
      headers: {'Accept':'application/json'}
    });
    const data = await resp.json();

    if (!Array.isArray(data) || data.length === 0) {
      selProf.innerHTML = '<option value="">(sin profesores disponibles)</option>';
      return;
    }

    selProf.innerHTML = '<option value="">— Selecciona —</option>';
    data.forEach(p => {
      const opt = document.createElement('option');
      opt.value = p.id_profesor;
      opt.textContent = p.nombre;
      if (String(oldProfesor) === String(p.id_profesor)) opt.selected = true;
      selProf.appendChild(opt);
    });
    selProf.disabled = false;
  } catch (e) {
    selProf.innerHTML = '<option value="">Error al cargar</option>';
  }
}

selAsig.addEventListener('change', loadProfes);

// Si venimos de un error y ya había asignatura seleccionada, carga profesores:
if (selAsig.value) loadProfes();
</script>
</body>
</html>
