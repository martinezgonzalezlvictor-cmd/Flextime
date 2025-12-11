<?php
header('Content-Type: application/json');

// Incluir el archivo de conexión y funciones
include 'db_connection.php';

// Consulta SQL para seleccionar todos los profesores (solo nombre y datos necesarios)
$sql = "SELECT nombre FROM profesores ORDER BY nombre ASC";

$resultado = $conn->query($sql);

$profesores = [];

if ($resultado && $resultado->num_rows > 0) {
    // Recorrer los resultados
    while($fila = $resultado->fetch_assoc()) {
        $profesores[] = $fila; // Agrega el objeto {nombre: "..."}
    }
    
    // Devolver la lista de profesores con éxito
    echo json_encode(['status' => 'ok', 'profesores' => $profesores]);
} else {
    // Manejar el caso donde no hay profesores
    echo json_encode(['status' => 'ok', 'mensaje' => 'No se encontraron profesores.', 'profesores' => []]);
}

$conn->close();
?>