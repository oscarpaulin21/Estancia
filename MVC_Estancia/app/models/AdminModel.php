<?php
// app/models/AdminModel.php
class AdminModel {
    private PDO $db;

    public function __construct(PDO $db) {
        // Si llega con otro modo, nos aseguramos del ERRMODE
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db = $db;
    }

    /** KPIs de usuarios por rol (solo activos) */
    public function kpisUsuarios(): array {
        $base = ['admins'=>0,'profesores'=>0,'alumnos'=>0,'total_activos'=>0];
        try {
            $sql = "SELECT
                        SUM(rol='ADMIN'    AND COALESCE(activo,1)=1) AS admins,
                        SUM(rol='PROFESOR' AND COALESCE(activo,1)=1) AS profesores,
                        SUM(rol='ALUMNO'   AND COALESCE(activo,1)=1) AS alumnos,
                        SUM(COALESCE(activo,1)=1)                   AS total_activos
                    FROM usuarios";
            return $this->db->query($sql)->fetch(PDO::FETCH_ASSOC) ?: $base;
        } catch (Throwable $e) { return $base; }
    }

    /** Últimos movimientos de usuarios */
    public function ultimosUsuarios(int $limit = 10): array {
        try {
            $sql = "SELECT
                        id_usuario,
                        nombre,
                        username AS username,
                        rol,
                        COALESCE(activo,1) AS activo,
                        COALESCE(actualizado_en, creado_en) AS actualizado_en
                    FROM usuarios
                    ORDER BY COALESCE(actualizado_en, creado_en) DESC, id_usuario DESC
                    LIMIT :lim";
            $st = $this->db->prepare($sql);
            $st->bindValue(':lim', $limit, PDO::PARAM_INT);
            $st->execute();
            return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) { return []; }
    }

    /** Filtros año/cuatrimestre para reportes (misma lógica que usabas) */
    public function filtrosPeriodo(): array {
        $anio = trim($_GET['anio'] ?? '');
        $cuat = trim($_GET['cuatri'] ?? ($_GET['cua'] ?? '')); // acepta cuatri|cua

        $w = '';
        $p = [];

        if ($anio !== '') {
            $w .= " AND YEAR(s.fecha) = :anio";
            $p[':anio'] = (int)$anio;
        }
        if ($cuat !== '') {
            switch ((int)$cuat) {
                case 1: $w .= " AND MONTH(s.fecha) BETWEEN 1 AND 4";  break; // Ene–Abr
                case 2: $w .= " AND MONTH(s.fecha) BETWEEN 5 AND 8";  break; // May–Ago
                case 3: $w .= " AND MONTH(s.fecha) BETWEEN 9 AND 12"; break; // Sep–Dic
                default: /* sin filtro extra */ break;
            }
        }
        return [$w, $p, $anio, $cuat];
    }

    /** Catálogo de asignaturas para selects */
    public function asignaturasList(): array {
        try {
            $st = $this->db->query("SELECT id_asignatura, clave, nombre
                                    FROM asignaturas
                                    ORDER BY nombre ASC");
            return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) { return []; }
    }
}
