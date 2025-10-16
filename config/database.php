<?php
// Configuración de la base de datos - usando la misma BD que modesta original
$host = 'localhost';
$database = 'modesta'; // Mismo nombre que tu proyecto original
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>