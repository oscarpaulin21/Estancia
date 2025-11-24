<?php
// app/models/UserModel.php
class UserModel {
    private $db;

    public function __construct($connection){
        $this->db = $connection; // PDO
    }

    /* =========================
       CRUD de usuarios
    ==========================*/

    // Lista usuarios; si pasas rol, filtra por rol
    public function read($rolFilter = null){
        if ($rolFilter) {
            $st = $this->db->prepare(
                "SELECT id_usuario, nombre, username, rol, activo, actualizado_en
                   FROM usuarios
                  WHERE rol = :rol
               ORDER BY id_usuario DESC"
            );
            $st->execute([':rol' => $rolFilter]);
        } else {
            $st = $this->db->query(
                "SELECT id_usuario, nombre, username, rol, activo, actualizado_en
                   FROM usuarios
               ORDER BY id_usuario DESC"
            );
        }
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    // Crea usuario 
    public function create($nombre, $username, $rol, $password_hash, $activo = 1){
        $sql = "INSERT INTO usuarios
                   (nombre, username, password_hash, rol, activo, actualizado_en)
                VALUES
                   (:nombre, :username, :hash, :rol, :activo, NOW())";
        $st = $this->db->prepare($sql);
        $st->execute([
            ':nombre'   => $nombre,
            ':username' => $username,
            ':hash'     => $password_hash,
            ':rol'      => $rol,
            ':activo'   => (int)$activo
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function getById($id){
        $st = $this->db->prepare(
            "SELECT id_usuario, nombre, username, rol, activo, matricula, sexo,
                    cuatrimestre, `grupo`, area_academica, actualizado_en
               FROM usuarios
              WHERE id_usuario = :id"
        );
        $st->execute([':id' => (int)$id]);
        return $st->fetch(PDO::FETCH_ASSOC);
    }

    public function update($id, $nombre, $username, $rol, $activo){
        $sql = "UPDATE usuarios
                   SET nombre = :nombre,
                       username = :username,
                       rol = :rol,
                       activo = :activo,
                       actualizado_en = NOW()
                 WHERE id_usuario = :id";
        $st = $this->db->prepare($sql);
        return $st->execute([
            ':nombre'   => $nombre,
            ':username' => $username,
            ':rol'      => $rol,
            ':activo'   => (int)$activo,
            ':id'       => (int)$id
        ]);
    }

    public function delete($id){
        $st = $this->db->prepare("DELETE FROM usuarios WHERE id_usuario = :id");
        return $st->execute([':id' => (int)$id]);
    }

    /* =========================
       Utilidades para Auth/Registro
    ==========================*/

    // ¿Existe username? (opcionalmente excluye un id)
    public function existsUsername($username, $excludeId = null){
        if ($excludeId) {
            $st = $this->db->prepare(
                "SELECT 1 FROM usuarios
                  WHERE username = :u AND id_usuario <> :id
                  LIMIT 1"
            );
            $st->execute([':u' => $username, ':id' => (int)$excludeId]);
        } else {
            $st = $this->db->prepare(
                "SELECT 1 FROM usuarios WHERE username = :u LIMIT 1"
            );
            $st->execute([':u' => $username]);
        }
        return (bool)$st->fetchColumn();
    }

    // Busca por username (para login)
    public function findByUsuario($username){
    // intenta username; si no hay resultados, intenta columna 'usuario'
    $st = $this->db->prepare(
        "SELECT id_usuario, nombre, username, password_hash, rol, activo,
                matricula, sexo, cuatrimestre, `grupo`, area_academica
           FROM usuarios
          WHERE username = :u
          LIMIT 1"
    );
    $st->execute([':u' => $username]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) return $row;

    // fallback si existiera columna 'usuario'
    try {
        $chk = $this->db->query("SHOW COLUMNS FROM usuarios LIKE 'usuario'")->fetch();
        if ($chk) {
            $st = $this->db->prepare(
              "SELECT id_usuario, nombre, usuario AS username, password_hash, rol, activo,
                      matricula, sexo, cuatrimestre, `grupo`, area_academica
                 FROM usuarios
                WHERE usuario = :u
                LIMIT 1"
            );
            $st->execute([':u'=>$username]);
            return $st->fetch(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) { /* ignore */ }
    return false;
}


    // Completa campos extra (registro alumno/profesor)
    public function updateExtras($id, $matricula = null, $sexo = 'O',
                                 $cuatrimestre = null, $grupo = null,
                                 $area_academica = null){
        $sql = "UPDATE usuarios
                   SET matricula = :mat,
                       sexo = :sexo,
                       cuatrimestre = :cua,
                       `grupo` = :grp,
                       area_academica = :area,
                       actualizado_en = NOW()
                 WHERE id_usuario = :id";
        $st = $this->db->prepare($sql);
        return $st->execute([
            ':mat'  => $matricula,
            ':sexo' => $sexo,
            ':cua'  => $cuatrimestre,
            ':grp'  => $grupo,
            ':area' => $area_academica,
            ':id'   => (int)$id
        ]);
    }
}
