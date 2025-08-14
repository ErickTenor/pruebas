<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Verifica si el usuario ha iniciado sesión; si no, redirige a la página de login.
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}
if ($_SESSION["privilegio"] != "admin") {
    // No es administrador
    header("Location: acceso_denegado.php"); // Puedes crear esta página con un mensaje personalizado
    exit;
}
// Archivo de conexión a la base de datos
require_once "config.php";

$documento_data = null;


if (isset($_GET['folio'])) {
    $folio = $_GET['folio'];
    
    // Consulta para obtener los datos del documento original
    $query_documento = "SELECT * FROM documentos WHERE id_documento = ?";
    $stmt_documento = $link->prepare($query_documento);
    $stmt_documento->bind_param("i", $folio);
    $stmt_documento->execute();
    $result_documento = $stmt_documento->get_result();
    
    if ($result_documento->num_rows > 0) {
        $documento_data = $result_documento->fetch_assoc();
    }
    $stmt_documento->close();
}

if (isset($_POST['submit'])) {
    // Verificar que todos los campos estén llenos
    if (
        empty($_POST['destinatario']) ||
        empty($_POST['oficio']) ||
        empty($_POST['asunto']) ||
        empty($_POST['instruccion']) ||
        empty($_POST['prioridad']) ||
        empty($_POST['fecha_limite']) ||
        empty($_POST['fecha_recibido']) ||
        empty($_POST['fecha_del_oficio']) ||
        empty($_FILES['files']['name'][0]) // Verifica que se haya subido al menos un archivo
    ) {
        echo '<div class="alert alert-danger" role="alert">Error: Todos los campos son obligatorios y se debe adjuntar al menos un documento.</div>';
    } else {
        // Variables del formulario
        $remitente = $_SESSION["nombre_usuario"];
        $destinatario = $_POST['destinatario'];
        $oficio = $_POST['oficio'];
        $asunto = $_POST['asunto'];
        $instruccion = $_POST['instruccion'];
        $fecha_limite = $_POST['fecha_limite'];
        $fecha_recibido = $_POST['fecha_recibido'];
        $fecha_del_oficio = $_POST['fecha_del_oficio'];
        $areas_adicionales = $_POST['areas_adicionales'];
        $estatus = "turnado";
        $prioridad = $_POST['prioridad'];

        // Obtener el id_usuario del destinatario
        $query_usuario = "SELECT id_usuario, id_area FROM usuarios WHERE nombre_usuario = ?";
        $stmt_usuario = $link->prepare($query_usuario);
        $stmt_usuario->bind_param("s", $destinatario);
        $stmt_usuario->execute();
        $result_usuario = $stmt_usuario->get_result();
        $usuario = $result_usuario->fetch_assoc();
        $id_usuario = $usuario['id_usuario']; 
        $id_area_destinatario = $usuario['id_area']; 

        // Obtener el id_usuario del remitente
        $query_remitente = "SELECT id_usuario FROM usuarios WHERE nombre_usuario = ?";
        $stmt_remitente = $link->prepare($query_remitente);
        $stmt_remitente->bind_param("s", $remitente);
        $stmt_remitente->execute();
        $result_remitente = $stmt_remitente->get_result();
        $remitente_data = $result_remitente->fetch_assoc();

        if ($remitente_data) {
            $id_remitente = $remitente_data['id_usuario']; 
        } else {
            die("Error: No se encontró el usuario remitente.");
        }

        $stmt_remitente->close();

        // Cantidad de archivos
        $countfiles = count($_FILES['files']['name']);

        // Declaración preparada de la consulta SQL
        $query = "INSERT INTO documentos 
        (no_oficio, remitente, destinatario, nombre_archivo, asunto, instruccion, tamano_archivo, fecha_limite, fecha_subida, fecha_recibido, fecha_del_oficio, area_destino, areas_adicionales, estatus, id_usuario, id_remitente, prioridad) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $statement = $link->prepare($query);

        if ($statement === false) {
            die('Error en la consulta: ' . $link->error);
        }

        // Bucle de archivos
        for ($i = 0; $i < $countfiles; $i++) {
            // Extraer el nombre del archivo
            $filename = $_FILES['files']['name'][$i];

            // Designar carpeta de subida
            $target_file = 'subidas/' . $filename;

            // Obtener la extensión del archivo
            $file_extension = pathinfo($target_file, PATHINFO_EXTENSION);
            $file_extension = strtolower($file_extension);

            // Validación de archivos
            if ($file_extension === 'pdf' ||
                $file_extension === 'jpg' ||
                $file_extension === 'jpeg' ||
                $file_extension === 'png' ||                
                $file_extension === 'webp') {
                // Subir archivo al servidor
                if (move_uploaded_file($_FILES['files']['tmp_name'][$i], $target_file)) {
                    // Obtener el tamaño del archivo
                    $filesize = $_FILES['files']['size'][$i];

                    // Fecha actual (fecha de subida)
                    $fecha_subida = date('Y-m-d');

                    // Ejecutar consulta MySQL para insertar el documento en la base de datos
                    $statement->bind_param(
                        'sssssssssssssssss',
                        $oficio,
                        $remitente,
                        $destinatario,
                        $filename,
                        $asunto,
                        $instruccion,
                        $filesize,
                        $fecha_limite,
                        $fecha_subida,
                        $fecha_recibido,
                        $fecha_del_oficio,
                        $id_area_destinatario,
                        $areas_adicionales,
                        $estatus,
                        $id_usuario,
                        $id_remitente,
                        $prioridad
                    );

                    if (!$statement->execute()) {
                        echo '<div class="alert alert-danger" role="alert">Error al ejecutar la consulta: ' . $statement->error . '</div>';
                    } else {
                        echo '<div class="alert alert-success" role="alert">Documento cargado correctamente.</div>';
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cargar documentos PDF</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="alert alert-primary" role="alert">
            <h4>Cargar documento</h4>
        </div>
        <?php 
        
        if (isset($respuesta)) {
            echo '<div class="alert alert-success" role="alert">' . $respuesta . '</div>';
        } ?>

        <div class="card">
            <div class="card-header">Datos</div>
            <div class="card-body">
                <form method="post" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="destinatario">Turnado a:</label>
                    <select class="form-control" id="destinatario" name="destinatario">
                        <?php
                        // Consultar los usuarios de la base de datos
                        $query = "SELECT id_usuario, nombre_usuario FROM usuarios";
                        $result = $link->query($query);

                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                               echo "<option value='" . $row['nombre_usuario'] . "'>" . $row['nombre_usuario'] . "</option>";
                            }
                        }
                        ?>
                    </select>
               </div>

               <div class="form-group">
                    <label for="oficio">Número de oficio:</label>
                    <input type="text" class="form-control" id="oficio" name="oficio" 
                    value="<?php echo isset($documento_data) ? htmlspecialchars($documento_data['no_oficio']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="asunto">Asunto:</label>
                    <input type="text" class="form-control" id="asunto" name="asunto" 
                    value="<?php echo isset($documento_data) ? htmlspecialchars($documento_data['asunto']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="instruccion">Instrucción:</label>
                    <input type="text" class="form-control" id="instruccion" name="instruccion"
                    value="<?php echo isset($documento_data) ? htmlspecialchars($documento_data['instruccion']) : ''; ?>" required>
                </div>
                    <div class="form-group">
                        <label for="prioridad">Prioridad:</label>
                        <select class="form-control" id="prioridad" name="prioridad">
                            <option value="Alta">Alta</option>
                            <option value="Media" selected>Media</option>
                            <option value="Baja">Baja</option>
                        </select>
                    </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Detalles del oficio</div>
            <div class="card-body">
                    <div class="form-group">
                        <label for="fecha_limite">Fecha límite:</label>
                        <input type="date" class="form-control" id="fecha_limite" name="fecha_limite"
                        value="<?php echo isset($documento_data) ? htmlspecialchars($documento_data['fecha_limite']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="fecha_del_oficio">Fecha del oficio:</label>
                        <input type="date" class="form-control" id="fecha_del_oficio" name="fecha_del_oficio"
                        value="<?php echo isset($documento_data) ? htmlspecialchars($documento_data['fecha_del_oficio']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="fecha_recibido">Fecha de recibido:</label>
                        <input type="date" class="form-control" id="fecha_recibido" name="fecha_recibido"
                        value="<?php echo isset($documento_data) ? htmlspecialchars($documento_data['fecha_recibido']) : ''; ?>" required>
                    </div>
                   

                    <div class="form-group">
                        <label for="areas_adicionales">Áreas adicionales:</label>
                        <select class="form-control" id="areas_adicionales" name="areas_adicionales">
                            <option value="no">No</option>
                            <?php
                            // Consultar las áreas de la base de datos
                            $query = "SELECT id_area, nombre_area FROM areas";
                            $result = $link->query($query);

                            if ($result->num_rows > 0) {
                               while ($row = $result->fetch_assoc()) {
                                    echo "<option value='" . $row['id_area'] . "'>" . $row['nombre_area'] . "</option>";
                               }
                            }
                            ?>
                        </select>
                    </div>

                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text" id="inputGroupFileAddon01">Cargar</span>
                        </div>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="inputGroupFile01" name="files[]" multiple />
                            <label class="custom-file-label" for="inputGroupFile01">Seleccione documentos...</label>
                        </div>
                    </div>
                    <script>
                    document.addEventListener("DOMContentLoaded", function() {
                        document.querySelector(".custom-file-input").addEventListener("change", function(event) {
                            let fileName = Array.from(event.target.files).map(file => file.name).join(", ");
                            let label = event.target.nextElementSibling;
                            label.textContent = fileName || "Seleccione documentos...";
                        });
                        });
                    </script>
                    <input type="submit" name="submit" class="btn btn-primary" value="Subir">
                </form>
            </div>
        </div>
    </div>

    
</body>
</html>