<?php
// Configura la respuesta como JSON
header("Content-Type: application/json");

// Incluye la conexión a la base de datos (debe definir $conn)
include 'db_connection.php'; 
// Asume que db_connection.php usa la configuración de db_config.php

try {
    // Consulta SQL para obtener la disponibilidad de TODOS los profesores
    $sql = "SELECT nombre, tipo_contrato, disponibilidad_slots_json FROM disponibilidad";
    
    $resultado = $conn->query($sql);
    
    if ($resultado === false) {
        throw new Exception("Error en la consulta SQL: " . $conn->error);
    }

    $disponibilidad_global = [];
    while($row = $resultado->fetch_assoc()) {
        // Usa el nombre como clave y decodifica el JSON de disponibilidad
        $disponibilidad_global[$row['nombre']] = [
            'type' => $row['tipo_contrato'],
            // Decodifica el JSON de los slots, si no existe o es nulo, usa array vacío
            'disponibilidad' => json_decode($row['disponibilidad_slots_json'] ?? '[]', true) 
        ];
    }
    
    // Devolver la disponibilidad global en formato JSON
    echo json_encode(['status' => 'ok', 'data' => $disponibilidad_global]); 

} catch (Exception $e) {
    // Manejo de errores
    echo json_encode(['status' => 'error', 'mensaje' => 'Error al cargar la disponibilidad global: ' . $e->getMessage()]);
}

$conn->close();
?>