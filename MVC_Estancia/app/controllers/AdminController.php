<?php
// app/controllers/AdminController.php


use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
    // fallback por si autoload no está cargado aún
    @require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
}

class AdminController {
    private PDO $db;

    public function __construct(PDO $c) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $c->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db = $c;
    }

    private function requireAdmin(): void {
        if (empty($_SESSION['user']) || (($_SESSION['user']['rol'] ?? '') !== 'ADMIN')) {
            header('Location: ?action=login');
            exit;
        }
    }

    /* ===================== DASHBOARD  ===================== */
    public function dashboard(): void {
        $this->requireAdmin();

        // KPIs
        $kpi = ['admins' => 0, 'profesores' => 0, 'alumnos' => 0, 'total_activos' => 0];
        try {
            $kpi = $this->db->query("
                SELECT
                  SUM(rol = 'ADMIN'    AND COALESCE(activo, 1) = 1) AS admins,
                  SUM(rol = 'PROFESOR' AND COALESCE(activo, 1) = 1) AS profesores,
                  SUM(rol = 'ALUMNO'   AND COALESCE(activo, 1) = 1) AS alumnos,
                  SUM(COALESCE(activo, 1) = 1)                       AS total_activos
                FROM usuarios
            ")->fetch(PDO::FETCH_ASSOC) ?: $kpi;
        } catch (Throwable $e) {}

        // Últimos movimientos de usuarios
        $ult = [];
        try {
            $sql = "
                SELECT
                    id_usuario,
                    nombre,
                    username AS username,
                    rol,
                    COALESCE(activo,1) AS activo,
                    COALESCE(actualizado_en, creado_en) AS actualizado_en
                FROM usuarios
                ORDER BY COALESCE(actualizado_en, creado_en) DESC,
                         id_usuario DESC
                LIMIT 10
            ";
            $st  = $this->db->query($sql);
            $ult = $st ? ($st->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable $e) {
            $ult = [];
        }

        // Cargar vista
        $vista = '../app/views/admin/dashboard.php';
        if (is_file($vista)) {
            $u = $kpi;
            $u['activos'] = $kpi['total_activos'];
            $ultimosUsuarios = $ult;
            include $vista;
            return;
        }

        // Fallback de texto plano
        header('Content-Type: text/plain; charset=utf-8');
        echo "ADMIN DASHBOARD\n";
        print_r($kpi);
        echo "\nTop 10 usuarios:\n";
        foreach ($ult as $r) {
            echo "{$r['id_usuario']} - {$r['nombre']} - {$r['rol']}\n";
        }
    }


    /* ===================== Helpers comunes a reportes ===================== */

private function _filtrosPeriodo(): array {
    // Lee ambos nombres para evitar desfaces entre vistas
    $anio = trim($_GET['anio'] ?? '');
    $cuat = trim($_GET['cuatri'] ?? ($_GET['cua'] ?? ''));  // <-- acepta 'cuatri' o 'cua'

    $w = '';
    $p = [];

    if ($anio !== '') {
        $w .= " AND YEAR(s.fecha) = :anio";
        $p[':anio'] = (int)$anio;
    }

    if ($cuat !== '') {
        switch ((int)$cuat) {
            case 1: // Ene–Abr
                $w .= " AND MONTH(s.fecha) BETWEEN 1 AND 4";
                break;
            case 2: // May–Ago
                $w .= " AND MONTH(s.fecha) BETWEEN 5 AND 8";
                break;
            case 3: // Sep–Dic
                $w .= " AND MONTH(s.fecha) BETWEEN 9 AND 12";
                break;
            default:
                // valor inválido: no aplicar filtro extra
                break;
        }
    }

    return [$w, $p, $anio, $cuat];
}
// ===== helper: catálogo de asignaturas para el <select> =====
private function _asignaturasList(): array {
    try {
        $st = $this->db->query("SELECT id_asignatura, clave, nombre
                                  FROM asignaturas
                                 ORDER BY nombre ASC");
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) { return []; }
}

// ===== ALUMNOS (VISTA HTML) =====
public function repAlumnos(): void {
    $this->requireAdmin();
    [$w,$p,$anio,$cuat] = $this->_filtrosPeriodo(); 

    // Mapea mes -> cuatrimestre 1/2/3 y etiqueta
    $cuaN = "CASE
               WHEN MONTH(s.fecha) BETWEEN 1  AND 4  THEN 1
               WHEN MONTH(s.fecha) BETWEEN 5  AND 8  THEN 2
               ELSE 3
             END";
    $cuaLbl = "ELT($cuaN, 'Ene-Abr','May-Ago','Sep-Dic')";

    // Tabla principal: métricas por cuatrimestre
    $sql = "
      SELECT
        YEAR(s.fecha)                           AS anio,
        $cuaLbl                                  AS cuatrimestre,
        COUNT(DISTINCT s.id_alumno)             AS alumnos_con_solicitud,
        SUM(s.estatus='ACEPTADA')               AS total_aceptadas,
        SUM(s.estatus='RECHAZADA')              AS total_rechazadas,
        SUM(s.estatus='PENDIENTE')              AS total_pendientes,
        -- sesiones con detalle (tomamos 'asistió' si existe registro en solicitudes_detalle)
        SUM(CASE WHEN d.id_solicitud IS NOT NULL THEN 1 ELSE 0 END) AS sesiones_con_asistencia,
        COUNT(DISTINCT CASE WHEN d.id_solicitud IS NOT NULL THEN s.id_alumno END)
                                                    AS alumnos_asistieron,
        -- % alumnos asistentes sobre alumnos que solicitaron
        ROUND(100 * 
          COUNT(DISTINCT CASE WHEN d.id_solicitud IS NOT NULL THEN s.id_alumno END)
          / NULLIF(COUNT(DISTINCT s.id_alumno),0), 2) AS pct_alumnos_asistieron
      FROM solicitudes s
      LEFT JOIN solicitudes_detalle d ON d.id_solicitud = s.id_solicitud
      WHERE 1=1 {$w}
      GROUP BY anio, cuatrimestre
      ORDER BY anio DESC,
               FIELD(cuatrimestre,'Ene-Abr','May-Ago','Sep-Dic')";
    $st = $this->db->prepare($sql);
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Top asignaturas por demanda en el mismo filtro
    $sqlTop = "
      SELECT a.nombre AS asignatura,
             COUNT(*) AS solicitudes,
             SUM(s.estatus='ACEPTADA')  AS aceptadas,
             SUM(s.estatus='RECHAZADA') AS rechazadas
      FROM solicitudes s
      JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
      WHERE 1=1 {$w}
      GROUP BY a.id_asignatura, a.nombre
      ORDER BY solicitudes DESC, a.nombre ASC
      LIMIT 5";
    $st = $this->db->prepare($sqlTop);
    $st->execute($p);
    $topAsignaturas = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Vista
    $vista = '../app/views/admin/rep_alumnos.php';
    if (is_file($vista)) {
        include $vista; 
        return;
    }
    header('Content-Type:text/plain; charset=utf-8');
    print_r(compact('rows','topAsignaturas','anio','cuat'));
}


// ===== ALUMNOS – Excel con 2 hojas (resumen + top asignaturas) =====
public function repAlumnosXlsx(): void {
    $this->requireAdmin();
    [$w,$p,$anio,$cuat] = $this->_filtrosPeriodo();

    $cuaN  = "CASE WHEN MONTH(s.fecha) BETWEEN 1 AND 4 THEN 1 WHEN MONTH(s.fecha) BETWEEN 5 AND 8 THEN 2 ELSE 3 END";
    $cuaLb = "ELT($cuaN, 'Ene-Abr','May-Ago','Sep-Dic')";

    $sql = "
      SELECT YEAR(s.fecha) AS anio, $cuaLb AS cuatrimestre,
             COUNT(DISTINCT s.id_alumno) AS alumnos_con_solicitud,
             SUM(s.estatus='ACEPTADA')   AS total_aceptadas,
             SUM(s.estatus='RECHAZADA')  AS total_rechazadas,
             SUM(s.estatus='PENDIENTE')  AS total_pendientes,
             SUM(CASE WHEN d.id_solicitud IS NOT NULL THEN 1 ELSE 0 END) AS sesiones_con_asistencia,
             COUNT(DISTINCT CASE WHEN d.id_solicitud IS NOT NULL THEN s.id_alumno END) AS alumnos_asistieron,
             ROUND(100 * 
               COUNT(DISTINCT CASE WHEN d.id_solicitud IS NOT NULL THEN s.id_alumno END)
               / NULLIF(COUNT(DISTINCT s.id_alumno),0), 2) AS pct_alumnos_asistieron
      FROM solicitudes s
      LEFT JOIN solicitudes_detalle d ON d.id_solicitud = s.id_solicitud
      WHERE 1=1 {$w}
      GROUP BY anio, cuatrimestre
      ORDER BY anio DESC, FIELD(cuatrimestre,'Ene-Abr','May-Ago','Sep-Dic')";
    $st = $this->db->prepare($sql); $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $sqlTop = "
      SELECT a.nombre AS asignatura,
             COUNT(*) AS solicitudes,
             SUM(s.estatus='ACEPTADA')  AS aceptadas,
             SUM(s.estatus='RECHAZADA') AS rechazadas
      FROM solicitudes s
      JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
      WHERE 1=1 {$w}
      GROUP BY a.id_asignatura, a.nombre
      ORDER BY solicitudes DESC, a.nombre ASC
      LIMIT 5";
    $st = $this->db->prepare($sqlTop); $st->execute($p);
    $top = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

    // Hoja 1: Resumen
    $sh = $ss->getActiveSheet(); 
    $sh->setTitle('Resumen');
    $sh->fromArray(['Año','Cuat.','Alum. c/solicitud','Aceptadas','Rechazadas','Pendientes','Sesiones c/asistencia','Alumnos asistieron','% Asistieron'], null, 'A1');
    $r = 2;
    foreach ($rows as $x) {
        $sh->fromArray([
            (int)$x['anio'], $x['cuatrimestre'],
            (int)$x['alumnos_con_solicitud'],
            (int)$x['total_aceptadas'],
            (int)$x['total_rechazadas'],
            (int)$x['total_pendientes'],
            (int)$x['sesiones_con_asistencia'],
            (int)$x['alumnos_asistieron'],
            (float)$x['pct_alumnos_asistieron']
        ], null, "A{$r}");
        $r++;
    }
    foreach (range('A','I') as $c) $sh->getColumnDimension($c)->setAutoSize(true);

    // Hoja 2: Top asignaturas
    $sh2 = $ss->createSheet();
    $sh2->setTitle('Top asignaturas');
    $sh2->fromArray(['Asignatura','Solicitudes','Aceptadas','Rechazadas'], null, 'A1');
    $r = 2;
    foreach ($top as $t) {
        $sh2->fromArray([$t['asignatura'], (int)$t['solicitudes'], (int)$t['aceptadas'], (int)$t['rechazadas']], null, "A{$r}");
        $r++;
    }
    foreach (range('A','D') as $c) $sh2->getColumnDimension($c)->setAutoSize(true);

    $fname = 'reporte_alumnos'.($anio!==''?('_'.$anio):'').'.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.$fname.'"');
    header('Cache-Control: max-age=0');
    \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($ss, 'Xlsx')->save('php://output');
    exit;
}

/* ===================== REPORTE: PROFESORES ===================== */
public function repProfes(): void {
    $this->requireAdmin();
    [$w,$p,$anio,$cuat] = $this->_filtrosPeriodo();

    $sql = "
      SELECT p.id_usuario, p.nombre AS profesor,
             SUM(s.estatus='PENDIENTE')  AS pendientes,
             SUM(s.estatus='ACEPTADA')   AS aceptadas,
             SUM(s.estatus='RECHAZADA')  AS rechazadas,
             COUNT(*)                    AS total
      FROM solicitudes s
      JOIN usuarios p ON p.id_usuario = s.id_profesor
      WHERE 1=1 {$w}
      GROUP BY p.id_usuario, p.nombre
      ORDER BY total DESC, p.nombre ASC";
    $st = $this->db->prepare($sql);
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $vista = '../app/views/admin/rep_profes.php';
    if (is_file($vista)) { include $vista; return; }

    header('Content-Type:text/plain; charset=utf-8');
    print_r(compact('rows','anio','cuat'));
}

/* ===================== REPORTE: PROFESORES – EXCEL ===================== */
public function repProfesXlsx(): void {
    $this->requireAdmin();
    [$w,$p,$anio,$cuat] = $this->_filtrosPeriodo();

    // Trae totales y porcentajes calculados en SQL
    $sql = "
      SELECT 
        p.id_usuario,
        p.nombre AS profesor,
        SUM(s.estatus='PENDIENTE')   AS pendientes,
        SUM(s.estatus='ACEPTADA')    AS aceptadas,
        SUM(s.estatus='RECHAZADA')   AS rechazadas,
        COUNT(*)                     AS total,

        /* % aceptación sobre TOTAL (incluye pendientes) */
        ROUND(100 * SUM(s.estatus='ACEPTADA') 
              / NULLIF(COUNT(*),0), 2) AS pct_acept_total,

        /* % aceptación sobre RESUELTAS (aceptada vs rechazada) */
        ROUND(100 * SUM(s.estatus='ACEPTADA') 
              / NULLIF(SUM(s.estatus IN ('ACEPTADA','RECHAZADA')),0), 2) AS pct_acept_resueltas,

        /* % rechazo (sobre total) */
        ROUND(100 * SUM(s.estatus='RECHAZADA') 
              / NULLIF(COUNT(*),0), 2) AS pct_rechazo_total,

        /* % pendientes (sobre total) */
        ROUND(100 * SUM(s.estatus='PENDIENTE') 
              / NULLIF(COUNT(*),0), 2) AS pct_pend_total
      FROM solicitudes s
      JOIN usuarios p ON p.id_usuario = s.id_profesor
      WHERE 1=1 {$w}
      GROUP BY p.id_usuario, p.nombre
      ORDER BY total DESC, p.nombre ASC";
    $st = $this->db->prepare($sql); 
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // ==== Excel ====
    $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sh = $ss->getActiveSheet();
    $sh->setTitle('Profesores');

    // Encabezados
    $headers = [
      'ID','Profesor',
      'Pendientes','Aceptadas','Rechazadas','Total',
      '% Aceptación (total)','% Aceptación (resueltas)',
      '% Rechazo (total)','% Pendientes (total)'
    ];
    $sh->fromArray($headers, null, 'A1');

    // Filas
    $r = 2;
    foreach ($rows as $x) {
        // Para que Excel muestre % con estilo, pásalos como 0.xx y aplica formato porcentaje
        $pctAceptTotal      = ((float)$x['pct_acept_total'])/100.0;
        $pctAceptResueltas  = ((float)$x['pct_acept_resueltas'])/100.0;
        $pctRechazoTotal    = ((float)$x['pct_rechazo_total'])/100.0;
        $pctPendTotal       = ((float)$x['pct_pend_total'])/100.0;

        $sh->fromArray([
            (int)$x['id_usuario'],
            $x['profesor'],
            (int)$x['pendientes'],
            (int)$x['aceptadas'],
            (int)$x['rechazadas'],
            (int)$x['total'],
            $pctAceptTotal,
            $pctAceptResueltas,
            $pctRechazoTotal,
            $pctPendTotal,
        ], null, "A{$r}");
        $r++;
    }

    // Auto ancho y formato %
    foreach (range('A','J') as $col) { $sh->getColumnDimension($col)->setAutoSize(true); }
    $last = $r - 1;
    $sh->getStyle("G2:J{$last}")
       ->getNumberFormat()
       ->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_PERCENTAGE_00);

    $fname = 'reporte_profes'.($anio!==''?('_'.$anio):'').'.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.$fname.'"');
    header('Cache-Control: max-age=0');
    \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($ss, 'Xlsx')->save('php://output');
    exit;
}


/* ===================== REPORTE: ASIGNATURAS (HTML) ===================== */
public function repAsignaturas(): void {
    $this->requireAdmin();

    // Filtros de periodo (ya tienes este helper):
    // regresa: [$w,$p,$anio,$cuat] donde $w es "AND ...", $p es array de params.
    [$w,$p,$anio,$cuat] = $this->_filtrosPeriodo();

    // Filtro adicional: materia
    $idAsig = (int)($_GET['asig'] ?? 0);
    $wAsig  = '';
    if ($idAsig > 0) { $wAsig = " AND a.id_asignatura = :asig "; $p[':asig'] = $idAsig; }

    $sql = "
      SELECT 
          a.id_asignatura,
          a.clave,
          a.nombre AS asignatura,
          SUM(s.estatus='PENDIENTE')  AS pendientes,
          SUM(s.estatus='ACEPTADA')   AS aceptadas,
          SUM(s.estatus='RECHAZADA')  AS rechazadas,
          COUNT(*)                    AS total
      FROM solicitudes s
      JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
      WHERE 1=1 {$w} {$wAsig}
      GROUP BY a.id_asignatura, a.clave, a.nombre
      ORDER BY total DESC, a.nombre ASC";

    $st = $this->db->prepare($sql);
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Catálogo para el <select>
    $asigList = $this->_asignaturasList();

    $vista = '../app/views/admin/rep_asignaturas.php';
    if (is_file($vista)) { include $vista; return; }

    // Fallback super simple
    header('Content-Type:text/plain; charset=utf-8');
    echo "Reporte por Asignatura\n";
    print_r(compact('anio','cuat','idAsig'));
    print_r($rows);
}

/* ===================== EXCEL ===================== */
public function repAsignaturasXlsx(): void {
    $this->requireAdmin();
    [$w,$p,$anio,$cuat] = $this->_filtrosPeriodo();
    $idAsig = (int)($_GET['asig'] ?? 0);
    $wAsig  = '';
    if ($idAsig > 0) { $wAsig = " AND a.id_asignatura = :asig "; $p[':asig'] = $idAsig; }

    $sql = "
      SELECT 
          a.id_asignatura, a.clave, a.nombre AS asignatura,
          SUM(s.estatus='PENDIENTE')  AS pendientes,
          SUM(s.estatus='ACEPTADA')   AS aceptadas,
          SUM(s.estatus='RECHAZADA')  AS rechazadas,
          COUNT(*)                    AS total
      FROM solicitudes s
      JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
      WHERE 1=1 {$w} {$wAsig}
      GROUP BY a.id_asignatura, a.clave, a.nombre
      ORDER BY total DESC, a.nombre ASC";

    $st = $this->db->prepare($sql); 
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sh = $ss->getActiveSheet(); 
    $sh->setTitle('Asignaturas');
    $sh->fromArray(['ID','Clave','Asignatura','Pendientes','Aceptadas','Rechazadas','Total'], null, 'A1');

    $i=2;
    foreach ($rows as $r){
        $sh->fromArray([
            (int)$r['id_asignatura'],
            $r['clave'],
            $r['asignatura'],
            (int)$r['pendientes'],
            (int)$r['aceptadas'],
            (int)$r['rechazadas'],
            (int)$r['total']
        ], null, 'A'.$i++);
    }
    foreach (range('A','G') as $c) $sh->getColumnDimension($c)->setAutoSize(true);

    $sufijo = ($anio!==''?('_'.$anio):'').($cuat!==''?('_C'.$cuat):'').($idAsig?('_A'.$idAsig):'');
    $fname  = 'reporte_asignaturas'.$sufijo.'.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.$fname.'"');
    header('Cache-Control: max-age=0');
    \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($ss, 'Xlsx')->save('php://output');
    exit;
}


// ===== Helpers PDF =====
private function renderToString(string $viewPath, array $vars = []): string {
    if (!is_file($viewPath)) return '<p>Vista no encontrada</p>';
    extract($vars, EXTR_SKIP);
    ob_start();
    include $viewPath;
    return ob_get_clean();
}

private function sendPdf(string $html, string $filename, string $orientation='L'): void
{
    // Limpia cualquier salida previa
    while (ob_get_level() > 0) { ob_end_clean(); }

    // Crea mPDF
    $mpdf = new \Mpdf\Mpdf([
        'mode'    => 'utf-8',
        'format'  => ($orientation === 'P' ? 'A4' : 'A4-L'),
        'tempDir' => __DIR__ . '/../../tmp',
    ]);
    $mpdf->showImageErrors = true;

    // CSS base opcional (tu hoja de estilos para reportes)
    $baseCssPath = __DIR__ . '/../views/admin/reportes.css';
    if (is_file($baseCssPath)) {
        $cssBase = file_get_contents($baseCssPath);
        if ($cssBase !== false) {
            $mpdf->WriteHTML($cssBase, \Mpdf\HTMLParserMode::HEADER_CSS);
        }
    }

    // --- Mueve cualquier <style> inline del HTML a HEADER_CSS ---
    if (preg_match_all('/<style\b[^>]*>(.*?)<\/style>/is', $html, $m)) {
        foreach ($m[1] as $css) {
            $mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);
        }
        // Quita los <style> del cuerpo
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $html);
    }

    // Quita <script> (mPDF no lo usa)
    $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);

    // Render del cuerpo
    $mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);

    // Entrega inline
    $mpdf->Output($filename, \Mpdf\Output\Destination::INLINE);
    exit;
}


