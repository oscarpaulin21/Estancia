<!DOCTYPE html><html lang="es"><meta charset="utf-8">
<head>
  <title>Iniciar sesión</title>
 <link rel="stylesheet" href="../public/css/login.css">
</head>
<body>
  <?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
  <div class="card">
    <div class="brand">
      <div class="logo">A</div>
      <div>
        <h1>Plataforma Asesorías</h1>
        <p class="sub">Accede con tu cuenta</p>
      </div>
    </div>

    <?php if (!empty($_SESSION['error'])): ?>
      <div class="error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <form method="post" action="?action=doLogin" autocomplete="off">
      <label>Usuario</label>
      <input name="username" required placeholder="tu.usuario">

      <label>Contraseña</label>
      <input type="password" name="password" required placeholder="••••••••">

      <button class="btn" type="submit">Entrar</button>
    </form>

    <!-- LINK DE REGISTRO (visible y azul) -->
    <a class="link" href="?action=register">Crear cuenta (alumno/profesor)</a>

    <div class="foot">¿Olvidaste tu contraseña? Contacta al administrador.</div>
  </div>
</body>
</html>
