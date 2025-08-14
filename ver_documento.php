<?php
require_once "config.php";

// Obtener el id del documento desde la URL
if (isset($_GET['id'])) {
    $id_documento = $_GET['id'];

    // Consulta para obtener los detalles del documento
    $sql = "SELECT * FROM documentos WHERE id_documento = ?";
    $stmt = $link->prepare($sql);
    $stmt->bind_param("i", $id_documento);
    $stmt->execute();
    $result = $stmt->get_result();

    // Verificar si el documento existe
    if ($result->num_rows > 0) {
        $documento = $result->fetch_assoc();
    } else {
        echo "Documento no encontrado.";
        exit;
    }
} else {
    echo "No se especificó un documento.";
    exit;
}


?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Documento</title>
</head>
<body>
    <h1>Ver Documento</h1>
    <p><strong>Nombre:</strong> <?php echo $documento['nombre_archivo']; ?></p>
    <p><strong>Asunto:</strong> <?php echo $documento['asunto']; ?></p>

   
    <a href="subidas/<?php echo $documento['nombre_archivo']; ?>" target="_blank">Ver el archivo</a>
</body>
</html>