// ===== ALUMNOS PDF =====
public function repAlumnosPdf(): void {
    $this->requireAdmin();
    [$w,$p,$anio,$cuat] = $this->_filtrosPeriodo();

    $cuaN  = "CASE WHEN MONTH(s.fecha) BETWEEN 1 AND 4 THEN 1 WHEN MONTH(s.fecha) BETWEEN 5 AND 8 THEN 2 ELSE 3 END";
    $cuaLb = "ELT($cuaN, 'Ene-Abr','May-Ago','Sep-Dic')";

    $sql = "
      SELECT YEAR(s.fecha) AS anio, $cuaLb AS cuatrimestre,
             COUNT(DISTINCT s.id_alumno) AS alumnos_con_solicitud,
             SUM(s.estatus='ACEPTADA')   AS total_aceptadas,
             SUM(s.estatus='RECHAZADA')  AS total_rechazadas,
             SUM(s.estatus='PENDIENTE')  AS total_pendientes,
             SUM(CASE WHEN d.id_solicitud IS NOT NULL THEN 1 ELSE 0 END) AS sesiones_con_asistencia,
             COUNT(DISTINCT CASE WHEN d.id_solicitud IS NOT NULL THEN s.id_alumno END) AS alumnos_asistieron,
             ROUND(100 * 
               COUNT(DISTINCT CASE WHEN d.id_solicitud IS NOT NULL THEN s.id_alumno END)
               / NULLIF(COUNT(DISTINCT s.id_alumno),0), 2) AS pct_alumnos_asistieron
      FROM solicitudes s
      LEFT JOIN solicitudes_detalle d ON d.id_solicitud = s.id_solicitud
      WHERE 1=1 {$w}
      GROUP BY anio, cuatrimestre
      ORDER BY anio DESC, FIELD(cuatrimestre,'Ene-Abr','May-Ago','Sep-Dic')";
    $st = $this->db->prepare($sql); $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $sqlTop = "
      SELECT a.nombre AS asignatura,
             COUNT(*) AS solicitudes,
             SUM(s.estatus='ACEPTADA')  AS aceptadas,
             SUM(s.estatus='RECHAZADA') AS rechazadas
      FROM solicitudes s
      JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
      WHERE 1=1 {$w}
      GROUP BY a.id_asignatura, a.nombre
      ORDER BY solicitudes DESC, a.nombre ASC
      LIMIT 5";
    $st = $this->db->prepare($sqlTop); $st->execute($p);
    $topAsignaturas = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $forPdf = true;
    $html = $this->renderToString('../app/views/admin/rep_alumnos.php',
                                  compact('rows','topAsignaturas','anio','cuat','forPdf'));
    $this->sendPdf($html, 'reporte_alumnos'.($anio!==''?('_'.$anio):'').'.pdf', 'L');
}

