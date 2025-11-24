<?php
declare(strict_types=1);
use PhpOffice\PhpSpreadsheet\IOFactory;
class ProfesorController {
    private PDO $db;

    public function __construct(PDO $c){
        if (session_status() === PHP_SESSION_NONE) session_start();
        $c->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db = $c;
    }

    private function requireProfesor(): void {
        if (empty($_SESSION['user']) || ($_SESSION['user']['rol'] ?? '') !== 'PROFESOR') {
            header("Location:?action=login"); exit;
        }
    }

    /* ============ DASHBOARD ============ */
    public function dashboard(): void {
    $this->requireProfesor();
    $idProfe = (int)$_SESSION['user']['id_usuario'];

    // Filtros opcionales
    $anio = trim($_GET['anio'] ?? '');
    $cua  = trim($_GET['cuatrimestre'] ?? ''); // reservado por si mapeas meses
    $wherePeriodo = '';
    $params = [':p'=>$idProfe];

    if ($anio !== '') {
        $wherePeriodo .= " AND YEAR(s.fecha) = :anio";
        $params[':anio'] = (int)$anio;
    }
    // Si luego quieres ligar cuatrimestre a meses, agrega aquí y concatena a $wherePeriodo.

    // KPIs
    $stats = ['recibidas'=>0,'pendientes'=>0,'aceptadas'=>0,'rechazadas'=>0,'pct_aceptacion'=>0];
    $sqlKpi = "
        SELECT
          COUNT(*)                                                     AS recibidas,
          SUM(CASE WHEN s.estatus='PENDIENTE' THEN 1 ELSE 0 END)      AS pendientes,
          SUM(CASE WHEN s.estatus='ACEPTADA'  THEN 1 ELSE 0 END)      AS aceptadas,
          SUM(CASE WHEN s.estatus='RECHAZADA' THEN 1 ELSE 0 END)      AS rechazadas
        FROM solicitudes s
        WHERE s.id_profesor = :p {$wherePeriodo}";
    try {
        $st = $this->db->prepare($sqlKpi);
        $st->execute($params);
        if ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $stats['recibidas']  = (int)$row['recibidas'];
            $stats['pendientes'] = (int)$row['pendientes'];
            $stats['aceptadas']  = (int)$row['aceptadas'];
            $stats['rechazadas'] = (int)$row['rechazadas'];

            // % aceptación sobre el total recibido (evita divisiones por cero y “inflados”)
            $total      = $stats['recibidas'];
            $aceptadas  = $stats['aceptadas'];
            $stats['pct_aceptacion'] = $total > 0 ? (int)round(100 * $aceptadas / $total, 0) : 0;
        }
    } catch (Throwable $e) {
        // error_log($e->getMessage());
    }

