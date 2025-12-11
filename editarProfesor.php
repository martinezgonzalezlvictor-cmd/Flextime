<?php
header('Content-Type: application/json');
// Incluye tu conexión a la base de datos y funciones auxiliares
include 'db_connection.php'; 

$datos = obtenerDatosJson();

$usuario_a_editar = $datos['usuario_original'] ?? null; // Clave para identificar al profesor
$nombre_nuevo = $datos['nombre'] ?? null;
$usuario_nuevo = $datos['usuario'] ?? null; // El nuevo nombre de usuario (puede ser el mismo)
$password_nuevo = $datos['password'] ?? null;
$tipo_contrato_nuevo = $datos['tipo_contrato'] ?? null;
$materias_arr = $datos['materias'] ?? []; // Array de materias
$img_nuevo = $datos['img'] ?? 'placeholder.png'; // Por defecto

// 1. Validación básica de datos
if (empty($usuario_a_editar) || empty($nombre_nuevo) || empty($usuario_nuevo) || empty($tipo_contrato_nuevo)) {
    responder('error', 'Datos incompletos para la edición. Se requiere el usuario original, nombre, nuevo usuario y tipo de contrato.');
}

// Convertir el array de materias a una cadena separada por comas para la BD
$materias_str = is_array($materias_arr) ? implode(', ', $materias_arr) : '';

// ===================================
// Construcción de la Consulta UPDATE
// ===================================
// Campos que siempre se actualizan
$sql = "UPDATE profesores SET nombre = ?, usuario = ?, tipo_contrato = ?, materias = ?, img = ?";
$params = "sssss"; // string x 5 (nombre, usuario, tipo_contrato, materias, img)
$valores = [$nombre_nuevo, $usuario_nuevo, $tipo_contrato_nuevo, $materias_str, $img_nuevo];

// 🔑 Añadir contraseña si se proporcionó (CRÍTICO: Hashear)
if (!empty($password_nuevo)) {
    $hashed_password = password_hash($password_nuevo, PASSWORD_DEFAULT);
    $sql .= ", password = ?";
    $params .= "s";
    $valores[] = $hashed_password;
}

// Cláusula WHERE: usamos el usuario original para encontrar el registro
$sql .= " WHERE usuario = ?";
$params .= "s";
$valores[] = $usuario_a_editar; 

// 2. Preparar la consulta
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    responder('error', 'Error al preparar la consulta: ' . $conn->error);
}

// Enlazar parámetros (usando call_user_func_array para manejar el número dinámico de parámetros)
$stmt->bind_param($params, ...$valores);

// 3. Ejecutar la consulta
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        responder('ok', 'Profesor ' . $usuario_a_editar . ' actualizado con éxito. Nuevo usuario: ' . $usuario_nuevo);
    } else {
        responder('error', 'No se encontró el profesor ' . $usuario_a_editar . ' o no hubo cambios en los datos (los datos ingresados son idénticos a los actuales).');
    }
} else {
    // 1062 es el código de error para entrada duplicada (ej. el nuevo usuario ya existe)
    if ($conn->errno == 1062) {
        responder('error', 'Error: El nuevo nombre de usuario (' . $usuario_nuevo . ') ya está en uso por otro profesor.');
    } else {
        responder('error', 'Error al ejecutar la actualización: ' . $stmt->error);
    }
}

$stmt->close();
$conn->close();
?>