// ===== PROFES PDF =====
public function repProfesPdf(): void {
    $this->requireAdmin();
    [$w,$p,$anio,$cuat] = $this->_filtrosPeriodo();

    $sql = "
      SELECT 
        p.id_usuario,
        p.nombre AS profesor,
        SUM(s.estatus='PENDIENTE')   AS pendientes,
        SUM(s.estatus='ACEPTADA')    AS aceptadas,
        SUM(s.estatus='RECHAZADA')   AS rechazadas,
        COUNT(*)                     AS total,

        ROUND(100 * SUM(s.estatus='ACEPTADA') / NULLIF(COUNT(*),0), 2) AS pct_acept_total,
        ROUND(100 * SUM(s.estatus='ACEPTADA') 
              / NULLIF(SUM(s.estatus IN ('ACEPTADA','RECHAZADA')),0), 2) AS pct_acept_resueltas,

        ROUND(100 * SUM(s.estatus='RECHAZADA') / NULLIF(COUNT(*),0), 2) AS pct_rechazo_total,
        ROUND(100 * SUM(s.estatus='PENDIENTE') / NULLIF(COUNT(*),0), 2) AS pct_pend_total
      FROM solicitudes s
      JOIN usuarios p ON p.id_usuario = s.id_profesor
      WHERE 1=1 {$w}
      GROUP BY p.id_usuario, p.nombre
      ORDER BY total DESC, p.nombre ASC";
    $st = $this->db->prepare($sql);
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Marca para la vista, por si quieres ocultar filtros/acciones en PDF
    $forPdf = true;

    // Renderiza la misma vista rep_profes.php
    $html = $this->renderToString(
        '../app/views/admin/rep_profes.php',
        compact('rows','anio','cuat','forPdf')
    );

    $this->sendPdf($html, 'reporte_profes'.($anio!==''?('_'.$anio):'').'.pdf', 'L');
}


