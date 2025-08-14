<?php
session_start();
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recuperar datos enviados desde el formulario
    $id_documento = $_POST['id_documento'];
    $respuesta = $_POST['respuesta'];
    $fecha_seguimiento = date('Y-m-d');
    
    // Variables para el archivo (ahora opcional)
    $nombre_archivo = null;
    $tamano_archivo = null;
    
    // Procesar archivo solo si se subió uno
    if (isset($_FILES['archivo_devuelto']) && $_FILES['archivo_devuelto']['error'] == UPLOAD_ERR_OK) {
        $archivo_devuelto = $_FILES['archivo_devuelto'];
        $nombre_archivo = $archivo_devuelto['name'];
        $tamano_archivo = $archivo_devuelto['size'];
        $ruta_destino = 'devueltos/' . $nombre_archivo;
        
        if (!move_uploaded_file($archivo_devuelto['tmp_name'], $ruta_destino)) {
            echo "Error al mover el archivo devuelto.";
            exit;
        }
    }

    // Recuperar el id_area correspondiente al documento
    $sql_area = "SELECT area_destino FROM documentos WHERE id_documento = ?";
    $stmt_area = $link->prepare($sql_area);

    if (!$stmt_area) {
        die("Error al preparar consulta de id_area: " . $link->error);
    }

    $stmt_area->bind_param("i", $id_documento);
    $stmt_area->execute();
    $stmt_area->bind_result($id_area_bd);

    if (!$stmt_area->fetch()) {
        echo "No se encontró el área correspondiente al documento.";
        exit;
    }

    $stmt_area->close();

    // Insertar registro en la tabla "seguimiento" (ahora con archivo opcional)
    $query = "INSERT INTO seguimiento (folio, id_area, respuesta, fecha_seguimiento, nombre_archivo, tamano_archivo, remitente) 
              VALUES (?, ?, ?, ?, ?, ?, (SELECT id_remitente FROM documentos WHERE id_documento = ?))";

    $stmt = $link->prepare($query);

    if (!$stmt) {
        die("Error al preparar consulta de seguimiento: " . $link->error);
    }

    $stmt->bind_param(
        "iisssii",
        $id_documento,
        $id_area_bd,
        $respuesta,
        $fecha_seguimiento,
        $nombre_archivo,
        $tamano_archivo,
        $id_documento
    );

    if ($stmt->execute()) {
        header("Location: documents.php?success=1"); // Redirigir con mensaje de éxito
        exit;
    } else {
        echo "Error al registrar la devolución: " . $stmt->error;
    }

    $stmt->close();
    $link->close();
}
?>