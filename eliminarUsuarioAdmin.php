<?php
// eliminarUsuarioAdmin.php
session_start();

header('Content-Type: application/json');

include 'db_connection.php'; 

// Función para registrar la actividad de log (se asume que existe en db_connection.php o ya se definió)
function registrar_log_admin($conn, $usuario_afectado, $accion, $detalle) {
    $usuario_admin = $_SESSION['usuario'] ?? 'Sistema_Anonimo'; 
    $log_sql = "INSERT INTO log_actividad (usuario_admin, accion, entidad, detalle) 
                VALUES (?, ?, 'usuarios_admin', ?)";
    $stmt_log = $conn->prepare($log_sql);
    if ($stmt_log) {
        $stmt_log->bind_param("sss", $usuario_admin, $accion, $detalle);
        $stmt_log->execute();
        $stmt_log->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

$input_data = obtenerDatosJson();
$usuario_a_eliminar = $input_data['usuario'] ?? null;

if (empty($usuario_a_eliminar)) {
    responder('error', 'El nombre de usuario es obligatorio para eliminar.', [], 400);
}

// --- CRÍTICO: PREVENIR AUTODESTRUCCIÓN ---
if (isset($_SESSION['usuario']) && $_SESSION['usuario'] === $usuario_a_eliminar) {
    responder('error', 'No puedes eliminar tu propia cuenta de administrador mientras estás logueado.', [], 403);
}

try {
    // Eliminar registro del usuario administrador
    $sql = "DELETE FROM usuarios_admin WHERE usuario = ?";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception("Error al preparar la consulta: " . $conn->error);
    }
    
    $stmt->bind_param("s", $usuario_a_eliminar);
    
    if (!$stmt->execute()) {
        throw new Exception("Error al ejecutar la eliminación: " . $stmt->error);
    }

    if ($stmt->affected_rows === 0) {
        throw new Exception("El usuario administrador no existe o ya fue eliminado.");
    }
    
    $stmt->close();

    // Registrar la acción exitosa
    registrar_log_admin($conn, $usuario_a_eliminar, 'DELETE', "ÉXITO: Usuario administrador '{$usuario_a_eliminar}' eliminado.");
    responder('ok', 'Usuario administrador eliminado con éxito.', ['usuario_eliminado' => $usuario_a_eliminar]);

} catch (Exception $e) {
    // Registrar el fallo
    registrar_log_admin($conn, $usuario_a_eliminar, 'DELETE', "FALLO: Intento de eliminar usuario admin. Mensaje: " . $e->getMessage());
    responder('error', $e->getMessage(), [], 500);
}

$conn->close();
?>