/* ===================== PDF (mPDF) ===================== */
public function repAsignaturasPdf(): void {
    $this->requireAdmin();
    [$w,$p,$anio,$cuat] = $this->_filtrosPeriodo();
    $idAsig = (int)($_GET['asig'] ?? 0);
    $wAsig  = '';
    if ($idAsig > 0) { $wAsig = " AND a.id_asignatura = :asig "; $p[':asig'] = $idAsig; }

    $sql = "
      SELECT 
          a.id_asignatura, a.clave, a.nombre AS asignatura,
          SUM(s.estatus='PENDIENTE')  AS pendientes,
          SUM(s.estatus='ACEPTADA')   AS aceptadas,
          SUM(s.estatus='RECHAZADA')  AS rechazadas,
          COUNT(*)                    AS total
      FROM solicitudes s
      JOIN asignaturas a ON a.id_asignatura = s.id_asignatura
      WHERE 1=1 {$w} {$wAsig}
      GROUP BY a.id_asignatura, a.clave, a.nombre
      ORDER BY total DESC, a.nombre ASC";

    $st = $this->db->prepare($sql); 
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $asigList = $this->_asignaturasList();
    $forPdf   = true;
    $html     = $this->renderToString('../app/views/admin/rep_asignaturas.php',
                                      compact('rows','anio','cuat','asigList','idAsig','forPdf'));
    $sufijo = ($anio!==''?('_'.$anio):'').($cuat!==''?('_C'.$cuat):'').($idAsig?('_A'.$idAsig):'');
    $this->sendPdf($html, 'reporte_asignaturas'.$sufijo.'.pdf', 'L');
}
 /* ====== Catálogo de asignaturas (ADMIN) ====== */
   /* ===================== CATÁLOGO DE ASIGNATURAS (ADMIN) ===================== */
