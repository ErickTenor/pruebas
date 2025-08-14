<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Verifica si el usuario ha iniciado sesión; si no, redirige a login.php
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}
if ($_SESSION["privilegio"] !== "admin") {
    header("Location: acceso_denegado.php");
    exit;
}

require_once "config.php";
$documento_data = null;

if (isset($_GET['folio'])) {
    $folio = $_GET['folio'];
    $query_documento = "SELECT * FROM documentos WHERE id_documento = ?";
    $stmt_documento  = $link->prepare($query_documento);
    $stmt_documento->bind_param("i", $folio);
    $stmt_documento->execute();
    $result_documento = $stmt_documento->get_result();
    if ($result_documento->num_rows > 0) {
        $documento_data = $result_documento->fetch_assoc();
    }
    $stmt_documento->close();
}

if (isset($_POST['submit'])) {
    // Campos obligatorios + al menos un archivo
    if (
        empty($_POST['destinatario']) ||
        empty($_POST['oficio']) ||
        empty($_POST['asunto']) ||
        empty($_POST['instruccion']) ||
        empty($_POST['prioridad']) ||
        empty($_POST['fecha_limite']) ||
        empty($_POST['fecha_recibido']) ||
        empty($_POST['fecha_del_oficio']) ||
        //NUEVOS CAMPOS PARA REMITENTE Y DESTINATARIO DEL OFICIO
        empty($_POST['remitente_oficio']) ||
        empty($_POST['destinatario_oficio']) ||

        empty($_FILES['files']['name'][0])
        

    ) {
        echo '<div class="alert alert-danger">Error: Todos los campos son obligatorios y se debe adjuntar al menos un documento.</div>';
    } else {
        // Variables
        $remitente          = $_SESSION["nombre_usuario"];
        $destinatario       = $_POST['destinatario'];
        $oficio             = $_POST['oficio'];
        $asunto             = $_POST['asunto'];
        $instruccion        = $_POST['instruccion'];
        $fecha_limite       = $_POST['fecha_limite'];
        $fecha_recibido     = $_POST['fecha_recibido'];
        $fecha_del_oficio   = $_POST['fecha_del_oficio'];
        $areas_adicionales  = $_POST['areas_adicionales'];
        $estatus            = "turnado";
        $prioridad          = $_POST['prioridad'];
        //NUEVOS CAMPOS PARA REMITENTE Y DESTINATARIO DEL OFICIO
        $remitente_oficio    = trim($_POST['remitente_oficio']);
        $destinatario_oficio = trim($_POST['destinatario_oficio']);

        // Destinatario → id_usuario + id_area
        $query_usuario = "SELECT id_usuario, id_area FROM usuarios WHERE nombre_usuario = ?";
        $stmt_usuario  = $link->prepare($query_usuario);
        $stmt_usuario->bind_param("s", $destinatario);
        $stmt_usuario->execute();
        $usuario       = $stmt_usuario->get_result()->fetch_assoc();
        $id_usuario           = $usuario['id_usuario'];
        $id_area_destinatario = $usuario['id_area'];
        $stmt_usuario->close();

        // Remitente → id_usuario
        $query_rem = "SELECT id_usuario FROM usuarios WHERE nombre_usuario = ?";
        $stmt_rem  = $link->prepare($query_rem);
        $stmt_rem->bind_param("s", $remitente);
        $stmt_rem->execute();
        $rem_data  = $stmt_rem->get_result()->fetch_assoc();
        if (!$rem_data) {
            die("Error: No se encontró el usuario remitente.");
        }
        $id_remitente = $rem_data['id_usuario'];
        $stmt_rem->close();

        // Preparar INSERT (19 columnas ⇄ 19 placeholders)
        $sql = "INSERT INTO documentos (
            no_oficio, remitente, destinatario, nombre_archivo, asunto, instruccion, tamano_archivo,
            fecha_limite, fecha_subida, fecha_recibido, fecha_del_oficio, area_destino, areas_adicionales,
            estatus, id_usuario, id_remitente, prioridad, remitente_oficio, destinatario_oficio
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

        $stmt = $link->prepare($sql);
        if (!$stmt) {
            die('Error en la consulta: ' . $link->error);
        }

        // **** BLOQUE MODIFICADO: validación de extensiones ****
        $allowed_exts = ['pdf','jpg','jpeg','png','webp','xlsx','xls'];
        $countfiles   = count($_FILES['files']['name']);

        for ($i = 0; $i < $countfiles; $i++) {
            $filename    = $_FILES['files']['name'][$i];
            $tmp_name    = $_FILES['files']['tmp_name'][$i];
            $filesize    = $_FILES['files']['size'][$i];
            $file_ext    = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $target_file = 'subidas/' . $filename;

            if (!in_array($file_ext, $allowed_exts, true)) {
                echo "<div class='alert alert-warning'>
                        Omitido ‘{$filename}’: extensión .{$file_ext} no permitida.
                      </div>";
                continue;
            }

            if (!move_uploaded_file($tmp_name, $target_file)) {
                echo "<div class='alert alert-danger'>
                        Error al mover ‘{$filename}’ a subidas/.
                      </div>";
                continue;
            }

            $fecha_subida = date('Y-m-d');
            $stmt->bind_param(
                'sssssssssssssssssss',
                $oficio,
                $remitente,
                $destinatario,
                $filename,
                $asunto,
                $instruccion,
                $filesize,            // lo pasamos como string; si luego quieres, usa 'i'
                $fecha_limite,
                $fecha_subida,
                $fecha_recibido,
                $fecha_del_oficio,
                $id_area_destinatario, // idem: podría ser 'i' más adelante
                $areas_adicionales,
                $estatus,
                $id_usuario,
                $id_remitente,
                $prioridad,
                $remitente_oficio,
                $destinatario_oficio
            );


            if ($stmt->execute()) {
                echo "<div class='alert alert-success'>
                        Documento ‘{$filename}’ subido y registrado correctamente.
                      </div>";
            } else {
                echo "<div class='alert alert-danger'>
                        Error al guardar ‘{$filename}’: {$stmt->error}
                      </div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cargar documentos</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <div class="container mt-4">
        <div class="alert alert-primary">
            <h4>Cargar documento</h4>
        </div>

        <div class="card mb-4">
            <div class="card-header">Datos</div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data">
                    <!-- Turnado a -->
                    <div class="form-group">
                        <label for="destinatario">Turnado a:</label>
                        <select class="form-control" id="destinatario" name="destinatario">
                            <?php
                            $res = $link->query("SELECT nombre_usuario FROM usuarios");
                            while ($row = $res->fetch_assoc()) {
                                echo "<option>{$row['nombre_usuario']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <!-- Oficio -->
                    <div class="form-group">
                        <label for="oficio">Número de oficio:</label>
                        <input type="text" class="form-control" id="oficio" name="oficio"
                            value="<?= isset($documento_data) ? htmlspecialchars($documento_data['no_oficio']) : '' ?>"
                            required>
                    </div>
                    <!-- Asunto -->
                    <div class="form-group">
                        <label for="asunto">Asunto:</label>
                        <input type="text" class="form-control" id="asunto" name="asunto"
                            value="<?= isset($documento_data) ? htmlspecialchars($documento_data['asunto']) : '' ?>"
                            required>
                    </div>
                    <!-- Instrucción -->
                    <div class="form-group">
                        <label for="instruccion">Instrucción:</label>
                        <input type="text" class="form-control" id="instruccion" name="instruccion"
                            value="<?= isset($documento_data) ? htmlspecialchars($documento_data['instruccion']) : '' ?>"
                            required>
                    </div>
                    <!-- Prioridad -->
                    <div class="form-group">
                        <label for="prioridad">Prioridad:</label>
                        <select class="form-control" id="prioridad" name="prioridad">
                            <option value="Alta">Alta</option>
                            <option value="Media" selected>Media</option>
                            <option value="Baja">Baja</option>
                        </select>
                    </div>
                    

                    <!-- Remitente del oficio (NUEVO) -->
                    <div class="form-group">
                        <label for="remitente_oficio">Remitente del oficio:</label>
                        <input type="text" class="form-control" id="remitente_oficio" name="remitente_oficio"
                            value="<?= isset($documento_data) ? htmlspecialchars($documento_data['remitente_oficio']) : '' ?>"
                            required>
                    </div>

                    <!-- Destinatario del oficio (NUEVO) -->
                    <div class="form-group">
                        <label for="destinatario_oficio">Destinatario del oficio:</label>
                        <input type="text" class="form-control" id="destinatario_oficio" name="destinatario_oficio"
                            value="<?= isset($documento_data) ? htmlspecialchars($documento_data['destinatario_oficio']) : '' ?>"
                            required>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header">Detalles del oficio</div>
                        <div class="card-body">
                            <!-- Fecha límite -->
                            <div class="form-group">
                                <label for="fecha_limite">Fecha límite:</label>
                                <input type="date" class="form-control" id="fecha_limite" name="fecha_limite"
                                    value="<?= isset($documento_data) ? htmlspecialchars($documento_data['fecha_limite']) : '' ?>"
                                    required>
                            </div>
                            <!-- Fecha del oficio -->
                            <div class="form-group">
                                <label for="fecha_del_oficio">Fecha del oficio:</label>
                                <input type="date" class="form-control" id="fecha_del_oficio"
                                    name="fecha_del_oficio"
                                    value="<?= isset($documento_data) ? htmlspecialchars($documento_data['fecha_del_oficio']) : '' ?>"
                                    required>
                            </div>
                            <!-- Fecha recibido -->
                            <div class="form-group">
                                <label for="fecha_recibido">Fecha de recibido:</label>
                                <input type="date" class="form-control" id="fecha_recibido" name="fecha_recibido"
                                    value="<?= isset($documento_data) ? htmlspecialchars($documento_data['fecha_recibido']) : '' ?>"
                                    required>
                            </div>
                            <!-- Áreas adicionales -->
                            <div class="form-group">
                                <label for="areas_adicionales">Áreas adicionales:</label>
                                <select class="form-control" id="areas_adicionales"
                                    name="areas_adicionales">
                                    <option value="no">No</option>
                                    <?php
                                    $res2 = $link->query("SELECT id_area, nombre_area FROM areas");
                                    while ($r = $res2->fetch_assoc()) {
                                        echo "<option value='{$r['id_area']}'>{$r['nombre_area']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Selector de archivos -->
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">Cargar</span>
                        </div>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="files" name="files[]"
                                multiple>
                            <label class="custom-file-label" for="files">Seleccione documentos...</label>
                        </div>
                    </div>
                    <script>
                    document.addEventListener("DOMContentLoaded", function() {
                        document.querySelector(".custom-file-input")
                            .addEventListener("change", function(e) {
                                let names = Array.from(e.target.files)
                                    .map(f => f.name)
                                    .join(", ");
                                this.nextElementSibling.textContent = names ||
                                    "Seleccione documentos...";
                            });
                    });
                    </script>

                    <button type="submit" name="submit" class="btn btn-primary">Subir</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
