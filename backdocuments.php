<?php
session_start();
require_once "config.php";

// Verificar si el usuario está autenticado
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$id_usuario = $_SESSION['id_usuario'];

// Consulta SQL para obtener los documentos devueltos
$query = "
    SELECT s.id_seguimiento, s.folio, d.nombre_archivo AS documento_original, 
           s.respuesta, s.fecha_seguimiento, s.nombre_archivo AS documento_devuelto
    FROM seguimiento s
    JOIN documentos d ON s.folio = d.id_documento
    WHERE s.remitente = ?";


// Preparar la consulta
$stmt = $link->prepare($query);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
$link->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento de documentos</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">

</head>
<body>
    <!-- Barra de navegación -->
    <?php include 'navbar.php'; ?>

    <div class="container">
        <h1 class="mt-4">Seguimiento de documentos</h1>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="thead-dark">
                    <tr>
                        <th>ID Documento</th>
                        <th>Documento Original</th>
                        <th>Respuesta</th>
                        <th>Fecha de Seguimiento</th>
                        <th>Evidencia</th>
                        <th>Reintentar envío</th> <!-- NUEVA COLUMNA -->
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                            <td><?php echo htmlspecialchars($row['folio']); ?></td>
                            <td><?php echo htmlspecialchars($row['documento_original']); ?></td>
                            <td><?php echo htmlspecialchars($row['respuesta']); ?></td>
                            <td><?php echo htmlspecialchars($row['fecha_seguimiento']); ?></td>
                            <td>
                                <a href="devueltos/<?php echo htmlspecialchars($row['documento_devuelto']); ?>" target="_blank">
                                    <?php echo htmlspecialchars($row['documento_devuelto']); ?>
                                </a>
                            </td>
                            <td>
                                    <!-- Botón para reenviar documento -->
                                    <a href="upload.php?folio=<?php echo $row['folio']; ?>" 
                                       class="btn btn-primary">
                                       Reenviar Documento
                                    </a>
                            </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No hay documentos devueltos.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>