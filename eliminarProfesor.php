<?php
session_start();

header('Content-Type: application/json');

include 'db_connection.php'; 

// Función para registrar la actividad de log (copiada de agregarProfesor.php o db_connection.php si se definió ahí)
function registrar_log_profesor($conn, $usuario_afectado, $accion, $entidad, $detalle) {
    $usuario_admin = $_SESSION['usuario'] ?? 'Sistema_Anonimo'; 
    $log_sql = "INSERT INTO log_actividad (usuario_admin, accion, entidad, detalle) 
                VALUES (?, ?, ?, ?)";
    $stmt_log = $conn->prepare($log_sql);
    if ($stmt_log) {
        $stmt_log->bind_param("ssss", $usuario_admin, $accion, $entidad, $detalle);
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

$conn->begin_transaction();
$exito = true;
$profesor_nombre_real = $usuario_a_eliminar; // Valor por defecto

try {
    // 1. Recuperar el nombre real (para el log y para borrar disponibilidad)
    $stmt_name = $conn->prepare("SELECT nombre FROM profesores WHERE usuario = ?");
    $stmt_name->bind_param("s", $usuario_a_eliminar);
    $stmt_name->execute();
    $result_name = $stmt_name->get_result();
    if ($result_name->num_rows === 1) {
        $profesor_nombre_real = $result_name->fetch_assoc()['nombre'];
    }
    $stmt_name->close();


    // 2. Eliminar registro de disponibilidad (usando el nombre real)
    $sql_disponibilidad = "DELETE FROM disponibilidad WHERE nombre = ?";
    $stmt_disp = $conn->prepare($sql_disponibilidad);
    $stmt_disp->bind_param("s", $profesor_nombre_real);
    $stmt_disp->execute();
    $stmt_disp->close();
    
    // 3. Eliminar registro del profesor (usando el usuario)
    $sql_profesor = "DELETE FROM profesores WHERE usuario = ?";
    $stmt_prof = $conn->prepare($sql_profesor);
    $stmt_prof->bind_param("s", $usuario_a_eliminar);
    
    if (!$stmt_prof->execute()) {
        throw new Exception("Error al eliminar profesor: " . $stmt_prof->error);
    }

    if ($stmt_prof->affected_rows === 0) {
        $exito = false;
        throw new Exception("El usuario no existe o ya fue eliminado.");
    }
    
    $stmt_prof->close();

} catch (Exception $e) {
    $conn->rollback(); 
    registrar_log_profesor($conn, $usuario_a_eliminar, 'DELETE', 'profesores', "FALLO: Intento de eliminar profesor. Mensaje: " . $e->getMessage());
    responder('error', $e->getMessage(), [], 500);
}


if ($exito) {
    $conn->commit(); 
    registrar_log_profesor($conn, $usuario_a_eliminar, 'DELETE', 'profesores', "ÉXITO: Profesor '{$profesor_nombre_real}' eliminado correctamente.");
    responder('ok', 'Profesor y sus datos eliminados con éxito.', ['usuario_eliminado' => $usuario_a_eliminar]);
} else {
    $conn->rollback(); 
    responder('error', 'No se pudo completar la eliminación.', [], 500);
}

$conn->close();
?>