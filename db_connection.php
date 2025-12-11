<?php
// db_connection.php

// 🚨 REEMPLAZA ESTOS VALORES CON TUS CREDENCIALES REALES 🚨
$servername = "localhost"; 
$username = "root";      
$password = "";          
$dbname = "sistema_profesores"; 

// Crea la conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica la conexión
if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'mensaje' => 'Error de conexión a la base de datos: ' . $conn->connect_error]);
    die(); 
}

// Establecer el conjunto de caracteres
$conn->set_charset("utf8mb4");

// --------------------------------------------------
// FUNCIONES AUXILIARES
// --------------------------------------------------

// Función para devolver respuestas JSON estandarizadas
function responder($status, $mensaje, $data = [], $http_code = 200) {
    // Si tu entorno lo soporta, puedes usar http_response_code($http_code);
    header('Content-Type: application/json');
    echo json_encode(['status' => $status, 'mensaje' => $mensaje, 'data' => $data]);
    exit();
}

// Función para obtener los datos JSON de un POST
function obtenerDatosJson() {
    $input = file_get_contents('php://input');
    return json_decode($input, true);
}

// Función para registrar los intentos de login (tabla log_sesiones)
function log_acceso($conn, $usuario, $estado) {
    // Obtener la IP del usuario (mejor esfuerzo)
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A'; 

    $log_sql = "INSERT INTO log_sesiones (usuario, estado, ip_acceso) VALUES (?, ?, ?)";
    $stmt_log = $conn->prepare($log_sql);
    
    if ($stmt_log === false) {
        error_log("Error al preparar log_sesiones: " . $conn->error);
        return; 
    }
    
    $stmt_log->bind_param("sss", $usuario, $estado, $ip);
    $stmt_log->execute();
    $stmt_log->close();
}
?>