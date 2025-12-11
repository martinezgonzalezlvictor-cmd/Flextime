<?php
session_start();

header('Content-Type: application/json');

include 'db_connection.php'; 

// 1. Obtener datos del POST
$usuario = $_POST['usuario'] ?? null;
$password = $_POST['password'] ?? null;

if (empty($usuario) || empty($password)) {
    responder('error', 'Usuario y contraseña obligatorios.', [], 400);
}

// 2. Buscar el usuario en la tabla 'usuarios_admin'
$stmt = $conn->prepare("SELECT password, nombre FROM usuarios_admin WHERE usuario = ?");
if ($stmt === false) {
    responder('error', 'Error de servidor (SQL Prep).', [], 500);
}

$stmt->bind_param("s", $usuario);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 1) {
    $fila = $resultado->fetch_assoc();
    $hashed_password = $fila['password'];

    // 3. Verificar la contraseña hasheada
    if (password_verify($password, $hashed_password)) {
        
        // 4. ¡ÉXITO!: Registrar y crear sesión
        log_acceso($conn, $usuario, 'ÉXITO'); // <-- LOG DE SESIÓN ÉXITO
        
        $_SESSION['loggedin'] = true;
        $_SESSION['usuario'] = $usuario;
        $_SESSION['nombre'] = $fila['nombre'];
        
        responder('ok', 'Acceso concedido.');
    } else {
        // FALLO: Contraseña incorrecta
        log_acceso($conn, $usuario, 'FALLO'); // <-- LOG DE SESIÓN FALLO
        responder('error', 'Contraseña incorrecta.', [], 401);
    }
} else {
    // FALLO: Usuario no encontrado
    log_acceso($conn, $usuario, 'FALLO'); // <-- LOG DE SESIÓN FALLO (aunque el usuario no exista)
    responder('error', 'Usuario no existe.', [], 401);
}

$conn->close();
?>