<?php
// config/db.php
$host = "localhost";
$db_name = "bananos_hotel";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // ==========================================
    // NUEVAS LÍNEAS PARA CORREGIR LA HORA LOCAL
    // ==========================================
    // 1. Configura la zona horaria para las funciones de fecha en PHP
    date_default_timezone_set('America/Lima'); 
    
    // 2. Configura la zona horaria en la base de datos MySQL para esta conexión
    $pdo->exec("SET time_zone = '-05:00';");
    // ==========================================

} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>