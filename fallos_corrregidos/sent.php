<?php


session_start();
require_once "config.php";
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
$nombre_usuario = $_SESSION['nombre_usuario'];
$usuario_id = $_SESSION['id_usuario'];

// lista de usuarios y áreas
$usuarios = $link->query("SELECT id_usuario, nombre_usuario FROM usuarios")->fetch_all(MYSQLI_ASSOC);
$areas = $link->query("SELECT id_area, nombre_area FROM areas")->fetch_all(MYSQLI_ASSOC);

// Lista de meses en letras
$meses = [
    1 => "Enero", 2 => "Febrero", 3 => "Marzo", 4 => "Abril",
    5 => "Mayo", 6 => "Junio", 7 => "Julio", 8 => "Agosto",
    9 => "Septiembre", 10 => "Octubre", 11 => "Noviembre", 12 => "Diciembre"
];

// Años desde la base de datos
$consulta_anios = $link->query("
    SELECT DISTINCT YEAR(fecha_subida) AS anio FROM documentos 
    UNION 
    SELECT DISTINCT YEAR(fecha_del_oficio) AS anio FROM documentos 
    ORDER BY anio DESC
");

$anios = $consulta_anios->fetch_all(MYSQLI_ASSOC);

// Valores de los filtros
$filtro_anio_subida_env = isset($_GET['anio_subida_env']) ? $_GET['anio_subida_env'] : '';
$filtro_mes_subida_env = isset($_GET['mes_subida_env']) ? $_GET['mes_subida_env'] : '';
$filtro_anio_oficio_env = isset($_GET['anio_oficio_env']) ? $_GET['anio_oficio_env'] : '';
$filtro_mes_oficio_env = isset($_GET['mes_oficio_env']) ? $_GET['mes_oficio_env'] : '';
$filtro_usuario_env = isset($_GET['usuario_env']) ? $_GET['usuario_env'] : '';
$filtro_prioridad = isset($_GET['prioridad_env']) ? $_GET['prioridad_env'] : '';

$sql_enviados = "SELECT d.id_documento, d.nombre_archivo, d.asunto, d.destinatario, d.fecha_subida, d.fecha_del_oficio, a.nombre_area, d.prioridad
                 FROM documentos d 
                 JOIN areas a ON d.area_destino = a.id_area
                 WHERE d.id_remitente = ?";
$params = ["i", $usuario_id];

if ($filtro_anio_subida_env) {
    $sql_enviados .= " AND YEAR(d.fecha_subida) = ?";
    $params[0] .= "i";
    $params[] = $filtro_anio_subida_env;
}
if ($filtro_mes_subida_env) {
    $sql_enviados .= " AND MONTH(d.fecha_subida) = ?";
    $params[0] .= "i";
    $params[] = $filtro_mes_subida_env;
}
if ($filtro_anio_oficio_env) {
    $sql_enviados .= " AND YEAR(d.fecha_del_oficio) = ?";
    $params[0] .= "i";
    $params[] = $filtro_anio_oficio_env;
}
if ($filtro_mes_oficio_env) {
    $sql_enviados .= " AND MONTH(d.fecha_del_oficio) = ?";
    $params[0] .= "i";
    $params[] = $filtro_mes_oficio_env;
}
if ($filtro_usuario_env) {
    $sql_enviados .= " AND d.destinatario = ?";
    $params[0] .= "s";
    $params[] = $filtro_usuario_env;
}
if ($filtro_prioridad) {
    $sql_enviados .= " AND d.prioridad = ?";
    $params[0] .= "s";
    $params[] = $filtro_prioridad;
}

$sql_enviados .= " ORDER BY d.fecha_subida DESC";

$stmt = $link->prepare($sql_enviados);
$stmt->bind_param(...$params);
$stmt->execute();
$documentos_enviados = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (isset($_SESSION['success_message'])) {
    echo '<div class="alert alert-success">' . $_SESSION['success_message'] . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    echo '<div class="alert alert-danger">' . $_SESSION['error_message'] . '</div>';
    unset($_SESSION['error_message']);
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cargar documentos PDF</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
    <?php include 'navbar.php'; ?>


            <!-- Documentos Enviados -->
        <div class="col-md-8 mx-auto">
            <!-- Filtro Documentos Enviados -->
            <div class="filtro-container text-center mb-3">
                <h5>Filtrar Documentos Enviados</h5>
                <form method="GET" class="form-inline justify-content-center">
                    <select name="anio_subida_env" class="form-control mx-1">
                        <option value="">Año Subida</option>
                        <?php foreach ($anios as $anio) echo "<option value='{$anio['anio']}'>{$anio['anio']}</option>"; ?>
                    </select>
                    <select name="mes_subida_env" class="form-control mx-1">
                        <option value="">Mes Subida</option>
                        <?php foreach ($meses as $num => $mes) echo "<option value='{$num}'>{$mes}</option>"; ?>
                    </select>

                    <select name="anio_oficio_env" class="form-control mx-1">
                        <option value="">Año del Oficio</option>
                        <?php foreach ($anios as $anio) echo "<option value='{$anio['anio']}'>{$anio['anio']}</option>"; ?>
                    </select>
                    <select name="mes_oficio_env" class="form-control mx-1">
                        <option value="">Mes del Oficio</option>
                        <?php foreach ($meses as $num => $mes) echo "<option value='{$num}'>{$mes}</option>"; ?>
                    </select>
                    <select name="prioridad_env" class="form-control mx-1">
                        <option value="" <?php if (!isset($filtro_prioridad) || $filtro_prioridad == "") echo "selected"; ?>>Prioridad</option>
                        <option value="Alta" <?php if (isset($filtro_prioridad) && $filtro_prioridad == "Alta") echo "selected"; ?>>Alta</option>
                        <option value="Media" <?php if (isset($filtro_prioridad) && $filtro_prioridad == "Media") echo "selected"; ?>>Media</option>
                        <option value="Baja" <?php if (isset($filtro_prioridad) && $filtro_prioridad == "Baja") echo "selected"; ?>>Baja</option>
                    </select>


                    <button type="submit" class="btn btn-primary mx-1">Filtrar</button>
                </form>
            </div>

            <!-- Tabla Documentos Enviados -->
            <div class="table-responsive">
                <h3 class="text-center">Documentos Enviados</h3>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th class="text-center">ID</th>
                            <th class="text-center">Asunto</th>
                            <th class="text-center">Destinatario</th>
                            <th class="text-center">Fecha Subida</th>
                            <th class="text-center">Fecha Oficio</th>
                            <th class="text-center">Área</th>
                            <th class="text-center">Prioridad</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documentos_enviados as $doc) { 
                            echo "<tr>
                                <td>{$doc['id_documento']}</td>
                                <td>{$doc['asunto']}</td>
                                <td>{$doc['destinatario']}</td>
                                <td>{$doc['fecha_subida']}</td>
                                <td>{$doc['fecha_del_oficio']}</td>
                                <td>{$doc['nombre_area']}</td>
                                <td>{$doc['prioridad']}</td>
                                <td class='text-center'>
                                    <button class='btn btn-warning btn-sm editar-documento' 
                                         data-id='{$doc['id_documento']}'
                                         data-toggle='modal' 
                                         data-target='#editarModal'>
                                      Editar
                                    </button>
                                </td>
                            </tr>"; 
                        } ?>
                    </tbody>
                </table>
                <!-- Modal de Edición -->
                <div class="modal fade" id="editarModal" tabindex="-1" role="dialog" aria-labelledby="editarModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg" role="document">
                        <div class="modal-content">
                            <form id="editarFormulario" method="post" action="editar_documento.php">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="editarModalLabel">Editar Documento</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="id_documento" id="id_documento_editar">
                                    <div class="form-row">
                                        <div class="form-group col-md-6">
                                            <label for="destinatario_editar">Destinatario:</label>
                                            <select class="form-control" id="destinatario_editar" name="destinatario" required>
                                                <?php
                                                $query = "SELECT nombre_usuario FROM usuarios";
                                                $result = $link->query($query);
                                                if ($result->num_rows > 0) {
                                                    while ($row = $result->fetch_assoc()) {
                                                        echo "<option value='{$row['nombre_usuario']}'>{$row['nombre_usuario']}</option>";
                                                    }
                                                }
                                                ?>
                                            </select>
                                        </div>
                        
                                        <div class="form-group col-md-6">
                                            <label for="no_oficio_editar">Número de oficio:</label>
                                            <input type="text" class="form-control" id="no_oficio_editar" name="no_oficio" required>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="asunto_editar">Asunto:</label>
                                        <input type="text" class="form-control" id="asunto_editar" name="asunto" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="instruccion_editar">Instrucción:</label>
                                        <textarea class="form-control" id="instruccion_editar" name="instruccion" rows="2" required></textarea>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group col-md-4">
                                            <label for="fecha_del_oficio_editar">Fecha del oficio:</label>
                                            <input type="date" class="form-control" id="fecha_del_oficio_editar" name="fecha_del_oficio" required>
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label for="fecha_limite_editar">Fecha límite:</label>
                                            <input type="date" class="form-control" id="fecha_limite_editar" name="fecha_limite" required>
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label for="prioridad_editar">Prioridad:</label>
                                            <select class="form-control" id="prioridad_editar" name="prioridad" required>
                                                <option value="Alta">Alta</option>
                                                <option value="Media">Media</option>
                                                <option value="Baja">Baja</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="areas_adicionales_editar">Áreas adicionales:</label>
                                        <select class="form-control" id="areas_adicionales_editar" name="areas_adicionales">
                                            <option value="no">No</option>
                                            <?php
                                            $query = "SELECT id_area, nombre_area FROM areas";
                                            $result = $link->query($query);
                                            if ($result->num_rows > 0) {
                                                while ($row = $result->fetch_assoc()) {
                                                    echo "<option value='{$row['id_area']}'>{$row['nombre_area']}</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <script>
$(document).ready(function() {
    // Cuando se hace clic en el botón "Editar"
    $(document).on('click', '.editar-documento', function() {
        var idDocumento = $(this).data('id');
        
        // Obtener los datos del documento mediante AJAX
        $.ajax({
            url: 'obtener_documento.php',
            type: 'POST',
            data: {id_documento: idDocumento},
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    // Llenar el formulario con los datos del documento
                    $('#id_documento_editar').val(response.documento.id_documento);
                    $('#destinatario_editar').val(response.documento.destinatario);
                    $('#no_oficio_editar').val(response.documento.no_oficio);
                    $('#asunto_editar').val(response.documento.asunto);
                    $('#instruccion_editar').val(response.documento.instruccion);
                    $('#fecha_del_oficio_editar').val(response.documento.fecha_del_oficio);
                    $('#fecha_limite_editar').val(response.documento.fecha_limite);
                    $('#prioridad_editar').val(response.documento.prioridad);
                    $('#areas_adicionales_editar').val(response.documento.areas_adicionales || 'no');
                } else {
                    alert('Error al cargar los datos del documento: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                alert('Error en la solicitud AJAX: ' + error);
            }
        });
    });
});
</script>
</body>
</html>