public function asigs(): void {
    $this->requireAdmin();

    // catálogo + cuántos profesores la tienen
    $sql = "SELECT a.id_asignatura, a.clave, a.nombre,
                   COUNT(pa.id_profesor) AS profesores
            FROM asignaturas a
            LEFT JOIN profesor_asignatura pa ON pa.id_asignatura = a.id_asignatura
            GROUP BY a.id_asignatura, a.clave, a.nombre
            ORDER BY a.nombre ASC";
    $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $vista = '../app/views/admin/asignaturas.php';
    if (is_file($vista)) { include $vista; return; }

    // fallback
    header('Content-Type: text/plain; charset=utf-8');
    echo "CATÁLOGO DE ASIGNATURAS (ADMIN)\n";
    foreach ($rows as $r) {
        echo "{$r['id_asignatura']}  {$r['clave']}  {$r['nombre']}  ({$r['profesores']} profs)\n";
    }
}

public function asigsAdd(): void {
    $this->requireAdmin();
    $clave  = strtoupper(trim($_POST['clave']  ?? ''));
    $nombre = trim($_POST['nombre'] ?? '');

    if ($clave === '' || $nombre === '') {
        $_SESSION['flash_err'] = 'Clave y nombre son requeridos.';
        header('Location:?action=admin.asigs'); exit;
    }

    try {
        // evita duplicados por clave
        $ex = $this->db->prepare("SELECT 1 FROM asignaturas WHERE clave = :c LIMIT 1");
        $ex->execute([':c' => $clave]);
        if ($ex->fetchColumn()) {
            $_SESSION['flash_err'] = 'Ya existe una asignatura con esa clave.';
        } else {
            $ins = $this->db->prepare("INSERT INTO asignaturas(clave,nombre) VALUES(:c,:n)");
            $ins->execute([':c'=>$clave, ':n'=>$nombre]);
            $_SESSION['flash_ok'] = 'Asignatura agregada al catálogo.';
        }
    } catch (Throwable $e) {
        $_SESSION['flash_err'] = 'No se pudo crear la asignatura.';
    }
    header('Location:?action=admin.asigs'); exit;
}

