<?php
session_start();
require_once "config.php";

header('Content-Type: application/json');

if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}
if ($_SESSION["privilegio"] != "admin") {
    // No es administrador
    header("Location: acceso_denegado.php"); // Puedes crear esta página con un mensaje personalizado
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_documento'])) {
    $id_documento = $_POST['id_documento'];
    
    $query = "SELECT * FROM documentos WHERE id_documento = ?";
    $stmt = $link->prepare($query);
    $stmt->bind_param("i", $id_documento);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $documento = $result->fetch_assoc();
        echo json_encode(['success' => true, 'documento' => $documento]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Documento no encontrado']);
    }
    
    $stmt->close();
    $link->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Solicitud inválida']);
}
?>