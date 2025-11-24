<?php
// Normalizamos variables que vienen del controlador:
if (!isset($usuarios) && isset($rows)) $usuarios = $rows;
$filtros = $filtros ?? ['rol'=>'', 'activo'=>'', 'q'=>''];

// Helper para construir URLs preservando filtros
function u(string $action, array $args = []): string {
    $params = array_merge($_GET, $args);
    $params['action'] = $action;
    // Limpiamos valores vacíos
    foreach ($params as $k => $v) if ($v === '') unset($params[$k]);
    return '?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Gestión de Usuarios</title>
<link rel="stylesheet" href="../public/css/list_users.css">
</head>
<body>

<div style="display:flex;gap:8px;align-items:center;margin:8px 0 12px">
  <a class="btn btn-gray" href="<?= u('admin.home') ?>">← Volver al panel</a>

  <div style="margin-left:auto;display:flex;gap:6px">
    <!-- Chips de rol -->
    <a class="btn btn-gray" href="<?= u('usuarios', ['rol' => 'ALUMNO']) ?>">Ver alumnos</a>
    <a class="btn btn-gray" href="<?= u('usuarios', ['rol' => 'PROFESOR']) ?>">Ver profesores</a>
    <a class="btn btn-gray" href="<?= u('usuarios', ['rol' => 'ADMIN']) ?>">Ver admins</a>
    <a class="btn btn-gray" href="<?= u('usuarios', ['rol' => '']) ?>">Todos</a>

    <!-- Filtro activo -->
    <form method="get" action="" style="display:inline-flex;gap:6px">
      <input type="hidden" name="action" value="usuarios">
      <input type="hidden" name="rol" value="<?= htmlspecialchars($filtros['rol']) ?>">
      <select name="activo">
        <option value=""  <?= $filtros['activo']===''?'selected':'' ?>>Activo: (Todos)</option>
        <option value="1" <?= $filtros['activo']==='1'?'selected':'' ?>>Solo activos</option>
        <option value="0" <?= $filtros['activo']==='0'?'selected':'' ?>>Solo inactivos</option>
      </select>

      <!-- Búsqueda -->
      <input type="search" name="q" placeholder="Buscar nombre/usuario" value="<?= htmlspecialchars($filtros['q']) ?>">
      <button class="btn btn-blue" type="submit">Filtrar</button>
    </form>

    <a class="btn btn-blue" href="<?= u('usuario.nuevo') ?>">+ Nuevo usuario</a>
  </div>
</div>


<?php if(!empty($_SESSION['ok'])): ?>
  <div class="flash okmsg"><?= htmlspecialchars($_SESSION['ok']); unset($_SESSION['ok']); ?></div>
<?php endif; ?>
<?php if(!empty($_SESSION['error'])): ?>
  <div class="flash errmsg"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
<?php endif; ?>

<table>
  <thead>
    <tr>
      <th>ID</th><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Activo</th><th>Acciones</th>
    </tr>
  </thead>
  <tbody>
    <?php $usuarios = $usuarios ?? []; ?>
    <?php if(empty($usuarios)): ?>
      <tr><td colspan="6">No hay usuarios para mostrar.</td></tr>
    <?php else: foreach ($usuarios as $user): ?>
      <tr>
        <td><?= (int)$user['id_usuario'] ?></td>
        <td><?= htmlspecialchars($user['nombre']) ?></td>
        <td><?= htmlspecialchars($user['username']) ?></td>
        <td><?= htmlspecialchars($user['rol']) ?></td>
        <td><?= ((int)$user['activo']===1) ? '<span class="pill ok">Sí</span>' : '<span class="pill no">No</span>' ?></td>
        <td class="actions">
          <!-- Editar debe abrir el FORM de edición (GET) -->
          <a class="btn btn-blue" href="?action=usuario.editar&id=<?= (int)$user['id_usuario'] ?>">Editar</a>
          <!-- Eliminar puede seguir GET (idealmente POST) -->
          <a class="btn btn-gray" style="color:#b91c1c;border-color:#fecaca" 
             href="?action=usuario.eliminar&id=<?= (int)$user['id_usuario'] ?>"
             onclick="return confirm('¿Seguro que deseas eliminar este usuario?')">Eliminar</a>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>

</body>
</html>
