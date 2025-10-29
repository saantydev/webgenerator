<?php
// CRITICAL FIX: session_start() debe ser lo primero en ejecutarse.
session_start();

$db_host = "mattprofe.com.ar";
$db_user = "9895";
$db_pass = "tigre.avellano.puerta";
$db_name = "9895"; 

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// FIX: Asegurar la codificación UTF8 para evitar problemas con caracteres especiales y hashes.
$conn->set_charset("utf8mb4");
?>
