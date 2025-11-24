<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<!doctype html><meta charset="utf-8"><title>Usuarios</title>

<h1>Usuarios</h1>

<p>
  <a href="?action=usuario.nuevo">+ Nuevo usuario</a> |
  <a href="?action=admin.home">Volver al panel</a>
</p>

<form method="get" action="">
  <input type="hidden" name="action" value="usuarios">
  Rol:
  <select name="rol">
    <option value="">(Todos)</option>
    <option value="ADMIN"    <?= ($_GET['rol']??'')==='ADMIN'?'selected':'' ?>>ADMIN</option>
    <option value="PROFESOR" <?= ($_GET['rol']??'')==='PROFESOR'?'selected':'' ?>>PROFESOR</option>
    <option value="ALUMNO"   <?= ($_GET['rol']??'')==='ALUMNO'?'selected':'' ?>>ALUMNO</option>
  </select>
  Activo:
  <select name="activo">
    <option value="">(Todos)</option>
    <option value="1" <?= ($_GET['activo']??'')==='1'?'selected':'' ?>>Sí</option>
    <option value="0" <?= ($_GET['activo']??'')==='0'?'selected':'' ?>>No</option>
  </select>
  Buscar: <input name="q" value="<?= htmlspecialchars($_GET['q']??'') ?>">
  <button>Filtrar</button>
</form>

<table border="1" cellpadding="6" cellspacing="0">
  <thead>
    <tr>
      <th>ID</th><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Activo</th><th>Acciones</th>
    </tr>
  </thead>
  <tbody>
    <?php if (!empty($usuarios)): foreach ($usuarios as $u): ?>
      <tr>
        <td><?= (int)$u['id_usuario'] ?></td>
        <td><?= htmlspecialchars($u['nombre']) ?></td>
        <td><?= htmlspecialchars($u['usuario']) /* viene del alias username AS usuario */ ?></td>
        <td><?= htmlspecialchars($u['rol']) ?></td>
        <td><?= (int)$u['activo'] ? 'Sí' : 'No' ?></td>
        <td>
          <a href="?action=usuario.editar&id=<?= (int)$u['id_usuario'] ?>">Editar</a> |
          <a href="?action=usuario.toggle&id=<?= (int)$u['id_usuario'] ?>">
            <?= (int)$u['activo'] ? 'Desactivar' : 'Activar' ?>
          </a> |
          <a href="?action=usuario.eliminar&id=<?= (int)$u['id_usuario'] ?>"
             onclick="return confirm('¿Eliminar usuario?')">Eliminar</a>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="6">No hay usuarios.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
