<?php
// app/controllers/AlumnoController.php
class AlumnoController {
    private PDO $db;

    public function __construct(PDO $connection){
        if (session_status() === PHP_SESSION_NONE) session_start();
        $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db = $connection;
    }

    private function requireAlumno(): void {
        if (empty($_SESSION['user']) || (($_SESSION['user']['rol'] ?? '') !== 'ALUMNO')) {
            header('Location:?action=login'); exit;
        }
    }

    /* ===================== DASHBOARD ===================== */
    public function dashboard(): void {
        $this->requireAlumno();
        $idAlumno = (int)$_SESSION['user']['id_usuario'];

        // KPIs
        $kpi = ['pend'=>0,'acept'=>0,'rech'=>0,'canc'=>0];
        $sqlKpi = "
            SELECT
              SUM(CASE WHEN s.estatus='PENDIENTE' THEN 1 ELSE 0 END) AS pend,
              SUM(CASE WHEN s.estatus='ACEPTADA'  THEN 1 ELSE 0 END) AS acept,
              SUM(CASE WHEN s.estatus='RECHAZADA' THEN 1 ELSE 0 END) AS rech,
              SUM(CASE WHEN s.estatus='CANCELADA' THEN 1 ELSE 0 END) AS canc
            FROM solicitudes s
            WHERE s.id_alumno = :id";
        $st = $this->db->prepare($sqlKpi);
        $st->execute([':id'=>$idAlumno]);
        if ($row = $st->fetch(PDO::FETCH_ASSOC)) $kpi = array_map('intval', $row);

        // Próximas (futuras) — PENDIENTE o ACEPTADA
        $proximas = [];
        try {
            $st = $this->db->prepare("
                SELECT s.id_solicitud, s.fecha, s.hora, s.estatus,
                       p.nombre AS profesor, a.nombre AS asignatura
                FROM solicitudes s
                LEFT JOIN usuarios    p ON p.id_usuario    = s.id_profesor
                LEFT JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
                WHERE s.id_alumno = :id
                  AND TIMESTAMP(s.fecha, s.hora) >= NOW()
                  AND s.estatus IN ('ACEPTADA','PENDIENTE')
                ORDER BY s.fecha, s.hora
                LIMIT 10");
            $st->execute([':id'=>$idAlumno]);
            $proximas = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) { $proximas = []; }

        // Últimas actividades
        $st = $this->db->prepare("
            SELECT s.id_solicitud, s.fecha, s.hora, s.estatus,
                   u.nombre AS profesor, a.nombre AS asignatura
            FROM solicitudes s
            LEFT JOIN usuarios    u ON u.id_usuario    = s.id_profesor
            LEFT JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
            WHERE s.id_alumno = :id
            ORDER BY s.id_solicitud DESC
            LIMIT 15");
        $st->execute([':id'=>$idAlumno]);
        $ultimas = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $alumnoNombre = $_SESSION['user']['nombre'] ?? '';
        $vista = "../app/views/alumno/dashboard.php";
        if (is_file($vista)) { include $vista; return; }

        header('Content-Type:text/plain; charset=utf-8');
        echo "Panel Alumno\n";
        echo "Pend: {$kpi['pend']} | Acept: {$kpi['acept']} | Rech: {$kpi['rech']} | Canc: {$kpi['canc']}\n";
    }

    /* ===================== NUEVA SOLICITUD ===================== */
    public function nueva(): void {
        $this->requireAlumno();
        $asignaturas = $this->db->query("
            SELECT id_asignatura, clave, nombre
            FROM asignaturas
            ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        include __DIR__ . '/../views/alumno/nueva.php';
    }

    public function apiProfesoresPorAsignatura(): void {
        if (empty($_SESSION['user'])) { http_response_code(401); echo json_encode([]); return; }
        header('Content-Type: application/json; charset=utf-8');

        $id_asig = (int)($_GET['id_asignatura'] ?? 0);
        if ($id_asig <= 0) { echo json_encode([]); return; }

        $st = $this->db->prepare("
            SELECT u.id_usuario AS id_profesor, u.nombre
            FROM profesor_asignatura pa
            JOIN usuarios u ON u.id_usuario = pa.id_profesor
            WHERE pa.id_asignatura = :id
              AND u.rol = 'PROFESOR'
              AND COALESCE(u.activo,1) = 1
            ORDER BY u.nombre");
        $st->execute([':id'=>$id_asig]);
        echo json_encode($st->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
    }

    public function nuevaSave(): void {
        $this->requireAlumno();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location:?action=alu.nueva"); exit; }

        $id_alumno     = (int)($_SESSION['user']['id_usuario'] ?? 0);
        $id_asignatura = (int)($_POST['id_asignatura'] ?? 0);
        $id_profesor   = (int)($_POST['id_profesor'] ?? 0);
        $fecha         = trim($_POST['fecha'] ?? '');
        $hora          = trim($_POST['hora'] ?? '');
        $comentarios   = trim($_POST['comentarios'] ?? '');

        $errores = [];
        if ($id_alumno <= 0)     $errores[] = 'alumno inválido';
        if ($id_asignatura <= 0) $errores[] = 'asignatura requerida';
        if ($id_profesor   <= 0) $errores[] = 'profesor requerido';
        if ($fecha === '')       $errores[] = 'fecha requerida';
        if ($hora  === '')       $errores[] = 'hora requerida';
        if ($errores) {
            $_SESSION['flash_err'] = 'Datos incompletos: ' . implode(', ', $errores);
            header("Location:?action=alu.nueva"); exit;
        }
        if (strlen($hora) === 5) $hora .= ':00';

        try {
            // validar relación profe-asignatura
            $chk = $this->db->prepare("
                SELECT 1 FROM profesor_asignatura
                WHERE id_profesor = :p AND id_asignatura = :a
                LIMIT 1");
            $chk->execute([':p'=>$id_profesor, ':a'=>$id_asignatura]);
            if (!$chk->fetchColumn()) {
                $_SESSION['flash_err'] = 'El profesor no imparte esa asignatura.';
                header("Location:?action=alu.nueva"); exit;
            }

            $st = $this->db->prepare("
                INSERT INTO solicitudes
                    (id_alumno, id_profesor, id_asignatura, fecha, hora, comentarios, estatus)
                VALUES
                    (:al, :pr, :asig, :fe, :ho, :com, 'PENDIENTE')");
            $st->execute([
                ':al'  => $id_alumno,
                ':pr'  => $id_profesor,
                ':asig'=> $id_asignatura,
                ':fe'  => $fecha,
                ':ho'  => $hora,
                ':com' => $comentarios !== '' ? $comentarios : null,
            ]);

            $_SESSION['flash_ok'] = 'Solicitud enviada correctamente.';
            header("Location:?action=alu.home"); exit;
        } catch (Throwable $e) {
            $_SESSION['flash_err'] = 'DB: ' . $e->getMessage();
            header("Location:?action=alu.nueva"); exit;
        }
    }

    /* ===================== MIS SOLICITUDES ===================== */
    public function solicitudes(): void {
        $this->requireAlumno();
        $idAlumno = (int)$_SESSION['user']['id_usuario'];

        $filtro = strtoupper(trim($_GET['estatus'] ?? 'ALL'));
        $valid = ['ALL','PENDIENTE','ACEPTADA','RECHAZADA','CANCELADA'];
        if (!in_array($filtro, $valid, true)) $filtro = 'ALL';

        $params = [':id'=>$idAlumno];
        $where  = "s.id_alumno = :id";
        if ($filtro !== 'ALL') { $where .= " AND s.estatus = :st"; $params[':st'] = $filtro; }

        $sql = "
            SELECT s.id_solicitud, s.fecha, s.hora, s.estatus,
                   a.nombre AS asignatura, p.nombre AS profesor
            FROM solicitudes s
            LEFT JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
            LEFT JOIN usuarios    p ON p.id_usuario    = s.id_profesor
            WHERE $where
            ORDER BY s.fecha DESC, s.hora DESC, s.id_solicitud DESC";

        $rows = [];
        try {
            $st = $this->db->prepare($sql);
            $st->execute($params);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) { $rows = []; }

        $vista = "../app/views/alumno/solicitudes.php";
        if (is_file($vista)) { $solicitudes = $rows; $estatusSel = $filtro; include $vista; return; }

        header('Content-Type:text/plain; charset=utf-8');
        foreach ($rows as $r) {
            echo "#{$r['id_solicitud']} {$r['fecha']} {$r['hora']} {$r['asignatura']} / {$r['profesor']} [{$r['estatus']}]\n";
        }
    }

    /* (No usada por tu router, la dejo por compatibilidad) */
    public function cancelar(): void {
        $this->requireAlumno();
        $idAlumno = (int)$_SESSION['user']['id_usuario'];
        $idSol = (int)($_GET['id'] ?? 0);
        if ($idSol <= 0) { header('Location:?action=alu.home'); exit; }

        $sql = "UPDATE solicitudes
                   SET estatus='CANCELADA'
                 WHERE id_solicitud=:id AND id_alumno=:al AND estatus='PENDIENTE'";
        $st = $this->db->prepare($sql);
        $ok = $st->execute([':id'=>$idSol, ':al'=>$idAlumno]);
        $_SESSION['flash_ok'] = $ok ? 'Solicitud cancelada.' : 'No se pudo cancelar (revisa estatus).';
        header('Location:?action=alu.home'); exit;
    }

    public function cancelarSolicitud(int $id, string $f = 'ALL'): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['user'])) { header('Location:?action=login'); exit; }

        if ($id <= 0) {
            $_SESSION['flash_err'] = 'Solicitud inválida.';
            header('Location:?action=alu.solicitudes&estatus='.urlencode($f)); exit;
        }

        try {
            $sqlSel = "SELECT id_solicitud, estatus
                       FROM solicitudes
                       WHERE id_solicitud = :id
                       LIMIT 1";
            $st = $this->db->prepare($sqlSel);
            $st->execute([':id' => $id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $_SESSION['flash_err'] = 'No se encontró la solicitud.';
            } elseif ($row['estatus'] !== 'PENDIENTE') {
                $_SESSION['flash_err'] = 'Solo puedes cancelar solicitudes PENDIENTES.';
            } else {
                $sqlUpd = "UPDATE solicitudes
                           SET estatus = 'CANCELADA'
                           WHERE id_solicitud = :id AND estatus = 'PENDIENTE'";
                $up = $this->db->prepare($sqlUpd);
                $up->execute([':id' => $id]);

                $_SESSION['flash_ok'] = ($up->rowCount() > 0)
                    ? 'Solicitud cancelada.'
                    : 'No se pudo cancelar (ya no está pendiente).';
            }
        } catch (Throwable $e) {
            $_SESSION['flash_err'] = 'Error al cancelar: '.$e->getMessage();
        }

        header('Location:?action=alu.solicitudes&estatus='.urlencode($f)); exit;
    }

    /* ===================== PERFIL ===================== */
    public function perfil(): void {
        $this->requireAlumno();
        $id = (int)$_SESSION['user']['id_usuario'];

        $st = $this->db->prepare("
            SELECT id_usuario, nombre, username, matricula, sexo,
                   cuatrimestre, `grupo`, area_academica
            FROM usuarios
            WHERE id_usuario = :id
            LIMIT 1");
        $st->execute([':id'=>$id]);
        $u = $st->fetch(PDO::FETCH_ASSOC) ?: [];

        $vista = __DIR__ . '/../views/alumno/perfil.php';
        if (is_file($vista)) { $user = $u; include $vista; return; }

        header('Content-Type:text/plain; charset=utf-8');
        print_r($u);
    }

    public function perfilSave(): void {
        $this->requireAlumno();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location:?action=alu.perfil'); exit; }

        $id         = (int)$_SESSION['user']['id_usuario'];
        $username   = trim($_POST['username'] ?? '');
        $matricula  = trim($_POST['matricula'] ?? '');
        $sexo       = strtoupper(trim($_POST['sexo'] ?? 'O'));
        if (!in_array($sexo, ['M','F','O'], true)) $sexo = 'O';
        $cuatriRaw  = trim($_POST['cuatrimestre'] ?? '');
        $cuatri     = ($cuatriRaw === '' ? null : (int)$cuatriRaw);
        $grupo      = trim($_POST['grupo'] ?? '');
        $area       = trim($_POST['area_academica'] ?? '');

        $pass1 = trim($_POST['password']  ?? '');
        $pass2 = trim($_POST['password2'] ?? '');

        // username único (excepto yo)
        $st = $this->db->prepare("SELECT 1 FROM usuarios WHERE username = :u AND id_usuario <> :id LIMIT 1");
        $st->execute([':u'=>$username, ':id'=>$id]);
        if ($username === '' || $st->fetchColumn()) {
            $_SESSION['flash_err'] = 'Usuario vacío o ya en uso.';
            header('Location:?action=alu.perfil'); exit;
        }

        try {
            $this->db->beginTransaction();

            $ok = $this->db->prepare("
                UPDATE usuarios
                   SET username = :u,
                       matricula = :m,
                       sexo = :s,
                       cuatrimestre = :c,
                       `grupo` = :g,
                       area_academica = :a,
                       actualizado_en = NOW()
                 WHERE id_usuario = :id
            ")->execute([
                ':u'=>$username, ':m'=>$matricula, ':s'=>$sexo,
                ':c'=>$cuatri, ':g'=>$grupo, ':a'=>$area, ':id'=>$id
            ]);

            if ($ok && $pass1 !== '') {
                if ($pass1 !== $pass2) throw new RuntimeException('Las contraseñas no coinciden.');
                $hash = password_hash($pass1, PASSWORD_DEFAULT);
                $this->db->prepare("UPDATE usuarios SET password_hash = :h, actualizado_en = NOW() WHERE id_usuario = :id")
                         ->execute([':h'=>$hash, ':id'=>$id]);
            }

            $this->db->commit();
            $_SESSION['user']['username'] = $username;
            $_SESSION['flash_ok'] = 'Perfil actualizado.';
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            $_SESSION['flash_err'] = 'No se pudo actualizar el perfil.';
        }

        header('Location:?action=alu.perfil'); exit;
    }

    public function historial(): void {
        $this->requireAlumno();
        echo "Historial (pendiente)";
    }

    /* ===================== HORARIOS DE PROFESORES ===================== */

    // Listado con búsqueda + último PDF por profesor
public function horariosProfesores(): void {
    if (session_status()===PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user']) || ($_SESSION['user']['rol']??'')!=='ALUMNO') {
        header('Location:?action=login'); exit;
    }

    // NOTA: usamos d.periodo y d.subido_en (no existe d.anio en tu tabla)
    $sql = "
      SELECT 
        u.id_usuario,
        u.nombre,
        (
          SELECT d.periodo
          FROM disponibilidades d
          WHERE d.id_profesor = u.id_usuario
          ORDER BY d.subido_en DESC
          LIMIT 1
        ) AS periodo,
        (
          SELECT d.subido_en
          FROM disponibilidades d
          WHERE d.id_profesor = u.id_usuario
          ORDER BY d.subido_en DESC
          LIMIT 1
        ) AS subido_en,
        (
          SELECT d.id_disponibilidad
          FROM disponibilidades d
          WHERE d.id_profesor = u.id_usuario
          ORDER BY d.subido_en DESC
          LIMIT 1
        ) AS id_disp
      FROM usuarios u
      WHERE u.rol='PROFESOR'
      ORDER BY u.nombre";
    
    $profes = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $vista = __DIR__ . '/../views/alumno/horarios.php';
    if (is_file($vista)) { include $vista; return; }

    header('Content-Type:text/plain; charset=utf-8');
    print_r($profes);
}


    // Detalle/visor del PDF del profesor
    public function verHorarioProfesor(): void
{
    if (session_status()===PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user'])) { header('Location:?action=login'); exit; }

    $idProf = (int)($_GET['id_profesor'] ?? 0);
    if ($idProf <= 0) { http_response_code(400); echo "Profesor inválido"; return; }

    // Trae el último horario del profe
    $st = $this->db->prepare("
        SELECT archivo_nombre, archivo_mime, archivo_ruta, periodo
        FROM disponibilidades
        WHERE id_profesor = :p
        ORDER BY subido_en DESC
        LIMIT 1");
    $st->execute([':p'=>$idProf]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) { http_response_code(404); echo "Sin horario para este profesor."; return; }

    $relGuardada = ltrim((string)$row['archivo_ruta'], "/\\");          // ej: files/disp/2025Q4/archivo.pdf  (o files/disp/archivo.pdf si quedó mal)
    $nombre      = $row['archivo_nombre'] ?: basename($relGuardada);
    $periodo     = trim((string)$row['periodo']);
    $mime        = $row['archivo_mime'] ?: 'application/pdf';

    // Rutas candidatas (de la más fiable a fallback)
    $candidatesRel = [];
    if ($relGuardada !== '')               $candidatesRel[] = $relGuardada;                         // lo que venga en DB
    $candidatesRel[] = 'files/disp/'.$nombre;                                                       // sin periodo
    if ($periodo !== '')                   $candidatesRel[] = 'files/disp/'.$periodo.'/'.$nombre;   // con periodo

    // Resuelve /public por dos vías (seguro en Windows/XAMPP)
    $bases = [];
    $baseA = realpath(__DIR__ . '/../../public');                         // app/controllers -> ../../public
    if ($baseA) $bases[] = $baseA;
    $baseB = realpath(dirname($_SERVER['SCRIPT_FILENAME']).'/../public'); // config/index.php -> ../public
    if ($baseB) $bases[] = $baseB;

    $fileFs = '';
    foreach ($candidatesRel as $rel) {
        $relNorm = str_replace(['\\','/'], DIRECTORY_SEPARATOR, $rel);
        foreach ($bases as $base) {
            $try = $base . DIRECTORY_SEPARATOR . $relNorm;
            if (is_file($try)) { $fileFs = $try; break 2; }
        }
    }

    if ($fileFs === '') {
        http_response_code(404);
        echo "Archivo no encontrado.";
        // Para depurar, descomenta la línea siguiente:
        // echo "<br>Busqué: ".htmlspecialchars(implode(' | ', $candidatesRel));
        return;
    }

    while (ob_get_level()>0) ob_end_clean(); // evita PDF en blanco
    header('Content-Type: '.$mime);
    header('Content-Length: '.filesize($fileFs));
    header('Content-Disposition: inline; filename="'.$nombre.'"');
    header('Cache-Control: private, max-age=3600');
    readfile($fileFs);
    exit;
}


}
