<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 

include 'db_connection.php';

// Esta consulta obtiene los campos necesarios para la tabla CRUD
$sql = "SELECT nombre, usuario, tipo_contrato, materias, img FROM profesores ORDER BY nombre ASC";
$result = $conn->query($sql);

$profesores = array();

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Convertir la cadena de materias separada por comas de nuevo a un array para el JS
        $row['materias'] = explode(', ', $row['materias']);
        
        $profesores[] = $row;
    }
}

// Devolver el array de profesores como JSON
echo json_encode($profesores);

$conn->close();
?>