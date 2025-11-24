<?php
class AuthController {
    private PDO $db;

    public function __construct(PDO $connection) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db = $connection;
    }

    /** ====== Helpers ====== */
    private function userIdCol(): string {
        return 'id_usuario'; // en tu BD es así
    }
    private function loginCol(): string {
        // username por defecto; fallback a 'usuario' si existiera
        $r = $this->db->query("SHOW COLUMNS FROM usuarios LIKE 'username'")->fetch();
        if ($r) return 'username';
        $r = $this->db->query("SHOW COLUMNS FROM usuarios LIKE 'usuario'")->fetch();
        return $r ? 'usuario' : 'username';
    }

    public function showLogin(): void {
        // Si tienes vista, inclúyela; si no, mensaje mínimo
        $vista = "../app/views/login.php";
        if (is_file($vista)) { include $vista; return; }
        header('Content-Type:text/plain; charset=utf-8');
        echo "LOGIN: envía POST username/password a ?action=doLogin";
    }

    public function login(): void {
        $u = trim($_POST['username'] ?? $_POST['usuario'] ?? '');
        $p = (string)($_POST['password'] ?? '');

        if ($u === '' || $p === '') {
            $_SESSION['error'] = 'Usuario y contraseña requeridos.';
            header("Location: ?action=login"); exit;
        }

        $idCol   = $this->userIdCol();
        $userCol = $this->loginCol();

        $sql = "SELECT {$idCol} AS id_usuario, nombre, {$userCol} AS username, rol, COALESCE(activo,1) AS activo, password_hash
                FROM usuarios
                WHERE {$userCol} = :u
                LIMIT 1";
        $st = $this->db->prepare($sql);
        $st->execute([':u'=>$u]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $_SESSION['error'] = 'Credenciales inválidas.';
            header("Location: ?action=login"); exit;
        }
        if ((int)$row['activo'] !== 1) {
            $_SESSION['error'] = 'Usuario inactivo.';
            header("Location: ?action=login"); exit;
        }

        $hash = (string)($row['password_hash'] ?? '');
        $ok = false;
        if ($hash !== '' && str_starts_with($hash, '$')) {
            $ok = password_verify($p, $hash);
        } else {
            // tolerancia si guardaron plano (no recomendado)
            $ok = ($p === $hash);
        }
        if (!$ok) {
            $_SESSION['error'] = 'Credenciales inválidas.';
            header("Location: ?action=login"); exit;
        }

        $_SESSION['user'] = [
            'id_usuario' => (int)$row['id_usuario'],
            'nombre'     => $row['nombre'],
            'username'   => $row['username'],
            'rol'        => strtoupper($row['rol']),
        ];

        $rol = $_SESSION['user']['rol'];
        if ($rol === 'ADMIN')    { header("Location: ?action=admin.home");  exit; }
        if ($rol === 'PROFESOR') { header("Location: ?action=prof.home");   exit; }
        if ($rol === 'ALUMNO')   { header("Location: ?action=alu.home");    exit; }
        header("Location: ?action=login"); exit;
    }

    public function logout(): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
        header("Location: ?action=login"); exit;
    }

    /* Registro simple opcional (si no lo usas, ignora) */
    public function showRegister(): void {
        $vista = "../app/views/register.php";
        if (is_file($vista)) { include $vista; return; }
        header('Content-Type:text/plain; charset=utf-8');
        echo "REGISTER: POST nombre, username, password, rol (ADMIN/PROFESOR/ALUMNO) → ?action=doRegister";
    }
    public function doRegister(): void {
        $nombre   = trim($_POST['nombre'] ?? '');
        $username = trim($_POST['username'] ?? $_POST['usuario'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $rol      = strtoupper(trim($_POST['rol'] ?? 'ALUMNO'));

        if ($nombre==='' || $username==='' || $password==='') {
            $_SESSION['error'] = 'Datos incompletos para registro.';
            header("Location:?action=register"); exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sql  = "INSERT INTO usuarios (nombre, username, password_hash, rol, activo) VALUES (:n,:u,:h,:r,1)";
        try {
            $st = $this->db->prepare($sql);
            $st->execute([':n'=>$nombre, ':u'=>$username, ':h'=>$hash, ':r'=>$rol]);
            $_SESSION['ok'] = 'Usuario registrado.';
            header("Location:?action=login"); exit;
        } catch (Throwable $e) {
            $_SESSION['error'] = 'No se pudo registrar.';
            header("Location:?action=register"); exit;
        }
    }
}
