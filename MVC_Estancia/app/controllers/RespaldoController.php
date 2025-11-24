<?php
// Carga el modelo con rutas relativas robustas
require_once __DIR__ . '/../models/RespaldoModel.php';

class RespaldoController
{
    private RespaldoModel $model;

    public function __construct(PDO $connection)
    {
        
        $this->model = new RespaldoModel($connection);
    }

    public function realizarRespaldoBD(): void
    {
        
        $server   = 'localhost';
        $user     = 'root';
        $password = '';
        $db       = 'asesoriasacademicas';

        // Genera el backup y recibe la ruta final del archivo
        $filePath = $this->model->backup_tables($server, $user, $password, $db);

        //descarga del archivo SQL
        $fecha = date('Y-m-d');
        header('Content-Description: File Transfer');
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename=db-backup-' . $fecha . '.sql');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }
}
