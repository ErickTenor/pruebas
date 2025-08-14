<?php
session_start();

require 'vendor/autoload.php';

function exportarTablaDocumentosCompleta() {
    require_once "config.php";
    
    $query = "SELECT * FROM documentos";
    $result = $link->query($query);
    $datos = $result->fetch_all(MYSQLI_ASSOC);
    
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    if (!empty($datos)) {
        $sheet->fromArray(array_keys($datos[0]), NULL, 'A1');
        $sheet->fromArray($datos, NULL, 'A2');
    }
    
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="Tabla_Enviados.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer->save('php://output');
    exit;
}

// Función para exportar tabla completa de seguimiento
function exportarTablaSeguimientoCompleta() {
    require_once "config.php";
    
    $query = "SELECT * FROM seguimiento";
    $result = $link->query($query);
    $datos = $result->fetch_all(MYSQLI_ASSOC);
    
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    if (!empty($datos)) {
        $sheet->fromArray(array_keys($datos[0]), NULL, 'A1');
        $sheet->fromArray($datos, NULL, 'A2');
    }
    
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="Tabla_Recibidos.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer->save('php://output');
    exit;
}

// Manejar exportaciones
if (isset($_POST['exportar_tabla_documentos'])) {
    exportarTablaDocumentosCompleta();
}

