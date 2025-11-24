<?php
// Ajusta la ruta del require si tu db_connection está en otro lugar
require_once __DIR__ . '/db_connection.php'; // -> $connection (PDO)

// Datos del admin que quieres crear
$nombre   = "Administrador General";
$username = "adminsito";
$password = "Admin123!"; // cámbiala aquí a la que quieras

// Genera hash con bcrypt (igual que tu app)
$hash = password_hash($password, PASSWORD_DEFAULT);

// Inserta (ajusta la tabla/columnas si tus nombres son distintos)
$sql = "INSERT INTO usuarios (nombre, username, password_hash, rol, activo, matricula, sexo, cuatrimestre, `grupo`, area_academica)
        VALUES (:nombre, :username, :hash, 'ADMIN', 1, NULL, 'O', NULL, NULL, NULL)";

$stmt = $connection->prepare($sql);
try {
    $stmt->execute([
        ':nombre'   => $nombre,
        ':username' => $username,
        ':hash'     => $hash
    ]);
    echo "Admin insertado OK. Usuario: {$username} — Contraseña: {$password}\n";
} catch (PDOException $e) {
    echo "Error al insertar: " . $e->getMessage() . "\n";
}
