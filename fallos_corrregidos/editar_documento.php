<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar campos requeridos
    $required_fields = [
        'id_documento', 'destinatario', 'no_oficio', 'asunto', 
        'instruccion', 'fecha_del_oficio', 'fecha_limite', 'prioridad'
    ];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $_SESSION['error_message'] = "El campo $field es requerido.";
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit;
        }
    }

    // Recuperar y sanitizar datos
    $id_documento = trim($_POST['id_documento']);
    $destinatario = trim($_POST['destinatario']);
    $no_oficio = trim($_POST['no_oficio']);
    $asunto = trim($_POST['asunto']);
    $instruccion = trim($_POST['instruccion']);
    $fecha_del_oficio = trim($_POST['fecha_del_oficio']);
    $fecha_limite = trim($_POST['fecha_limite']);
    $prioridad = trim($_POST['prioridad']);
    $areas_adicionales = isset($_POST['areas_adicionales']) ? trim($_POST['areas_adicionales']) : 'no';

    // Obtener información completa del nuevo destinatario
    $query_usuario = "SELECT id_usuario, id_area FROM usuarios WHERE nombre_usuario = ?";
    $stmt_usuario = $link->prepare($query_usuario);
    
    if (!$stmt_usuario) {
        $_SESSION['error_message'] = "Error al preparar la consulta de usuario: " . $link->error;
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit;
    }

    $stmt_usuario->bind_param("s", $destinatario);
    $stmt_usuario->execute();
    $result_usuario = $stmt_usuario->get_result();
    
    if ($result_usuario->num_rows == 0) {
        $_SESSION['error_message'] = "Destinatario no encontrado.";
        $stmt_usuario->close();
        $link->close();
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit;
    }

    $nuevo_destinatario = $result_usuario->fetch_assoc();
    $id_area_destinatario = $nuevo_destinatario['id_area'];
    $id_usuario_destinatario = $nuevo_destinatario['id_usuario'];
    $stmt_usuario->close();

    // Actualizar el documento en la base de datos
    $query = "UPDATE documentos SET 
              destinatario = ?,
              no_oficio = ?,
              asunto = ?,
              instruccion = ?,
              fecha_del_oficio = ?,
              fecha_limite = ?,
              prioridad = ?,
              areas_adicionales = ?,
              area_destino = ?,
              id_usuario = ?  /* Actualizamos el ID del usuario */
              WHERE id_documento = ?";
    
    $stmt = $link->prepare($query);
    
    if (!$stmt) {
        $_SESSION['error_message'] = "Error al preparar la consulta de actualización: " . $link->error;
        $link->close();
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit;
    }

    // Vincular parámetros (10 strings y 1 integer)
    $stmt->bind_param(
        "sssssssssii", 
        $destinatario,
        $no_oficio,
        $asunto,
        $instruccion,
        $fecha_del_oficio,
        $fecha_limite,
        $prioridad,
        $areas_adicionales,
        $id_area_destinatario,
        $id_usuario_destinatario,  // Nuevo ID de usuario
        $id_documento
    );

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Documento actualizado correctamente. Destinatario cambiado a: " . $destinatario;
    } else {
        $_SESSION['error_message'] = "Error al actualizar el documento: " . $stmt->error;
    }
    
    $stmt->close();
    $link->close();
    
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit;
} else {
    header("Location: index.php");
    exit;
}
?>