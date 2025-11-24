<?php

class RespaldoModel
{
    private PDO $db;

    public function __construct(PDO $connection)
    {
        $this->db = $connection;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Crea un volcado SQL básico de toda la BD y devuelve la ruta del archivo.
     * Genera el archivo en /config/backups/db-backup-YYYY-MM-DD.sql
     */
    public function backup_tables(string $server, string $user, string $password, string $dbName): string
    {
        // Carpeta de destino (crearla si no existe)
        $dir = __DIR__ . '/../../config/backups';
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException('No puedo crear la carpeta de backups: ' . $dir);
            }
        }

        $fecha   = date('Y-m-d');
        $path    = $dir . '/db-backup-' . $fecha . '.sql';

        // Abrimos archivo en modo escritura
        $fh = fopen($path, 'w');
        if (!$fh) {
            throw new RuntimeException('No puedo abrir archivo para escribir: ' . $path);
        }

        // Cabecera simple
        fwrite($fh, "-- Backup generado: " . date('Y-m-d H:i:s') . PHP_EOL);
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;" . PHP_EOL . PHP_EOL);

        // Tomamos todas las tablas
        $tables = [];
        $q = $this->db->query('SHOW TABLES');
        while ($row = $q->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }

        foreach ($tables as $table) {
            // Estructura
            $rowCreate = $this->db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
            fwrite($fh, "DROP TABLE IF EXISTS `$table`;" . PHP_EOL);
            fwrite($fh, $rowCreate[1] . ';' . PHP_EOL . PHP_EOL);

            // Datos
            $rs = $this->db->query("SELECT * FROM `$table`");
            while ($data = $rs->fetch(PDO::FETCH_ASSOC)) {
                $cols = array_map(fn($c) => "`$c`", array_keys($data));
                $vals = array_map(function ($v) {
                    if ($v === null) return 'NULL';
                    return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $v) . "'";
                }, array_values($data));
                $insert = "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");";
                fwrite($fh, $insert . PHP_EOL);
            }
            fwrite($fh, PHP_EOL);
        }

        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;" . PHP_EOL);
        fclose($fh);

        return $path;
    }
}