    // Pendientes
    $pendientes = [];
    try {
        $st = $this->db->prepare("
            SELECT s.id_solicitud, s.fecha, s.hora, s.comentarios,
                   a.nombre AS asignatura, u.nombre AS alumno
            FROM solicitudes s
            LEFT JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
            LEFT JOIN usuarios    u ON u.id_usuario    = s.id_alumno
            WHERE s.id_profesor = :p AND s.estatus='PENDIENTE'
            ORDER BY s.fecha, s.hora");
        $st->execute([':p'=>$idProfe]);
        $pendientes = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {}

    // Agenda de hoy (ACEPTADAS)
    $agendaHoy = [];
    try {
        $st = $this->db->prepare("
            SELECT s.id_solicitud, s.hora, s.estatus,
                   u.nombre AS alumno, a.nombre AS asignatura
            FROM solicitudes s
            LEFT JOIN usuarios    u ON u.id_usuario    = s.id_alumno
            LEFT JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
            WHERE s.id_profesor = :p
              AND s.estatus='ACEPTADA'
              AND s.fecha = CURDATE()
            ORDER BY s.hora");
        $st->execute([':p'=>$idProfe]);
        $agendaHoy = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {}

    $vista = "../app/views/profesor/dashboard.php";
    if (is_file($vista)) { include $vista; return; }

    header('Content-Type:text/plain; charset=utf-8');
    print_r(compact('stats','pendientes','agendaHoy'));
}

    /* ============ LISTADO COMPLETO (con filtros) ============ */
    public function solicitudes(): void {
        $this->requireProfesor();
        $idProfe = (int)$_SESSION['user']['id_usuario'];

        $estatus = strtoupper(trim($_GET['estatus'] ?? 'ALL'));
        $valid = ['ALL','PENDIENTE','ACEPTADA','RECHAZADA','CANCELADA'];
        if (!in_array($estatus,$valid,true)) $estatus = 'ALL';

        $params = [':p'=>$idProfe];
        $where  = "s.id_profesor = :p";
        if ($estatus !== 'ALL') {
            $where .= " AND s.estatus = :st";
            $params[':st'] = $estatus;
        }

        $sql = "
          SELECT s.id_solicitud, s.fecha, s.hora, s.estatus, s.comentarios,
                 a.nombre AS asignatura, u.nombre AS alumno
          FROM solicitudes s
          LEFT JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
          LEFT JOIN usuarios    u ON u.id_usuario    = s.id_alumno
          WHERE {$where}
          ORDER BY s.fecha DESC, s.hora DESC, s.id_solicitud DESC";
        $rows = [];
        try {
            $st = $this->db->prepare($sql);
            $st->execute($params);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}

        $vista = "../app/views/profesor/solicitudes.php";
        if (is_file($vista)) { $solicitudes = $rows; $estatusSel = $estatus; include $vista; return; }

        header('Content-Type:text/plain; charset=utf-8');
        foreach ($rows as $r) {
            echo "#{$r['id_solicitud']} {$r['fecha']} {$r['hora']} {$r['alumno']} / {$r['asignatura']} [{$r['estatus']}]\n";
        }
    }

    /* ============ ACEPTAR / RECHAZAR ============ */
    public function aceptar(): void { $this->updateSolicitud('ACEPTADA'); }
    public function rechazar(): void { $this->updateSolicitud('RECHAZADA'); }

    // Aliases por si tus vistas usan estos nombres:
    public function aceptarSolicitud(): void { $this->aceptar(); }          // prof.solic.aceptar
    public function rechazarSolicitud(): void { $this->rechazar(); }        // prof.solic.rechazar

    private function updateSolicitud(string $toStatus): void {
        $this->requireProfesor();
        $idProfe = (int)$_SESSION['user']['id_usuario'];
        $idSol   = (int)($_GET['id'] ?? 0);
        if ($idSol <= 0 || !in_array($toStatus, ['ACEPTADA','RECHAZADA'], true)) {
            header('Location:?action=prof.solicitudes'); exit;
        }

        try {
            $st = $this->db->prepare("
                UPDATE solicitudes
                   SET estatus = :to
                 WHERE id_solicitud = :id
                   AND id_profesor  = :p
                   AND estatus      = 'PENDIENTE'
                 LIMIT 1");
            $st->execute([':to'=>$toStatus, ':id'=>$idSol, ':p'=>$idProfe]);
            $_SESSION['flash_ok'] = $st->rowCount()
                ? 'Solicitud actualizada.'
                : 'No se pudo actualizar (verifica estatus y pertenencia).';
        } catch (Throwable $e) {
            $_SESSION['flash_err'] = 'Error al actualizar la solicitud.';
        }
        header('Location:?action=prof.solicitudes'); exit;
    }

    /* ============ ASIGNATURAS ============ */
    public function misAsignaturas(): void {
    $this->requireProfesor();
    $idProf = (int)$_SESSION['user']['id_usuario'];

    // catálogo (para seleccionar existentes)
    $catalogo = $this->db->query("
        SELECT id_asignatura, clave, nombre
        FROM asignaturas
        ORDER BY nombre
    ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // propias
    $st = $this->db->prepare("
        SELECT a.id_asignatura, a.clave, a.nombre
        FROM profesor_asignatura pa
        JOIN asignaturas a ON a.id_asignatura = pa.id_asignatura
        WHERE pa.id_profesor = :p
        ORDER BY a.nombre
    ");
    $st->execute([':p'=>$idProf]);
    $asigs = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $vista = "../app/views/profesor/asignaturas.php";
    if (is_file($vista)) { include $vista; return; }

    header('Content-Type:text/plain; charset=utf-8');
    echo "Asignaturas del profesor\n";
    foreach ($asigs as $r) echo "{$r['clave']} - {$r['nombre']}\n";
}

public function agregarAsignatura(): void {
    $this->requireProfesor();
    $idProf = (int)$_SESSION['user']['id_usuario'];
    $idAsig = (int)($_POST['id_asignatura'] ?? 0);
    if ($idAsig<=0) { $_SESSION['flash_err']='Selecciona una asignatura.'; header('Location:?action=prof.asigs'); exit; }

    try {
        $dup = $this->db->prepare("SELECT 1 FROM profesor_asignatura WHERE id_profesor=:p AND id_asignatura=:a LIMIT 1");
        $dup->execute([':p'=>$idProf, ':a'=>$idAsig]);
        if ($dup->fetchColumn()) {
            $_SESSION['flash_err']='Ya tienes esa asignatura.';
        } else {
            $ins = $this->db->prepare("INSERT INTO profesor_asignatura(id_profesor,id_asignatura) VALUES(:p,:a)");
            $ins->execute([':p'=>$idProf, ':a'=>$idAsig]);
            $_SESSION['flash_ok']='Asignatura agregada.';
        }
    } catch (Throwable $e) { $_SESSION['flash_err']='No se pudo agregar.'; }
    header('Location:?action=prof.asigs'); exit;
}

public function eliminarAsignatura(): void {
    $this->requireProfesor();
    $idProf = (int)$_SESSION['user']['id_usuario'];
    $idAsig = (int)($_GET['id'] ?? 0);
    if ($idAsig<=0) { header('Location:?action=prof.asigs'); exit; }

    try {
        $del = $this->db->prepare("DELETE FROM profesor_asignatura WHERE id_profesor=:p AND id_asignatura=:a LIMIT 1");
        $del->execute([':p'=>$idProf, ':a'=>$idAsig]);
        $_SESSION['flash_ok'] = $del->rowCount() ? 'Asignatura removida.' : 'Nada para remover.';
    } catch (Throwable $e) { $_SESSION['flash_err']='No se pudo remover.'; }
    header('Location:?action=prof.asigs'); exit;
}

/* IMPORTANTE: deshabilita la creación de catálogo desde el perfil profesor */
public function crearAsignaturaCatalogo(): void {
    $this->requireProfesor();
    $_SESSION['flash_err'] = 'Solo un ADMIN puede crear asignaturas en el catálogo.';
    header('Location:?action=prof.asigs'); exit;
}

    /* ============ PERFIL ============ */
    public function perfil(): void {
    $this->requireProfesor();
    $id = (int)$_SESSION['user']['id_usuario'];

    $st = $this->db->prepare("
        SELECT id_usuario, nombre, username, matricula, sexo, area_academica
        FROM usuarios
        WHERE id_usuario = :id
        LIMIT 1
    ");
    $st->execute([':id'=>$id]);
    $user = $st->fetch(PDO::FETCH_ASSOC) ?: [];

    $vista = "../app/views/profesor/perfil.php";
    if (is_file($vista)) { include $vista; return; }

    header('Content-Type:text/plain; charset=utf-8');
    print_r($user);
}

   public function perfilSave(): void {
    $this->requireProfesor();
    $id  = (int)$_SESSION['user']['id_usuario'];

    $nombre  = trim($_POST['nombre']  ?? '');
    $usern   = trim($_POST['username'] ?? '');
    $matri   = trim($_POST['matricula'] ?? '');
    $sexo    = strtoupper(trim($_POST['sexo'] ?? 'O'));
    $area    = trim($_POST['area_academica'] ?? '');
    $p1      = $_POST['password']  ?? '';
    $p2      = $_POST['password2'] ?? '';

    if ($nombre==='' || $usern==='') {
        $_SESSION['flash_err'] = 'Nombre y usuario son obligatorios.';
        header('Location:?action=prof.perfil'); exit;
    }
    if ($p1 !== '' && $p1 !== $p2) {
        $_SESSION['flash_err'] = 'Las contraseñas no coinciden.';
        header('Location:?action=prof.perfil'); exit;
    }

    try {
        // Construimos el UPDATE dinámico
        $sets = "nombre=:n, username=:u, matricula=:m, sexo=:s, area_academica=:a, actualizado_en=NOW()";
        $params = [
            ':n'=>$nombre, ':u'=>$usern, ':m'=>$matri,
            ':s'=>$sexo, ':a'=>$area, ':id'=>$id
        ];

        if ($p1 !== '') {
            $hash = password_hash($p1, PASSWORD_DEFAULT);
            $sets .= ", password_hash=:ph";
            $params[':ph'] = $hash;
        }

        $sql = "UPDATE usuarios SET {$sets} WHERE id_usuario=:id LIMIT 1";
        $st  = $this->db->prepare($sql);
        $st->execute($params);

        // Actualiza el nombre en sesión para que se vea al instante
        $_SESSION['user']['nombre']  = $nombre;
        $_SESSION['user']['username']= $usern;

        $_SESSION['flash_ok'] = 'Perfil actualizado.';
    } catch (Throwable $e) {
        $_SESSION['flash_err'] = 'No se pudo actualizar el perfil.';
    }
    header('Location:?action=prof.perfil'); exit;
}
/* ===================== HORARIO (PDF) ===================== */
/* Vista para subir / ver el horario del profesor */
public function horario(): void {
    $this->requireProfesor();
    $idProf = (int)$_SESSION['user']['id_usuario'];

    // Último horario del profesor
    $st = $this->db->prepare("
        SELECT id_disponibilidad, periodo, archivo_nombre, archivo_ruta, subido_en
        FROM disponibilidades
        WHERE id_profesor = :p
        ORDER BY subido_en DESC
        LIMIT 1
    ");
    $st->execute([':p'=>$idProf]);
    $last = $st->fetch(PDO::FETCH_ASSOC) ?: null;

    // Calcula rutas FS (disco) y WEB (URL) a partir de archivo_ruta (que es relativa a /public)
    $fileExists = false;
    $verUrl = null;     // URL para <iframe> y botón "Ver"
    $fsPath = null;     // para validar existencia

    if ($last && !empty($last['archivo_ruta'])) {
        $baseDir = dirname(__DIR__, 2); // .../MVC_Estancia
        $fsPath  = $baseDir . '/public' . $last['archivo_ruta'];

        // /Estancia/MVC_Estancia/public + archivo_ruta
        $baseWeb = rtrim(dirname($_SERVER['PHP_SELF'], 2), '/\\'); // => /Estancia/MVC_Estancia
        $verUrl  = $baseWeb . '/public' . $last['archivo_ruta'];

        $fileExists = is_readable($fsPath);
    }

    // Vista
    $vista = "../app/views/profesor/horarios.php";
    if (is_file($vista)) {
        $disp = $last;                // datos del horario
        $disp_file_exists = $fileExists;
        $disp_ver_url = $verUrl;
        include $vista;
        return;
    }

    header('Content-Type:text/plain; charset=utf-8');
    echo "Sube tu horario aquí. (No se encontró la vista profesor/horarios.php)\n";
    if ($last) { echo "Archivo: {$last['archivo_ruta']}\nFS: {$fsPath}\nWEB: {$verUrl}\n"; }
}


/* Guarda el PDF subido */
public function horarioSave(): void {
    $this->requireProfesor();
    $idProf = (int)$_SESSION['user']['id_usuario'];

    // 1) Archivo presente
    if (empty($_FILES['pdf']) || ($_FILES['pdf']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $_SESSION['flash_err'] = 'Selecciona un archivo PDF.';
        header('Location:?action=prof.horario'); exit;
    }

    $f = $_FILES['pdf'];

    // 2) Límite de tamaño (8 MB por ejemplo)
    $max = 8 * 1024 * 1024;
    if ($f['size'] <= 0 || $f['size'] > $max) {
        $_SESSION['flash_err'] = 'El PDF es demasiado grande (máx. 8 MB).';
        header('Location:?action=prof.horario'); exit;
    }

    // 3) Extensión
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        $_SESSION['flash_err'] = 'Solo se permiten archivos .pdf';
        header('Location:?action=prof.horario'); exit;
    }

    // 4) MIME real
    $mime = '';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($fi, $f['tmp_name']) ?: '';
        finfo_close($fi);
    }
    if (!preg_match('#^application/pdf\b#i', $mime)) {
        $_SESSION['flash_err'] = 'El archivo no parece ser un PDF válido.';
        header('Location:?action=prof.horario'); exit;
    }

    // 5) Firma mágica %PDF-
    $fh = fopen($f['tmp_name'], 'rb');
    $head = $fh ? fread($fh, 5) : '';
    if ($fh) fclose($fh);
    if (strncmp($head, '%PDF-', 5) !== 0) {
        $_SESSION['flash_err'] = 'El archivo no tiene la firma de un PDF (%PDF-).';
        header('Location:?action=prof.horario'); exit;
    }

    // 6) Carpeta destino bajo /public/files/disp/<PERIODO>/
    $q        = (int)ceil(date('n') / 3);
    $periodo  = date('Y') . "Q{$q}";
    $baseDir  = dirname(__DIR__, 2); // .../MVC_Estancia
    $dir      = $baseDir . "/public/files/disp/{$periodo}";
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }

    $userSlug = preg_replace('/\W+/', '', strtolower($_SESSION['user']['username'] ?? 'profe'));
    $filename = "disp_{$userSlug}_{$periodo}.pdf";
    $dest     = $dir . '/' . $filename;

    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        $_SESSION['flash_err'] = 'No se pudo guardar el archivo.';
        header('Location:?action=prof.horario'); exit;
    }

    // 7) Ruta web (se sirve desde /public)
    $rutaRel = "/files/disp/{$periodo}/{$filename}";

    // 8) Guarda registro
    $sql = "INSERT INTO disponibilidades
            (id_profesor, periodo, archivo_nombre, archivo_mime, archivo_ruta, subido_en)
            VALUES (:p,:per,:nom,:mime,:ruta,NOW())";
    $st = $this->db->prepare($sql);
    $st->execute([
        ':p'    => $idProf,
        ':per'  => $periodo,
        ':nom'  => $filename,
        ':mime' => $mime,
        ':ruta' => $rutaRel
    ]);

    $_SESSION['flash_ok'] = 'Horario subido correctamente.';
    header('Location:?action=prof.horario'); exit;
}



/* Eliminar el último horario guardado (y el archivo) */

public function horarioDelete(): void {
    $this->requireProfesor();
    $idProf = (int)$_SESSION['user']['id_usuario'];

    try {
        // 1) Trae el último registro del profe
        $st = $this->db->prepare("
            SELECT id_disponibilidad, archivo_ruta
            FROM disponibilidades
            WHERE id_profesor = :p
            ORDER BY subido_en DESC, id_disponibilidad DESC
            LIMIT 1
        ");
        $st->execute([':p'=>$idProf]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $_SESSION['flash_err'] = 'No hay horario para eliminar.';
            header('Location:?action=prof.horario'); exit;
        }

        // 2) Intenta borrar el archivo en ambas ubicaciones posibles
        $baseDir = dirname(__DIR__, 2); // .../MVC_Estancia
        $rel     = preg_replace('#[\\\\]+#','/', $row['archivo_ruta'] ?? '');

        $candidatos = [
            $baseDir . '/public' . $rel, // formato nuevo (correcto)
            $baseDir . $rel              // por si quedó registro antiguo
        ];

        $borroArchivo = false;
        foreach ($candidatos as $p) {
            if (is_file($p)) {
                clearstatcache(true, $p);
                @chmod($p, 0664);
                if (@unlink($p)) { $borroArchivo = true; }
            }
        }

        // 3) Borra el registro
        $del = $this->db->prepare("
            DELETE FROM disponibilidades
            WHERE id_disponibilidad = :id AND id_profesor = :p
            LIMIT 1
        ");
        $del->execute([':id'=>(int)$row['id_disponibilidad'], ':p'=>$idProf]);

        $_SESSION['flash_ok'] = $borroArchivo
            ? 'Horario eliminado.'
            : 'Registro eliminado (el archivo ya no estaba o no se pudo borrar).';
    } catch (Throwable $e) {
        $_SESSION['flash_err'] = 'No se pudo eliminar: '.$e->getMessage();
    }

    header('Location:?action=prof.horario'); exit;
}


/* Servir el PDF inline (profe o alumno) */
/* Servir el PDF inline (profe o alumno) */
public function verHorario(): void {
    // Si no pasan id y es profesor logueado, usa el de sesión
    $idProf = (int)($_GET['id'] ?? 0);
    if ($idProf <= 0 && !empty($_SESSION['user']) && ($_SESSION['user']['rol'] ?? '') === 'PROFESOR') {
        $idProf = (int)$_SESSION['user']['id_usuario'];
    }
    if ($idProf <= 0) { http_response_code(404); echo 'Profesor no válido.'; return; }

    $per = trim($_GET['periodo'] ?? '');

    if ($per !== '') {
        $st = $this->db->prepare("
            SELECT archivo_ruta
            FROM disponibilidades
            WHERE id_profesor=:p AND periodo=:per
            ORDER BY subido_en DESC, id_disponibilidad DESC
            LIMIT 1");
        $st->execute([':p'=>$idProf, ':per'=>$per]);
    } else {
        $st = $this->db->prepare("
            SELECT archivo_ruta
            FROM disponibilidades
            WHERE id_profesor=:p
            ORDER BY subido_en DESC, id_disponibilidad DESC
            LIMIT 1");
        $st->execute([':p'=>$idProf]);
    }

    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) { http_response_code(404); echo 'Horario no encontrado.'; return; }

    // RUTA FÍSICA CORRECTA: /public + archivo_ruta
    $baseDir = dirname(__DIR__, 2);
    $path    = $baseDir . '/public' . $row['archivo_ruta'];
    if (!is_file($path)) { http_response_code(404); echo 'Archivo no disponible.'; return; }

    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="'.basename($path).'"');
    header('Content-Length: '.filesize($path));
    readfile($path);
    exit;
}
/* ============ SEGUIMIENTO: LISTA + FILTROS ============ */
public function seguimiento(): void {
    $this->requireProfesor();
    $idProf = (int)$_SESSION['user']['id_usuario'];
    $idSol  = (int)($_GET['id'] ?? 0);
    if ($idSol <= 0) { header('Location:?action=prof.solicitudes'); exit; }

    // Solicitud + datos del alumno (incluye cuatri y grupo)
    $sql = "
      SELECT
        s.id_solicitud, s.fecha, s.hora, s.estatus,
        a.nombre       AS asignatura,
        u.id_usuario   AS id_alumno,
        u.nombre       AS alumno,
        u.cuatrimestre AS cuatri_alumno,
        u.`grupo`      AS grupo_alumno
      FROM solicitudes s
      JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
      JOIN usuarios    u ON u.id_usuario    = s.id_alumno
      WHERE s.id_solicitud = :id AND s.id_profesor = :p
      LIMIT 1";
    $st = $this->db->prepare($sql);
    $st->execute([':id'=>$idSol, ':p'=>$idProf]);
    $sol = $st->fetch(PDO::FETCH_ASSOC);
    if (!$sol) { $_SESSION['flash_err'] = 'Solicitud no encontrada.'; header('Location:?action=prof.solicitudes'); exit; }

    // Detalle (1:1). Si no existe, prellenamos con el cuatri del alumno.
    $st = $this->db->prepare("
        SELECT cuatrimestre, anio, hora_entrada, hora_salida,
               total_horas, calificacion_p1, recomendaciones
        FROM solicitudes_detalle
        WHERE id_solicitud = :id
        LIMIT 1");
    $st->execute([':id'=>$idSol]);
    $det = $st->fetch(PDO::FETCH_ASSOC);

    if (!$det) {
        $det = [
            'cuatrimestre'    => $sol['cuatri_alumno'] ?? null,
            'anio'            => date('Y'),
            'hora_entrada'    => null,
            'hora_salida'     => null,
            'total_horas'     => null,
            'calificacion_p1' => null,
            'recomendaciones' => '',
        ];
    }

    $vista = "../app/views/profesor/seguimiento.php";
    if (is_file($vista)) { include $vista; return; }

    header('Content-Type:text/plain; charset=utf-8');
    print_r(['sol'=>$sol,'det'=>$det]);
}


/* ============ SEGUIMIENTO: FORM EDITAR/CAPTURAR ============ */
public function segEditar(): void {
    $this->requireProfesor();
    $idProfe = (int)$_SESSION['user']['id_usuario'];
    $idSol   = (int)($_GET['id'] ?? 0);
    if ($idSol <= 0) { header('Location:?action=prof.seguimiento'); exit; }

    // Trae la solicitud (solo si es mía)
    $sqlS = "
      SELECT s.*, a.nombre AS asignatura, u.nombre AS alumno
      FROM solicitudes s
      LEFT JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
      LEFT JOIN usuarios    u ON u.id_usuario    = s.id_alumno
      WHERE s.id_solicitud=:id AND s.id_profesor=:p
      LIMIT 1";
    $st = $this->db->prepare($sqlS);
    $st->execute([':id'=>$idSol, ':p'=>$idProfe]);
    $sol = $st->fetch(PDO::FETCH_ASSOC);
    if (!$sol) { header('Location:?action=prof.seguimiento'); exit; }

    // Trae (si existe) detalle
    $st = $this->db->prepare("SELECT * FROM solicitudes_detalle WHERE id_solicitud=:id LIMIT 1");
    $st->execute([':id'=>$idSol]);
    $det = $st->fetch(PDO::FETCH_ASSOC) ?: null;

    $vista = "../app/views/profesor/seguimiento_form.php";
    if (is_file($vista)) { $solicitud = $sol; $detalle=$det; include $vista; return; }

    header('Content-Type:text/plain; charset=utf-8');
    print_r(compact('sol','det'));
}

/* ============ SEGUIMIENTO: GUARDAR DETALLE ============ */
public function seguimientoSave(): void {
    $this->requireProfesor();
    $idProf = (int)($_SESSION['user']['id_usuario'] ?? 0);

    // 🔒 Acepta solo POST desde el formulario
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $rid = (int)($_GET['id'] ?? 0);
        header('Location:?action=prof.seguimiento'.($rid?('&id='.$rid):''));
        exit;
    }

    // 👉 ID viene como "id_solicitud" en el form
    $idSol = (int)($_POST['id_solicitud'] ?? 0);
    if ($idSol <= 0) { header('Location:?action=prof.solicitudes'); exit; }

    // ✅ Verifica que la solicitud sea de este profe
    $chk = $this->db->prepare(
        "SELECT 1 FROM solicitudes WHERE id_solicitud=:id AND id_profesor=:p LIMIT 1"
    );
    $chk->execute([':id'=>$idSol, ':p'=>$idProf]);
    if (!$chk->fetchColumn()) {
        $_SESSION['flash_err'] = 'Solicitud no válida.';
        header('Location:?action=prof.solicitudes'); exit;
    }

    // ⏱️ Normalizador de hora (acepta HH:MM o HH:MM:SS o strings parseables)
    $normTime = function(?string $t) {
        $t = trim((string)$t);
        if ($t === '') return null;
        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $t)) {
            return strlen($t) === 5 ? ($t . ':00') : $t;
        }
        $ts = strtotime($t);
        return $ts ? date('H:i:s', $ts) : null;
    };

    // 📝 Datos del form
    $cuatri = ($_POST['cuatrimestre'] ?? '') === '' ? null : max(1, min(12, (int)$_POST['cuatrimestre']));
    $anio   = ($_POST['anio'] ?? '') === '' ? (int)date('Y') : (int)$_POST['anio'];
    $hEnt   = $normTime($_POST['hora_entrada'] ?? '');
    $hSal   = $normTime($_POST['hora_salida']  ?? '');
    // 0–100 con punto decimal
    $calRaw = trim((string)($_POST['calificacion_p1'] ?? ''));
    $cal    = ($calRaw === '') ? null : (float)str_replace(',', '.', $calRaw);
    if ($cal !== null) { $cal = max(0.0, min(100.0, $cal)); }
    $rec    = trim($_POST['recomendaciones'] ?? '');

    // ⏳ Calcula total_horas (decimal)
    $totalHoras = null;
    if ($hEnt && $hSal) {
        $d1   = new DateTime($hEnt);
        $d2   = new DateTime($hSal);
        $diff = ($d2->getTimestamp() - $d1->getTimestamp()) / 3600;
        if ($diff < 0) $diff += 24; // cruza medianoche
        $totalHoras = round($diff, 2);
    }

    try {
        $this->db->beginTransaction();

        // ¿Ya existe detalle?
        $ex = $this->db->prepare("SELECT 1 FROM solicitudes_detalle WHERE id_solicitud=:id LIMIT 1");
        $ex->execute([':id'=>$idSol]);
        $exists = (bool)$ex->fetchColumn();

        if ($exists) {
            // UPDATE
            $sql = "UPDATE solicitudes_detalle
                       SET cuatrimestre=:c, anio=:a,
                           hora_entrada=:he, hora_salida=:hs,
                           total_horas=:th, calificacion_p1=:cal,
                           recomendaciones=:rec, actualizado_en=NOW()
                     WHERE id_solicitud=:id";
        } else {
            // INSERT
            $sql = "INSERT INTO solicitudes_detalle
                        (id_solicitud, cuatrimestre, anio, hora_entrada, hora_salida,
                         total_horas, calificacion_p1, recomendaciones, actualizado_en)
                    VALUES (:id,:c,:a,:he,:hs,:th,:cal,:rec,NOW())";
        }

        $st = $this->db->prepare($sql);
        $st->execute([
            ':id'  => $idSol,
            ':c'   => $cuatri,
            ':a'   => $anio,
            ':he'  => $hEnt,
            ':hs'  => $hSal,
            ':th'  => $totalHoras,
            ':cal' => $cal,
            ':rec' => ($rec !== '' ? $rec : null),
        ]);

        $this->db->commit();
        $_SESSION['flash_ok'] = 'Seguimiento guardado correctamente.';
    } catch (Throwable $e) {
        if ($this->db->inTransaction()) $this->db->rollBack();
        $_SESSION['flash_err'] = 'No se pudo guardar el seguimiento.';
    }

    header('Location:?action=prof.seguimiento&id='.$idSol);
    exit;
}



/* ============ SEGUIMIENTO: CAMBIO RÁPIDO DE ESTATUS ============ */
public function segEstado(): void {
    $this->requireProfesor();
    $idProfe = (int)$_SESSION['user']['id_usuario'];
    $idSol   = (int)($_GET['id'] ?? 0);
    $nuevo   = strtoupper(trim($_GET['to'] ?? ''));

    if ($idSol<=0 || !in_array($nuevo, ['ACEPTADA','RECHAZADA','PENDIENTE','CANCELADA'], true)) {
        header('Location:?action=prof.seguimiento'); exit;
    }

    $sql = "UPDATE solicitudes SET estatus=:st
            WHERE id_solicitud=:id AND id_profesor=:p LIMIT 1";
    $st  = $this->db->prepare($sql);
    $st->execute([':st'=>$nuevo, ':id'=>$idSol, ':p'=>$idProfe]);

    $_SESSION['flash_ok'] = $st->rowCount() ? 'Estatus actualizado.' : 'No se pudo cambiar el estatus.';
    header('Location:?action=prof.seguimiento'); exit;
}


public function exportSeguimientoExcel(int $idSol): void {
    $this->requireProfesor();
    if ($idSol <= 0) { http_response_code(400); echo 'Solicitud inválida.'; return; }

    // 1) Traer datos
    $sql = "
      SELECT
        s.id_solicitud, s.fecha, s.hora, s.estatus,
        a.nombre                        AS asignatura,
        alp.id_usuario                  AS id_alumno,
        alp.nombre                      AS alumno,
        alp.matricula                   AS alumno_matricula,
        COALESCE(alp.cuatrimestre,0)    AS alumno_cuatrimestre,
        COALESCE(alp.`grupo`,'')        AS alumno_grupo,
        COALESCE(alp.sexo,'')           AS alumno_sexo,
        COALESCE(alp.area_academica,'') AS alumno_carrera,
        prf.nombre                      AS profesor,
        d.cuatrimestre                  AS det_cuatrimestre,
        d.anio                          AS det_anio,
        d.hora_entrada, d.hora_salida, d.total_horas,
        d.calificacion_p1, d.recomendaciones
      FROM solicitudes s
      JOIN asignaturas a   ON a.id_asignatura = s.id_asignatura
      JOIN usuarios    alp ON alp.id_usuario  = s.id_alumno
      JOIN usuarios    prf ON prf.id_usuario  = s.id_profesor
      LEFT JOIN solicitudes_detalle d ON d.id_solicitud = s.id_solicitud
      WHERE s.id_solicitud = :id
      LIMIT 1";
    $st = $this->db->prepare($sql);
    $st->execute([':id'=>$idSol]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) { http_response_code(404); echo 'No se encontró la solicitud.'; return; }

    // Defaults
    $cuatri = $row['det_cuatrimestre'] ?: $row['alumno_cuatrimestre'] ?: '';
    $anio   = $row['det_anio'] ?: (int)date('Y');

    $fmtTime = function(?string $t): string {
        if (!$t) return '';
        if (preg_match('/^\d{2}:\d{2}$/', $t)) return $t;
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $t)) return substr($t,0,5);
        return $t;
    };
    $hEntrada = $fmtTime($row['hora_entrada'] ?: $row['hora']);
    $hSalida  = $fmtTime($row['hora_salida']  ?: $row['hora']);
    $tHoras   = $row['total_horas'] ?: 0;
    $calP1    = $row['calificacion_p1'] ?: '';
    $recom    = $row['recomendaciones'] ?: '';

    // Periodo por mes de la fecha
    $m = 1;
    if (!empty($row['fecha']) && preg_match('/^\d{4}-(\d{2})-\d{2}$/', $row['fecha'], $mm)) $m = (int)$mm[1];
    $periodoLabel = ($m <= 4) ? 'Enero-Abril' : (($m <= 8) ? 'Mayo-Agosto' : 'Sept-Diciembre');

    // 2) Plantilla
    $tpl = __DIR__ . '/../templates/DIEAAI-RI-02-V6.xlsx';
    if (!is_file($tpl)) { http_response_code(500); echo 'No se encontró la plantilla Excel.'; return; }
    $spreadsheet = IOFactory::load($tpl);
    $ws = $spreadsheet->getActiveSheet();

    // 3) Helpers robustos
    $norm = function(string $s): string {
        $s = str_replace(':','', $s);           // quitar dos puntos
        $s = preg_replace('/\s+/',' ', trim($s));
        return mb_strtolower($s,'UTF-8');
    };
    $coord = function(int $col, int $row): string {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col).$row;
    };
    $findByAnyLabel = function($sheet, array $labels, int $maxRow=80, int $maxCol=80) use ($norm,$coord) {
        $targets = array_map($norm,$labels);
        for ($r=1;$r<=$maxRow;$r++){
            for($c=1;$c<=$maxCol;$c++){
                $val = $sheet->getCell($coord($c,$r))->getValue();
                if ($val===null || $val==='') continue;
                if (in_array($norm((string)$val), $targets, true)) return [$c,$r];
            }
        }
        return null;
    };
    // Escribe en el bloque fusionado inmediatamente a la derecha del rótulo (o primer vacío)
    $putRightMerged = function(array $labels, string $value) use ($ws,$findByAnyLabel,$coord) {
        if ($value==='') return;
        $pos = $findByAnyLabel($ws,$labels);
        if(!$pos) return;
        [$c,$r] = $pos;

        // Buscar rango fusionado en la misma fila, a la derecha
        foreach ($ws->getMergeCells() as $range) {
            [$tl,$br] = explode(':',$range);
            [$tlCol,$tlRow] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::indexesFromString($tl);
            [$brCol,$brRow] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::indexesFromString($br);
            if ($tlRow==$r && $tlCol>$c) {
                $ws->setCellValue($coord($tlCol,$tlRow), $value);
                return;
            }
        }
        // Fallback: primer vacío a la derecha
        for($off=1;$off<=15;$off++){
            $cell = $coord($c+$off,$r);
            $cur = $ws->getCell($cell)->getValue();
            if ($cur===null || $cur===''){ $ws->setCellValue($cell,$value); return; }
        }
        $ws->setCellValue($coord($c+1,$r), $value);
    };
    // Colocar debajo del encabezado de columna (tabla)
    $putBelowHeader = function(array $labels, $value) use ($ws,$findByAnyLabel,$coord){
        $pos = $findByAnyLabel($ws,$labels);
        if(!$pos) return;
        [$c,$r] = $pos;
        $ws->setCellValue($coord($c,$r+1), $value);
    };
    // Marca una X al lado del texto del periodo
    $markRight = function(string $label){
        global $ws,$findByAnyLabel,$coord;
    };

    // 4) Encabezados superiores
    $putRightMerged(['Año','Año '], (string)$anio);
    $putRightMerged([$periodoLabel], 'X'); // marca el periodo

    // Carrera y Nombre del/la asesor/a  (→ usando el helper de celdas fusionadas)
    $putRightMerged(['Carrera','Carrera '], (string)$row['alumno_carrera']);
    $putRightMerged([
        'Nombre del/la asesor/a',
        'Nombre del/la asesora',
        'Nombre del/la asesor a',
        'Nombre del/la asesora a'
    ], (string)$row['profesor']);

    // 5) Fila de datos
    $putBelowHeader(['N.P.','N. P.'], 1);
    $putBelowHeader(['Nombre del/a estudiante','Nombre del/de la estudiante'], (string)$row['alumno']);
    $putBelowHeader(['Matrícula','Matricula'], (string)$row['alumno_matricula']);

    $cg = ($cuatri!=='' ? (string)$cuatri : '');
    if ($cg!=='' && trim($row['alumno_grupo'])!=='') $cg .= '  '.$row['alumno_grupo'];
    $putBelowHeader(['cuatri y Grupo','Cuatr y Grupo','Cuatri y Grupo'], $cg);

    $putBelowHeader(['Sexo H/M','Sexo H / M','Sexo'], (string)$row['alumno_sexo']);
    $putBelowHeader(['Fecha'], (string)$row['fecha']);
    $putBelowHeader(['Hora de entrada'], (string)$hEntrada);
    $putBelowHeader(['Hora de salida'],  (string)$hSalida);
    $putBelowHeader(['Total de hrs.','Total de hrs'], (float)$tHoras);
    $putBelowHeader(['Asignatura que apoya','Asignatura'], (string)$row['asignatura']);
    $putBelowHeader(['Calif. P1','Calificación P1'], (string)$calP1);
    $putBelowHeader(['Recomendaciones'], (string)$recom);

    // 6) Descargar
    $slug = function(string $s): string {
        $s = strtolower(trim($s));
        $s = @iconv('UTF-8','ASCII//TRANSLIT',$s);
        $s = preg_replace('/[^a-z0-9]+/','_',$s);
        return trim($s,'_') ?: 'alumno';
    };
    $fname = 'DIEAAI-RI-02-'.$slug($row['alumno']).'_'.str_replace('-','',$row['fecha']).'_ID'.$row['id_solicitud'].'.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.$fname.'"');
    header('Cache-Control: max-age=0');

    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit;
}




}
