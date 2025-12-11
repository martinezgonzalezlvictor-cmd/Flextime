<?php
header('Content-Type: application/json');
// Incluye tu conexión a la base de datos y la función responder()
include 'db_connection.php'; 

// Obtener los datos JSON de la solicitud POST
// La función obtenerDatosJson() se define en db_connection.php o db_config.php
$datos = obtenerDatosJson();

$usuario_a_editar = $datos['usuario'] ?? null;
$nombre_nuevo = $datos['nombre'] ?? null;
$password_nuevo = $datos['password'] ?? null;

// 1. Validación básica de datos
if (empty($usuario_a_editar) || empty($nombre_nuevo)) {
    responder('error', 'Datos incompletos para la edición. Se requiere usuario y nombre.');
}

// Usaremos Sentencias Preparadas (Prepared Statements) por seguridad.

if (!empty($password_nuevo)) {
    // ===================================
    // Caso 1: Actualizar Nombre Y Contraseña
    // ===================================
    
    // 🔑 Hashear la nueva contraseña antes de guardarla
    $hashed_password = password_hash($password_nuevo, PASSWORD_DEFAULT);
    
    $sql = "UPDATE usuarios_admin SET nombre = ?, password = ? WHERE usuario = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        responder('error', 'Error al preparar la consulta (con password): ' . $conn->error);
    }
    
    // 'sss' indica tres strings: nombre, password hasheado, usuario
    $stmt->bind_param("sss", $nombre_nuevo, $hashed_password, $usuario_a_editar);
    
} else {
    // ===================================
    // Caso 2: Solo actualizar Nombre
    // ===================================
    
    $sql = "UPDATE usuarios_admin SET nombre = ? WHERE usuario = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        responder('error', 'Error al preparar la consulta (solo nombre): ' . $conn->error);
    }
    
    // 'ss' indica dos strings: nombre, usuario
    $stmt->bind_param("ss", $nombre_nuevo, $usuario_a_editar);
}

// 2. Ejecutar la consulta
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        responder('ok', 'Usuario administrador ' . $usuario_a_editar . ' actualizado con éxito.');
    } else {
        // Puede que no se encontrara el usuario o que los datos no cambiaron
        responder('error', 'No se encontró el usuario ' . $usuario_a_editar . ' o los datos son idénticos a los anteriores.');
    }
} else {
    // Error en la ejecución (ej. un problema con la BD)
    responder('error', 'Error al ejecutar la actualización: ' . $stmt->error);
}

$stmt->close();
$conn->close();
?>