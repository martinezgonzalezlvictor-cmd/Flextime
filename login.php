<?php
// ¡CRÍTICO!: Inicia la sesión de PHP
session_start();

// ELIMINADO: header('Content-Type: application/json');

include 'db_connection.php'; // Incluye tu conexión a la BD

// 1. Obtener datos del POST
$usuario = $_POST['usuario'] ?? null;
$password = $_POST['password'] ?? null;

if (empty($usuario) || empty($password)) {
    // CAMBIO: Respuesta en texto plano.
    echo 'ERROR_CAMPOS'; 
    exit;
}

// Escapar el usuario para prevenir inyecciones SQL
// Nota: Usar consultas preparadas es el método más seguro.
$usuario = $conn->real_escape_string($usuario);

// 2. Buscar el usuario en la tabla 'administradores' (asumiendo que tiene un campo 'rol')
// CAMBIO: Agregado el campo 'rol' para redireccionar correctamente en JS.
$sql = "SELECT password, nombre, rol FROM administradores WHERE usuario = '$usuario'";
$resultado = $conn->query($sql);

if ($resultado === false) {
    // Error de BD al ejecutar la consulta
    echo 'ERROR_BD:' . $conn->error;
    exit;
}

if ($resultado->num_rows === 1) {
    $fila = $resultado->fetch_assoc();
    $hashed_password = $fila['password'];

    // 3. Verificar la contraseña hasheada
    if (password_verify($password, $hashed_password)) {
        
        // 4. ¡ÉXITO!: INICIAR SESIÓN
        $_SESSION['loggedin'] = true;
        $_SESSION['usuario'] = $usuario;
        $_SESSION['nombre'] = $fila['nombre'];
        $_SESSION['rol'] = $fila['rol']; // Guardar el rol en sesión
        
        // CAMBIO: Devolver el ROL en texto plano para que JS lo use
        echo $fila['rol']; 
    } else {
        // Contraseña incorrecta
        // CAMBIO: Respuesta en texto plano.
        echo 'ERROR_PASS'; 
    }
} else {
    // Usuario no encontrado
    // CAMBIO: Respuesta en texto plano.
    echo 'ERROR_USER';
}

$conn->close();
?>