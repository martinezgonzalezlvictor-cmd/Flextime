<?php
session_start(); // Necesario para registrar en el log
header('Content-Type: application/json');

include 'db_connection.php'; // Incluye la conexión y la función responder, log_acceso, etc.

// Función para registrar la actividad de log
function registrar_log_profesor($conn, $usuario_afectado, $accion, $detalle) {
    $usuario_admin = $_SESSION['usuario'] ?? 'Sistema_Anonimo'; 
    $log_sql = "INSERT INTO log_actividad (usuario_admin, accion, entidad, detalle) 
                VALUES (?, ?, 'profesores', ?)";
    $stmt_log = $conn->prepare($log_sql);
    if ($stmt_log) {
        $stmt_log->bind_param("sss", $usuario_admin, $accion, $detalle);
        $stmt_log->execute();
        $stmt_log->close();
    }
}

$data = obtenerDatosJson();

if (!$data || !isset($data['nombre']) || !isset($data['usuario']) || !isset($data['password'])) {
    responder('error', 'Datos incompletos o formato incorrecto.', [], 400);
}

// Preparar los datos
$nombre = $data['nombre'];
$usuario = $data['usuario'];
$password = $data['password'];

// 🔑 Hashear la contraseña de forma segura
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$tipo = $data['tipo_contrato'] ?? '';
$materias_arr = $data['materias'] ?? [];
// Convertir el array de materias a una cadena separada por comas
$materias_str = is_array($materias_arr) ? implode(', ', $materias_arr) : $materias_arr;
$img = $data['img'] ?? 'placeholder.png';

// Consulta SQL para insertar el nuevo profesor
$sql = "INSERT INTO profesores (nombre, usuario, password, tipo_contrato, materias, img)
        VALUES (?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    responder('error', 'Error de servidor (SQL Prep): ' . $conn->error, [], 500);
}

$stmt->bind_param("ssssss", $nombre, $usuario, $hashed_password, $tipo, $materias_str, $img);

if ($stmt->execute()) {
    // Registrar la acción exitosa
    registrar_log_profesor($conn, $usuario, 'CREATE', "Profesor '{$nombre}' registrado con usuario: {$usuario}.");
    responder('ok', 'Profesor registrado con éxito.');
} else {
    // Manejar error de inserción (ej. usuario duplicado)
    if ($conn->errno == 1062) {
        registrar_log_profesor($conn, $usuario, 'CREATE', "FALLO: Intento de registrar usuario duplicado: {$usuario}.");
        responder('error', 'Error: El nombre de usuario ya existe.', [], 409);
    } else {
        registrar_log_profesor($conn, $usuario, 'CREATE', "FALLO BD: Error al insertar profesor. Error: " . $stmt->error);
        responder('error', 'Error al registrar en la base de datos: ' . $stmt->error, [], 500);
    }
}

$stmt->close();
$conn->close();
?>