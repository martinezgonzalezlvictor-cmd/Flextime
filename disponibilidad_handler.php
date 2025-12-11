<?php
// Incluye la conexión y las funciones auxiliares
include 'db_connection.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- LÓGICA PARA GUARDAR DISPONIBILIDAD ---
    $datos = obtenerDatosJson();

    $nombre = $datos['nombre'] ?? null;
    $tipo_contrato = $datos['type'] ?? 'asignatura';
    // Convertir el array de disponibilidad de vuelta a una cadena JSON
    $disponibilidad_json = json_encode($datos['disponibilidad'] ?? []);

    if (empty($nombre)) {
        responder('error', 'El nombre del profesor es obligatorio.');
    }

    // Usar Sentencias Preparadas y ON DUPLICATE KEY UPDATE
    $sql = "INSERT INTO disponibilidad (nombre, tipo_contrato, disponibilidad_slots_json) 
            VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
            tipo_contrato = VALUES(tipo_contrato), 
            disponibilidad_slots_json = VALUES(disponibilidad_slots_json)";

    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        responder('error', 'Error al preparar la consulta de guardado: ' . $conn->error);
    }
    // "sss" indica que se están enlazando tres cadenas (string)
    $stmt->bind_param("sss", $nombre, $tipo_contrato, $disponibilidad_json);

    if ($stmt->execute()) {
        responder('ok', 'Disponibilidad guardada con éxito.');
    } else {
        // Error de ejecución. Podría ser un error de BD.
        responder('error', 'Error al ejecutar la consulta de guardado: ' . $stmt->error);
    }

} else if (isset($_GET['action']) && $_GET['action'] === 'load_global') {
    // --- LÓGICA PARA CARGAR DISPONIBILIDAD GLOBAL (Para otras páginas como asignación) ---

    $sql = "SELECT nombre, tipo_contrato, disponibilidad_slots_json FROM disponibilidad";
    $resultado = $conn->query($sql);
    
    if ($resultado === false) {
        responder('error', 'Error en la consulta SQL: ' . $conn->error);
    }

    $disponibilidad_global = [];
    while($row = $resultado->fetch_assoc()) {
        $disponibilidad_global[$row['nombre']] = [
            'type' => $row['tipo_contrato'],
            // Decodifica el JSON de los slots, si no existe o es nulo, usa array vacío
            'disponibilidad' => json_decode($row['disponibilidad_slots_json'] ?? '[]', true) 
        ];
    }
    
    responder('ok', 'Disponibilidad global cargada.', $disponibilidad_global);

} else {
    // Solicitud no soportada
    responder('error', 'Método de solicitud no soportado.');
}

$conn->close();
?>