if (isset($_POST['exportar_tabla_seguimiento'])) {
    exportarTablaSeguimientoCompleta();
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once "config.php";
$rol_usuario = $_SESSION['privilegio'];


if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

$nombre_usuario = $_SESSION['nombre_usuario'];
$usuario_id = $_SESSION['id_usuario'];

// Obtener lista de usuarios y áreas
$usuarios = $link->query("SELECT id_usuario, nombre_usuario FROM usuarios")->fetch_all(MYSQLI_ASSOC);
$areas = $link->query("SELECT id_area, nombre_area FROM areas")->fetch_all(MYSQLI_ASSOC);

// Lista de meses en letras
$meses = [
    1 => "Enero", 2 => "Febrero", 3 => "Marzo", 4 => "Abril",
    5 => "Mayo", 6 => "Junio", 7 => "Julio", 8 => "Agosto",
    9 => "Septiembre", 10 => "Octubre", 11 => "Noviembre", 12 => "Diciembre"
];

// Obtener años desde la base de datos
$consulta_anios = $link->query("
    SELECT DISTINCT YEAR(fecha_subida) AS anio FROM documentos 
    UNION 
    SELECT DISTINCT YEAR(fecha_del_oficio) AS anio FROM documentos 
    ORDER BY anio DESC
");

$anios = $consulta_anios->fetch_all(MYSQLI_ASSOC);

// Obtener valores de los filtros
$filtro_anio_subida_env = isset($_GET['anio_subida_env']) ? $_GET['anio_subida_env'] : '';
$filtro_mes_subida_env = isset($_GET['mes_subida_env']) ? $_GET['mes_subida_env'] : '';
$filtro_anio_oficio_env = isset($_GET['anio_oficio_env']) ? $_GET['anio_oficio_env'] : '';
$filtro_mes_oficio_env = isset($_GET['mes_oficio_env']) ? $_GET['mes_oficio_env'] : '';
$filtro_usuario_env = isset($_GET['usuario_env']) ? $_GET['usuario_env'] : '';
$filtro_prioridad = isset($_GET['prioridad_env']) ? $_GET['prioridad_env'] : '';

$filtro_anio_subida_rec = isset($_GET['anio_subida_rec']) ? $_GET['anio_subida_rec'] : '';
$filtro_mes_subida_rec = isset($_GET['mes_subida_rec']) ? $_GET['mes_subida_rec'] : '';
$filtro_anio_oficio_rec = isset($_GET['anio_oficio_rec']) ? $_GET['anio_oficio_rec'] : '';
$filtro_mes_oficio_rec = isset($_GET['mes_oficio_rec']) ? $_GET['mes_oficio_rec'] : '';
$filtro_usuario_rec = isset($_GET['usuario_rec']) ? $_GET['usuario_rec'] : '';

// -------------------- DOCUMENTOS ENVIADOS --------------------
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


// -------------------- DOCUMENTOS RECIBIDOS --------------------
$sql_recibidos = "SELECT d.id_documento, d.nombre_archivo, d.asunto, d.remitente, d.fecha_subida, d.fecha_del_oficio, a.nombre_area 
                  FROM documentos d 
                  JOIN areas a ON d.area_destino = a.id_area
                  WHERE d.id_usuario = ?";

$params = ["i", $usuario_id];

// Aplicar filtros de fecha de subida
if (!empty($filtro_anio_subida_rec)) {
    $sql_recibidos .= " AND YEAR(d.fecha_subida) = ?";
    $params[0] .= "i";
    $params[] = $filtro_anio_subida_rec;
}
if (!empty($filtro_mes_subida_rec)) {
    $sql_recibidos .= " AND MONTH(d.fecha_subida) = ?";
    $params[0] .= "i";
    $params[] = $filtro_mes_subida_rec;
}

// Aplicar filtros de fecha del oficio
if (!empty($filtro_anio_oficio_rec)) {
    $sql_recibidos .= " AND YEAR(d.fecha_del_oficio) = ?";
    $params[0] .= "i";
    $params[] = $filtro_anio_oficio_rec;
}
if (!empty($filtro_mes_oficio_rec)) {
    $sql_recibidos .= " AND MONTH(d.fecha_del_oficio) = ?";
    $params[0] .= "i";
    $params[] = $filtro_mes_oficio_rec;
}

// Aplicar filtro de remitente
if (!empty($filtro_usuario_rec)) {
    $sql_recibidos .= " AND d.remitente = ?";
    $params[0] .= "s";
    $params[] = $filtro_usuario_rec;
}

// Obtener documentos recibidos desde seguimiento
// -------------------- DOCUMENTOS RECIBIDOS DESDE SEGUIMIENTO --------------------
$sql_recibidos = "SELECT s.id_seguimiento, s.folio, 
                    d.nombre_archivo AS documento_original, 
                    s.respuesta, 
                    s.fecha_seguimiento AS fecha_subida, 
                    d.fecha_del_oficio, 
                    s.nombre_archivo AS documento_devuelto, 
                    s.tamano_archivo, 
                    a.nombre_area 
                FROM seguimiento s
                JOIN documentos d ON s.folio = d.id_documento
                JOIN areas a ON d.area_destino = a.id_area
                WHERE s.remitente = ?";

if ($rol_usuario === 'user') {
    $sql_recibidos_user = "SELECT d.id_documento, 
                                  d.nombre_archivo AS doc_og,
                                  d.asunto,
                                  d.fecha_subida, 
                                  d.fecha_limite,
                                  DATEDIFF(d.fecha_limite, CURDATE()) AS dias_restantes
                           FROM documentos d
                           LEFT JOIN seguimiento s ON d.id_documento = s.folio
                           WHERE d.id_usuario = ? AND s.folio IS NULL
                           ORDER BY d.fecha_limite ASC";
    
    $stmt = $link->prepare($sql_recibidos_user);
    $stmt->bind_param("i", $usuario_id); 
    $stmt->execute();
    $result = $stmt->get_result();
    $documentos_recibidos_user = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

}


$stmt = $link->prepare($sql_recibidos);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$documentos_recibidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function exportarAExcel($datos, $nombreArchivo) {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Encabezados
    if (!empty($datos)) {
        $columnas = array_keys($datos[0]);
        $sheet->fromArray($columnas, NULL, 'A1');
        
        // Datos
        $fila = 2;
        foreach ($datos as $item) {
            $sheet->fromArray($item, NULL, 'A'.$fila);
            $fila++;
        }
    }
    
    // Configurar el writer
    $writer = new Xlsx($spreadsheet);
    
    // Headers para descarga
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="'.$nombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    
    // Guardar en output
    $writer->save('php://output');
    exit;
}

// Manejar exportaciones
if (isset($_POST['exportar_enviados'])) {
    exportarAExcel($documentos_enviados, 'Documentos_Enviados');
}

if (isset($_POST['exportar_recibidos'])) {
    exportarAExcel($documentos_recibidos, 'Documentos_Recibidos');
}

if (isset($_POST['exportar_pendientes'])) {
    exportarAExcel($documentos_recibidos_user, 'Documentos_Pendientes');
}

$link->close();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pantalla Principal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">

    <?php if ($rol_usuario === 'admin') : ?>
        
    <h2>Documentos Enviados y Recibidos</h2>
    <!-- Botones de exportación -->
     <div class="mb-3 row">
    <!-- Botón izquierdo (Exportar Enviados) -->
     <div class="col-md-6 text-left">
        <form method="post" style="display: inline-block;">
            <button type="submit" name="exportar_tabla_documentos" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Exportar Enviados
            </button>
        </form>
    </div>
    
    <!-- Botón derecho (Exportar Recibidos) -->
    <div class="col-md-6 text-right">
        <form method="post" style="display: inline-block;">
            <button type="submit" name="exportar_tabla_seguimiento" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Exportar Recibidos
            </button>
        </form>
    </div>
</div>

    <div class="row">
        <!-- Documentos Enviados -->
        <div class="col-md-6">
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
                <h3>Documentos Enviados</h3>
                <table class="table table-bordered">
                    <thead><tr><th>ID</th><th>Asunto</th><th>Destinatario</th><th>Fecha Subida</th><th>Fecha Oficio</th><th>Área</th><th>Prioridad</th></tr></thead>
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
                            </tr>"; 
                        } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Documentos Recibidos -->
        <div class="col-md-6">
            <!-- Filtro Documentos Recibidos -->
            <div class="filtro-container text-center mb-3">
                <h5>Filtrar Documentos Recibidos</h5>
                <form method="GET" class="form-inline justify-content-center">
                    <select name="anio_subida_rec" class="form-control mx-1">
                        <option value="">Año Subida</option>
                        <?php foreach ($anios as $anio) echo "<option value='{$anio['anio']}'>{$anio['anio']}</option>"; ?>
                    </select>
                    <select name="mes_subida_rec" class="form-control mx-1">
                        <option value="">Mes Subida</option>
                        <?php foreach ($meses as $num => $mes) echo "<option value='{$num}'>{$mes}</option>"; ?>
                    </select>

                    <select name="anio_oficio_rec" class="form-control mx-1">
                        <option value="">Año del Oficio</option>
                        <?php foreach ($anios as $anio) echo "<option value='{$anio['anio']}'>{$anio['anio']}</option>"; ?>
                    </select>
                    <select name="mes_oficio_rec" class="form-control mx-1">
                        <option value="">Mes del Oficio</option>
                        <?php foreach ($meses as $num => $mes) echo "<option value='{$num}'>{$mes}</option>"; ?>
                    </select>

                    <button type="submit" class="btn btn-primary mx-1">Filtrar</button>
                </form>
            </div>
            <br>
            <br>

            <!-- Tabla Documentos Recibidos -->
            <div class="table-responsive">
                <h3>Documentos Recibidos</h3>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Respuesta</th>
                            <th>Archivo Enviado</th>
                            <th>Fecha Subida</th>
                            <th>Fecha Oficio</th>
                            <th>Área</th>
                            <th>Archivo Devuelto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documentos_recibidos as $doc) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($doc['id_seguimiento']); ?></td>
                                <td><?php echo htmlspecialchars($doc['respuesta']); ?></td>
                                <td><?php echo htmlspecialchars($doc['documento_original']); ?></td>
                                <td><?php echo htmlspecialchars($doc['fecha_subida']); ?></td>
                                <td><?php echo htmlspecialchars($doc['fecha_del_oficio']); ?></td>
                                <td><?php echo htmlspecialchars($doc['nombre_area']); ?></td>
                                <td>
                                    <a href="devueltos/<?php echo htmlspecialchars($doc['documento_devuelto']); ?>" target="_blank">
                                        <?php echo htmlspecialchars($doc['documento_devuelto']); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($rol_usuario === 'user') : ?>
    <div class="col-md-12">
        <h2>Documentos Pendientes</h2>
        <?php if (count($documentos_recibidos_user) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-dark">
                        <tr>
                            <th>Asunto</th>
                            <th>Archivo</th>
                            <th>Fecha Subida</th>
                            <th>Fecha Límite</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documentos_recibidos_user as $doc): 
                            $dias_restantes = $doc['dias_restantes'];
                            
                            // Determinar color y texto según días restantes
                            if ($dias_restantes <= 0) {
                                $color = 'danger';
                                $estado = abs($dias_restantes) . ' días vencidos';
                            } elseif ($dias_restantes <= 5) {
                                $color = 'danger';
                                $estado = $dias_restantes . ' días';
                            } elseif ($dias_restantes <= 10) {
                                $color = 'warning';
                                $estado = $dias_restantes . ' días';
                            } else {
                                $color = 'success';
                                $estado = $dias_restantes . ' días';
                            }
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($doc['asunto']); ?></td>
                                <!-- PODER VER DOCUMENTO NUEVA ADICÓN -->
                                <td>
                                    <?php if (!empty($doc['doc_og'])): ?>
                                        <a href="subidas/<?= htmlspecialchars($doc['doc_og']); ?>"
                                        target="_blank">
                                        <?= htmlspecialchars($doc['doc_og']); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d/m/Y', strtotime($doc['fecha_subida'])); ?></td>
                                <td><?= date('d/m/Y', strtotime($doc['fecha_limite'])); ?></td>
                                <td>
                                    <span class="badge badge-<?= $color; ?> badge-custom">
                                        <?= $estado; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center">
                                        <a href="documents.php" class="btn btn-primary btn-sm">
                                            <i class="fas fa-reply"></i> Responder
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                No tienes documentos pendientes por responder.
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>
</body>
</html>