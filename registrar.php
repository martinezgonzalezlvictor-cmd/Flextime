<?php
include 'db_connection.php';

// 1. Obtener datos del POST
$usuario = $_POST['usuario'] ?? null;
$password = $_POST['password'] ?? null;

if (empty($usuario) || empty($password)) {
    echo "ERROR: Datos incompletos.";
    exit;
}

// 2. 🔑 Hashear la contraseña de forma segura
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// 3. Preparar la consulta SQL para insertar en la tabla usuarios_admin
$sql = "INSERT INTO usuarios_admin (usuario, password) VALUES (?, ?)";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    error_log("Error al preparar la consulta de registro: " . $conn->error);
    echo "ERROR: Fallo interno del servidor.";
    exit;
}

$stmt->bind_param("ss", $usuario, $hashed_password);

// 4. Ejecutar la consulta
if ($stmt->execute()) {
    // ÉXITO
    echo "OK";
} else {
    // Manejar errores (ej. usuario duplicado, código 1062 para MySQL)
    if ($conn->errno == 1062) {
        echo "ERROR: El usuario ya existe.";
    } else {
        error_log("Error al registrar usuario: " . $stmt->error);
        echo "ERROR: Fallo al registrar en la base de datos.";
    }
}

$stmt->close();
$conn->close();
?>