<?php
// Configuración de la conexión a la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'tu_usuario_mysql'); // Ej: root
define('DB_PASS', 'tu_password_mysql'); // Ej: sin contraseña, deja ''
define('DB_NAME', 'nombre_de_tu_base_de_datos'); 

// Conexión
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Verificar la conexión
if ($conn->connect_error) {
    die(json_encode([
        'status' => 'error',
        'mensaje' => 'Error de conexión a la base de datos: ' . $conn->connect_error
    ]));
}

// Configurar el conjunto de caracteres a UTF8
$conn->set_charset("utf8mb4");

// Función de respuesta JSON
function responder($status, $mensaje, $data = []) {
    header('Content-Type: application/json');
    echo json_encode(['status' => $status, 'mensaje' => $mensaje, 'data' => $data]);
    exit();
}

// Función para obtener el input JSON (para POST)
function obtenerDatosJson() {
    $input = file_get_contents('php://input');
    return json_decode($input, true);
}
?>