public function asigsDel(): void {
    $this->requireAdmin();
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) { header('Location:?action=admin.asigs'); exit; }

    try {
        // borra vínculos y luego la asignatura (por si tu FK no tiene ON DELETE CASCADE)
        $this->db->prepare("DELETE FROM profesor_asignatura WHERE id_asignatura = :a")
                 ->execute([':a'=>$id]);
        $del = $this->db->prepare("DELETE FROM asignaturas WHERE id_asignatura = :a LIMIT 1");
        $del->execute([':a'=>$id]);
        $_SESSION['flash_ok'] = $del->rowCount() ? 'Asignatura eliminada del catálogo.' : 'Nada para eliminar.';
    } catch (Throwable $e) {
        $_SESSION['flash_err'] = 'No se pudo eliminar la asignatura.';
    }
    header('Location:?action=admin.asigs'); exit;
}



    /* ===== Stubs antiguos (por compatibilidad; ya no se usan) ===== */
    public function repProfes_legacy(): void       { $this->requireAdmin(); echo 'Reporte Profes (stub)'; }
    public function repAsignaturas_legacy(): void   { $this->requireAdmin(); echo 'Reporte Asignaturas (stub)'; }
    public function repAlumnos_legacy(): void       { $this->requireAdmin(); echo 'Reporte Alumnos (stub)'; }
}
