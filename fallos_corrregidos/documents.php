<?php
session_start();

// Verifica si el usuario ha iniciado sesión; si no, redirige a la página de login.
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php";
$nombre_usuario = isset($_SESSION['nombre_usuario']) ? $_SESSION['nombre_usuario'] : 'Invitado';
$usuario_id = $_SESSION['id_usuario']; // Asumiendo que tienes el ID del usuario en la sesión


// Consulta para obtener los documentos asignados al usuario
$sql = "SELECT d.id_documento, d.nombre_archivo, d.asunto, d.instruccion, d.fecha_limite,
        DATEDIFF(d.fecha_limite, CURDATE()) AS dias_restantes,
        MAX(s.fecha_seguimiento) AS fecha_resolucion
        FROM documentos d
        LEFT JOIN seguimiento s ON d.id_documento = s.folio
        WHERE d.id_usuario = ?
        GROUP BY d.id_documento";

// Preparar la consulta
$stmt = $link->prepare($sql);

// Verificar si la preparación fue exitosa
if ($stmt === false) {
    die('Error en la preparación de la consulta: ' . $link->error);
}

// Vincular los parámetros
$stmt->bind_param("i", $usuario_id);
// Ejecutar la consulta

$stmt->execute();
// Obtener el resultado

$result = $stmt->get_result();

// Verificar si hay documentos
if ($result->num_rows > 0) {
    // Hay documentos asignados
    $documentos = $result->fetch_all(MYSQLI_ASSOC); // Obtener todos los resultados
} else {
    // No hay documentos asignados
    $documentos = [];
}

$stmt->close();
$link->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Documentos</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">

    <style>
#asunto {
    background-color: #72164b;
    color: white;
    border-color: #ccc;
}
#asunto:focus {
    background-color: #4f4f4f;
    color: white;
    border-color: #66afe9;
    box-shadow: none;
}
</style>

</head>
<body>

    <!-- Barra de navegación -->
    <?php include 'navbar.php'; ?>

    <!-- Mensaje de bienvenida -->
    <div class="welcome-message">
        <h1>Mis Documentos</h1>
    </div>

       <!-- Mostrar documentos -->
       <div class="container">
        <?php if (count($documentos) > 0): ?>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Asunto</th>
                        <th>Instrucción</th>
                        <th>Archivo</th>
                        <th>Acción</th>
                        <th>Días Restantes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documentos as $documento): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($documento['asunto']); ?></td>
                            <td><?php echo htmlspecialchars($documento['instruccion']); ?></td>
                            <td><?php echo htmlspecialchars($documento['nombre_archivo']); ?></td>
                            <td>
                                <!-- Botón para ver el documento -->
                                <a href="subidas/<?php echo htmlspecialchars($documento['nombre_archivo']); ?>" target="_blank" class="btn btn-primary">Ver Documento</a>
                            </td>
                            <td>
                                <?php if (!empty($documento['fecha_resolucion'])): ?>
                                    <span class="badge badge-info">
                                        Resuelto el <?php echo date('d/m/Y', strtotime($documento['fecha_resolucion'])); ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="badge <?php 
                                    if ($documento['dias_restantes'] <= 5) {
                                        echo 'badge-danger'; // Rojo para días vencidos o 0
                                        } else if ($documento['dias_restantes'] <= 10) {
                                            echo 'badge-warning'; // Amarillo para 1-5 días restantes
                                            } else {
                                                echo 'badge-success'; // Verde para más de 5 días restantes
                                                }
                                                ?>">
                                                <?php echo $documento['dias_restantes'] > 0 
                                                ? $documento['dias_restantes'] . " días" 
                                                : abs($documento['dias_restantes']) . " días vencidos"; ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button 
                                class="btn btn-warning btn-sm regresar-documento" 
                                data-id="<?php echo $documento['id_documento']; ?>" 
                                data-asunto="<?php echo htmlspecialchars($documento['asunto']); ?>"
                                data-toggle="modal" 
                                data-target="#devolverModal">
                                Regresar Documento
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No tienes documentos asignados.</p>
        <?php endif; ?>
    </div>

    <!-- Modal -->
<div class="modal fade" id="devolverModal" tabindex="-1" role="dialog" aria-labelledby="devolverModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="devolverFormulario" method="post" enctype="multipart/form-data" action="devolver.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="devolverModalLabel">Devolver Documento</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_documento" id="id_documento">
                    <div class="form-group">
                        <label for="asunto">Asunto:</label>
                        <input type="text" class="form-control" id="asunto" name="asunto" readonly>
                    </div>
                    <div class="form-group">
                        <label for="respuesta">Respuesta:</label>
                        <textarea class="form-control" id="respuesta" name="respuesta" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="archivo_devuelto">Subir archivo:</label>
                        <input type="file" class="form-control-file" id="archivo_devuelto" name="archivo_devuelto">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Devolver Documento</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</div>


    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).on('click', '.regresar-documento', function () {
        const idDocumento = $(this).data('id');
        const asunto = $(this).data('asunto');
        $('#id_documento').val(idDocumento);
        $('#asunto').val(asunto);
    });
</script>
    

</body>
</html>