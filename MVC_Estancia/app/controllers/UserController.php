<?php
// app/controllers/UserController.php
class UserController {
    private PDO $db;

    public function __construct(PDO $connection) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db = $connection;
    }

    /* ---------- Guards ---------- */
    private function requireAdmin(): void {
        if (($_SESSION['user']['rol'] ?? '') !== 'ADMIN') {
            header('Location:?action=login'); exit;
        }
    }

    /* ================= LISTAR ================= */
    // GET ?action=usuarios [&rol=ALUMNO|PROFESOR|ADMIN] [&q=texto]
   public function consultarUsuarios(): void
{
    $this->requireAdmin();

    // Lee filtros (acepta ?q=... o ?buscar=...)
    $rol    = strtoupper(trim($_GET['rol'] ?? ''));                  // ADMIN | PROFESOR | ALUMNO | ''
    $activo = trim($_GET['activo'] ?? '');                            // '1' | '0' | '' | 'TODOS'
    $q      = trim($_GET['q'] ?? ($_GET['buscar'] ?? ''));            // texto libre

    $where  = [];
    $params = [];

    // Filtro por rol
    if (in_array($rol, ['ADMIN', 'PROFESOR', 'ALUMNO'], true)) {
        $where[]        = 'u.rol = :rol';
        $params[':rol'] = $rol;
    }

    // Filtro por activo (solo 0/1; 'TODOS' o vacío no filtra)
    if ($activo !== '' && strtoupper($activo) !== 'TODOS') {
        $v = (int)$activo;
        if ($v === 0 || $v === 1) {
            $where[]        = 'COALESCE(u.activo,1) = :ac';
            $params[':ac']  = $v;
        }
    }

    // Búsqueda por nombre o usuario
    if ($q !== '') {
        // Usa placeholders distintos para evitar problemas con PDO
        $where[]        = '(u.nombre LIKE :q1 OR u.username LIKE :q2)';
        $like           = '%' . $q . '%';
        $params[':q1']  = $like;
        $params[':q2']  = $like;
    }

    $sql = 'SELECT u.id_usuario,
                   u.nombre,
                   u.username,
                   u.rol,
                   COALESCE(u.activo,1) AS activo
            FROM usuarios u';

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY u.id_usuario DESC';

    try {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        $usuarios = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        // Log y lista vacía para no romper la vista
        error_log('consultarUsuarios(): ' . $e->getMessage());
        $usuarios = [];
    }

    // Mantén estos nombres para la vista
    $filtros = ['rol' => $rol, 'activo' => $activo, 'q' => $q];

    // Carga de la vista
    $vista = __DIR__ . '/../views/users/list_users.php';
    include $vista;
}



    /* ================ NUEVO (GET) ================= */
    // GET ?action=usuario.nuevo
    public function formNuevo(): void {
        $this->requireAdmin();
        $vista = __DIR__ . '/../views/users/form_insert.php';
        if (is_file($vista)) { include $vista; return; }

        header('Content-Type:text/plain; charset=utf-8');
        echo "Falta la vista views/users/form_insert.php";
    }

    /* ================ INSERTAR (POST) ================ */
    // POST ?action=usuario.guardar
    public function insertUsuario(): void {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location:?action=usuarios'); exit; }

        $nombre   = trim($_POST['nombre'] ?? '');
        $username = trim($_POST['username'] ?? ($_POST['usuario'] ?? ''));
        $rol      = strtoupper(trim($_POST['rol'] ?? 'ALUMNO'));
        $sexo     = strtoupper(trim($_POST['sexo'] ?? 'O'));
        if (!in_array($sexo, ['M','F','O'], true)) $sexo = 'O';

        $matricula    = trim($_POST['matricula'] ?? '');
        $cuatrimestre = ($_POST['cuatrimestre'] === '' ? null : (int)$_POST['cuatrimestre']);
        $grupo        = trim($_POST['grupo'] ?? '');
        $area         = trim($_POST['area_academica'] ?? '');
        $password     = (string)($_POST['password'] ?? '');

        if ($nombre==='' || $username==='' || $password==='' || !in_array($rol,['ADMIN','PROFESOR','ALUMNO'],true)) {
            $_SESSION['error']='Datos incompletos.';
            header('Location:?action=usuario.nuevo'); exit;
        }

        if ($rol==='ALUMNO') {
            if ($matricula==='' || $cuatrimestre===null || $grupo==='') {
                $_SESSION['error']='Para ALUMNO: matrícula, cuatrimestre y grupo.';
                header('Location:?action=usuario.nuevo'); exit;
            }
            $area = null;
        } elseif ($rol==='PROFESOR') {
            if ($matricula==='' || $area==='') {
                $_SESSION['error']='Para PROFESOR: matrícula y área académica.';
                header('Location:?action=usuario.nuevo'); exit;
            }
            $cuatrimestre = null; $grupo = null;
        } else {
            $matricula = $cuatrimestre = $grupo = $area = null;
        }

        $st = $this->db->prepare("SELECT 1 FROM usuarios WHERE username=:u LIMIT 1");
        $st->execute([':u'=>$username]);
        if ($st->fetchColumn()) {
            $_SESSION['error']='El usuario ya existe.';
            header('Location:?action=usuario.nuevo'); exit;
        }

        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ok = $this->db->prepare("
                INSERT INTO usuarios
                    (nombre, username, password_hash, rol, activo, sexo,
                     matricula, cuatrimestre, `grupo`, area_academica, actualizado_en)
                VALUES
                    (:n, :u, :h, :r, 1, :s, :m, :c, :g, :a, NOW())
            ")->execute([
                ':n'=>$nombre, ':u'=>$username, ':h'=>$hash, ':r'=>$rol, ':s'=>$sexo,
                ':m'=>$matricula, ':c'=>$cuatrimestre, ':g'=>$grupo, ':a'=>$area
            ]);

            $_SESSION['ok'] = $ok ? 'Usuario creado.' : 'No se pudo crear.';
            header('Location:?action=usuarios'); exit;
        } catch (Throwable $e) {
            $_SESSION['error']='No se pudo crear.';
            header('Location:?action=usuario.nuevo'); exit;
        }
    }

    /* ================ EDITAR (GET) ================ */
    // GET ?action=usuario.editar&id=#
    public function formEditar(int $id): void {
        $this->requireAdmin();
        if ($id <= 0) { header('Location:?action=usuarios'); exit; }

        $st = $this->db->prepare("
            SELECT id_usuario, nombre, username, rol, activo, sexo,
                   matricula, cuatrimestre, `grupo`, area_academica
              FROM usuarios
             WHERE id_usuario=:id LIMIT 1
        ");
        $st->execute([':id'=>$id]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        if (!$u) { header('Location:?action=usuarios'); exit; }

        $user = $u;
        $vista = __DIR__ . '/../views/users/form_update.php'; // <- tu nombre de archivo
        if (is_file($vista)) { include $vista; return; }

        header('Content-Type:text/plain; charset=utf-8');
        echo "Falta la vista views/users/form_update.php";
    }

    /* ================ ACTUALIZAR (POST) ================ */
    // POST ?action=usuario.update
    public function actualizarUsuario(): void {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location:?action=usuarios'); exit; }

        $id         = (int)($_POST['id_usuario'] ?? 0);
        $nombre     = trim($_POST['nombre'] ?? '');
        $username   = trim($_POST['username'] ?? '');
        $rol        = strtoupper(trim($_POST['rol'] ?? 'ALUMNO'));
        $activo     = isset($_POST['activo']) ? 1 : 0;
        $sexo       = strtoupper(trim($_POST['sexo'] ?? 'O')); if (!in_array($sexo,['M','F','O'],true)) $sexo='O';

        $matricula    = trim($_POST['matricula'] ?? '');
        $cuatrimestre = ($_POST['cuatrimestre'] === '' ? null : (int)$_POST['cuatrimestre']);
        $grupo        = trim($_POST['grupo'] ?? '');
        $area         = trim($_POST['area_academica'] ?? '');

        $pass1 = trim($_POST['password'] ?? '');
        $pass2 = trim($_POST['password2'] ?? '');

        if ($id<=0 || $nombre==='' || $username==='' || !in_array($rol,['ADMIN','PROFESOR','ALUMNO'],true)) {
            $_SESSION['error']='Datos incompletos.';
            header('Location:?action=usuario.editar&id='.$id); exit;
        }

        $st = $this->db->prepare("SELECT 1 FROM usuarios WHERE username=:u AND id_usuario<>:id LIMIT 1");
        $st->execute([':u'=>$username, ':id'=>$id]);
        if ($st->fetchColumn()) {
            $_SESSION['error']='El usuario ya existe.';
            header('Location:?action=usuario.editar&id='.$id); exit;
        }

        if ($rol==='ALUMNO') {
            if ($matricula==='' || $cuatrimestre===null || $grupo==='') {
                $_SESSION['error']='Para ALUMNO: matrícula, cuatrimestre y grupo.';
                header('Location:?action=usuario.editar&id='.$id); exit;
            }
            $area = null;
        } elseif ($rol==='PROFESOR') {
            if ($matricula==='' || $area==='') {
                $_SESSION['error']='Para PROFESOR: matrícula y área académica.';
                header('Location:?action=usuario.editar&id='.$id); exit;
            }
            $cuatrimestre = null; $grupo = null;
        } else { // ADMIN
            $matricula = $cuatrimestre = $grupo = $area = null;
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare("
                UPDATE usuarios SET
                    nombre=:n, username=:u, rol=:r, activo=:a, sexo=:s,
                    matricula=:m, cuatrimestre=:c, `grupo`=:g, area_academica=:aa,
                    actualizado_en=NOW()
                 WHERE id_usuario=:id LIMIT 1
            ")->execute([
                ':n'=>$nombre, ':u'=>$username, ':r'=>$rol, ':a'=>$activo, ':s'=>$sexo,
                ':m'=>$matricula, ':c'=>$cuatrimestre, ':g'=>$grupo, ':aa'=>$area, ':id'=>$id
            ]);

            if ($pass1 !== '') {
                if ($pass1 !== $pass2) throw new RuntimeException('Las contraseñas no coinciden.');
                $hash = password_hash($pass1, PASSWORD_DEFAULT);
                $this->db->prepare("UPDATE usuarios SET password_hash=:h, actualizado_en=NOW() WHERE id_usuario=:id")
                         ->execute([':h'=>$hash, ':id'=>$id]);
            }

            $this->db->commit();
            $_SESSION['ok']='Usuario actualizado.';
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            $_SESSION['error']='No se pudo actualizar.';
        }

        header('Location:?action=usuarios'); exit;
    }

    /* ============ ACTIVAR / DESACTIVAR ============ */
    // GET ?action=usuario.desactivar&id=#
    // GET ?action=usuario.activar&id=#
    public function toggleActivo(int $id, int $to): void {
        $this->requireAdmin();
        if ($id<=0) { header('Location:?action=usuarios'); exit; }

        if (!empty($_SESSION['user']['id_usuario']) && (int)$_SESSION['user']['id_usuario']===$id) {
            $_SESSION['error']='No puedes cambiar tu propio estado.'; header('Location:?action=usuarios'); exit;
        }

        $to = $to ? 1 : 0;
        $ok = $this->db->prepare("UPDATE usuarios SET activo=:a, actualizado_en=NOW() WHERE id_usuario=:id LIMIT 1")
                       ->execute([':a'=>$to, ':id'=>$id]);
        $_SESSION['ok'] = $ok ? 'Estado actualizado.' : 'No se pudo actualizar.';
        header('Location:?action=usuarios'); exit;
    }

    /* ================= ELIMINAR ================= */
    // GET ?action=usuario.eliminar&id=#
    public function eliminarUsuario(int $id): void {
        $this->requireAdmin();
        if ($id<=0) { header('Location:?action=usuarios'); exit; }

        if (!empty($_SESSION['user']['id_usuario']) && (int)$_SESSION['user']['id_usuario']===$id) {
            $_SESSION['error']='No puedes eliminar tu propia cuenta.'; header('Location:?action=usuarios'); exit;
        }

        try {
            $ok = $this->db->prepare("DELETE FROM usuarios WHERE id_usuario=:id LIMIT 1")
                           ->execute([':id'=>$id]);
            $_SESSION['ok'] = $ok ? 'Usuario eliminado.' : 'No se pudo eliminar.';
        } catch (Throwable $e) {
            $_SESSION['error']='No se pudo eliminar (restricción de FK).';
        }
        header('Location:?action=usuarios'); exit;
    }
}
