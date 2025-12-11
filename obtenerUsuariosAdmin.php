<?php
// obtenerUsuariosAdmin.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 

include 'db_connection.php'; // Incluye la conexión y funciones auxiliares

$sql = "SELECT id, nombre, usuario, created_at FROM usuarios_admin ORDER BY created_at DESC";
$result = $conn->query($sql);

$usuarios = array();

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Formatea la fecha para mejor lectura en la tabla
        $timestamp = strtotime($row['created_at']);
        $row['fecha_registro'] = date('d/m/Y H:i', $timestamp);
        
        // No enviamos el 'id' a menos que sea necesario para la eliminación
        unset($row['created_at']); 
        
        $usuarios[] = $row;
    }
}

// Devolver el array de usuarios como JSON
echo json_encode($usuarios);

$conn->close();
?>