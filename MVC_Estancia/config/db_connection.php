<?php
// config/db_connection.php
$DB_HOST = '127.0.0.1';
$DB_NAME = 'asesoriasacademicas';
$DB_USER = 'root';
$DB_PASS = '';
$DB_CHAR = 'utf8mb4';

try {
    $dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHAR}";
    $connection = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    // Marca de salud para que las vistas puedan mostrar "OK"
    if (!defined('DB_OK')) define('DB_OK', true);

} catch (PDOException $e) {
    // Marca de fallo
    if (!defined('DB_OK')) define('DB_OK', false);

    // Si quieres, deja el die mientras depuras:
    // die('Error de conexión: ' . $e->getMessage());
}
