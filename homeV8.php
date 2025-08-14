<?php
session_start();

require 'vendor/autoload.php';
require_once 'config.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// ——————————————
// Función genérica para exportar arrays a Excel
// ——————————————
function exportAExcel(array $datos, $nombreArchivo) {
    $spreadsheet = new Spreadsheet();
    $sheet       = $spreadsheet->getActiveSheet();
    if (!empty($datos)) {
        $sheet->fromArray(array_keys($datos[0]), null, 'A1');
        $fila = 2;
        foreach ($datos as $row) {
            $sheet->fromArray($row, null, 'A' . $fila);
            $fila++;
        }
    }
    $writer = new Xlsx($spreadsheet);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment;filename=\"{$nombreArchivo}.xlsx\"");
    header('Cache-Control: max-age=0');
    $writer->save('php://output');
    exit;
}

// ——————————————
// Validar sesión
// ——————————————
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}
$rol_usuario = $_SESSION['privilegio'];
$usuario_id  = $_SESSION['id_usuario'];

// ——————————————
// Listas fijas
// ——————————————
$meses = [
    1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',
    5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',
    9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'
];
$consulta_anios = $link->query("
    SELECT DISTINCT YEAR(fecha_subida)     AS anio FROM documentos
    UNION
    SELECT DISTINCT YEAR(fecha_del_oficio) AS anio FROM documentos
    ORDER BY anio DESC
");
$anios = $consulta_anios->fetch_all(MYSQLI_ASSOC);

// ——————————————
// Leer filtros (GET o POST) para mantenerlos al exportar
// ——————————————
// Enviados
$f_a_env = isset($_REQUEST['anio_subida_env'])   ? $_REQUEST['anio_subida_env']   : '';
$f_m_env = isset($_REQUEST['mes_subida_env'])    ? $_REQUEST['mes_subida_env']    : '';
$f_ao_env = isset($_REQUEST['anio_oficio_env'])  ? $_REQUEST['anio_oficio_env']   : '';
$f_mo_env = isset($_REQUEST['mes_oficio_env'])   ? $_REQUEST['mes_oficio_env']    : '';
$f_prio = isset($_REQUEST['prioridad_env'])      ? $_REQUEST['prioridad_env']     : '';
// Seguimiento
$f_a_seg = isset($_REQUEST['seg_anio_subida'])   ? $_REQUEST['seg_anio_subida']   : '';
$f_m_seg = isset($_REQUEST['seg_mes_subida'])    ? $_REQUEST['seg_mes_subida']    : '';
$f_ao_seg = isset($_REQUEST['seg_anio_oficio'])  ? $_REQUEST['seg_anio_oficio']   : '';
$f_mo_seg = isset($_REQUEST['seg_mes_oficio'])   ? $_REQUEST['seg_mes_oficio']    : '';

// ——————————————
// Consulta: Documentos Enviados (con filtros)
// ——————————————
$sql_env = "
    SELECT d.id_documento,
           d.nombre_archivo,
           d.no_oficio,               -- NUEVO
           d.asunto,
           d.remitente_oficio,        -- NUEVO
           d.destinatario_oficio,     -- NUEVO
           d.destinatario,
           d.fecha_subida,
           d.fecha_del_oficio,
           a.nombre_area,
           d.prioridad,
           COALESCE(aa.nombre_area, CASE WHEN d.areas_adicionales='no' THEN 'No' ELSE d.areas_adicionales END) AS area_adicional
    FROM documentos d
    JOIN areas a  ON d.area_destino = a.id_area
    LEFT JOIN areas aa ON aa.id_area = CAST(d.areas_adicionales AS UNSIGNED)   -- NUEVO
    WHERE d.id_remitente = ?
";
$params_env = ['i', $usuario_id];

if ($f_a_env) {
    $sql_env   .= " AND YEAR(d.fecha_subida) = ?";
    $params_env[0] .= 'i';
    $params_env[]   = $f_a_env;
}
if ($f_m_env) {
    $sql_env   .= " AND MONTH(d.fecha_subida) = ?";
    $params_env[0] .= 'i';
    $params_env[]   = $f_m_env;
}
if ($f_ao_env) {
    $sql_env   .= " AND YEAR(d.fecha_del_oficio) = ?";
    $params_env[0] .= 'i';
    $params_env[]   = $f_ao_env;
}
if ($f_mo_env) {
    $sql_env   .= " AND MONTH(d.fecha_del_oficio) = ?";
    $params_env[0] .= 'i';
    $params_env[]   = $f_mo_env;
}
if ($f_prio) {
    $sql_env   .= " AND d.prioridad = ?";
    $params_env[0] .= 's';
    $params_env[]   = $f_prio;
}

$sql_env .= " ORDER BY d.fecha_subida DESC";
$stmt = $link->prepare($sql_env);
call_user_func_array([$stmt, 'bind_param'], refValues($params_env));
$stmt->execute();
$documentos_enviados = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ——————————————
// Consulta: Seguimiento (Documentos Recibidos para admin, con filtros)
// ——————————————
$sql_seg = "
    SELECT 
      s.id_seguimiento,
      d.no_oficio,                   -- Añadido
      s.folio,
      d.nombre_archivo     AS documento_original,
      s.respuesta,
      s.fecha_seguimiento,
      d.fecha_del_oficio,
      d.remitente_oficio,            -- Añadido
      d.destinatario_oficio,         -- Añadido
      s.nombre_archivo     AS documento_devuelto,
      a.nombre_area,
      COALESCE(
        aa.nombre_area,
        CASE WHEN d.areas_adicionales = 'no' THEN 'No' ELSE d.areas_adicionales END
      ) AS area_adicional            -- Alias corregido
    FROM seguimiento s
    JOIN documentos d ON s.folio = d.id_documento
    JOIN areas a      ON d.area_destino = a.id_area
    LEFT JOIN areas aa ON aa.id_area = CAST(d.areas_adicionales AS UNSIGNED)
    WHERE 1=1
";
$params_seg = [];

if ($f_a_seg) {
    $sql_seg      .= " AND YEAR(s.fecha_seguimiento) = ?";
    $params_seg[]  = ['i', $f_a_seg];
}
if ($f_m_seg) {
    $sql_seg      .= " AND MONTH(s.fecha_seguimiento) = ?";
    $params_seg[]  = ['i', $f_m_seg];
}
if ($f_ao_seg) {
    $sql_seg      .= " AND YEAR(d.fecha_del_oficio) = ?";
    $params_seg[]  = ['i', $f_ao_seg];
}
if ($f_mo_seg) {
    $sql_seg      .= " AND MONTH(d.fecha_del_oficio) = ?";
    $params_seg[]  = ['i', $f_mo_seg];
}

$sql_seg .= " ORDER BY s.fecha_seguimiento DESC";
$stmt = $link->prepare($sql_seg);
if (!empty($params_seg)) {
    // Aplanar tipos y valores
    $types = '';
    $vals  = [];
    foreach ($params_seg as $p) {
        $types   .= $p[0];
        $vals[]   = $p[1];
    }
    array_unshift($vals, $types);
    call_user_func_array([$stmt, 'bind_param'], refValues($vals));
}
$stmt->execute();
$documentos_seguimiento = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ——————————————
// Para usuarios 'user': documentos pendientes (sin seguimiento)
// ——————————————
if ($rol_usuario === 'user') {
    $sql_pend = "
        SELECT 
          d.id_documento,
          d.nombre_archivo AS doc_og,
          d.asunto,
          d.fecha_subida,
          d.fecha_limite,
          DATEDIFF(d.fecha_limite, CURDATE()) AS dias_restantes
        FROM documentos d
        LEFT JOIN seguimiento s ON d.id_documento = s.folio
        WHERE d.id_usuario = ? AND s.folio IS NULL
        ORDER BY d.fecha_limite ASC
    ";
    $stmt = $link->prepare($sql_pend);
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    $documentos_recibidos_user = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// ——————————————
// Manejo de exportación tras recarga (usa los arrays filtrados)
// ——————————————
if (isset($_POST['exportar_enviados'])) {
    exportAExcel($documentos_enviados, 'Documentos_Enviados');
}
if (isset($_POST['exportar_seguimiento'])) {
    exportAExcel($documentos_seguimiento, 'Documentos_Recibidos');
}

$link->close();

/**
 * Helper para bind_param en PHP < 5.6
 */
function refValues(&$arr){
    $refs = [];
    foreach($arr as $key => $val){
        $refs[$key] = &$arr[$key];
    }
    return $refs;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pantalla Principal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <link rel="stylesheet" href="src/css/styles.css">

    <link rel="icon" href="/favicon.svg" sizes="any" type="image/svg+xml">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container mt-4">

<?php if ($rol_usuario === 'admin'): ?>
  <div class="row">
    <!-- Documentos Enviados -->
    <div class="col-md-6">
      <h5>Filtros: Documentos Enviados</h5>
      <form method="GET" class="form-inline mb-2">
        <select name="anio_subida_env" class="form-control mx-1">
          <option value="">Año Subida</option>
          <?php foreach($anios as $a): ?>
            <option value="<?= $a['anio'] ?>" <?= $f_a_env==$a['anio']?'selected':'' ?>>
              <?= $a['anio'] ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="mes_subida_env" class="form-control mx-1">
          <option value="">Mes Subida</option>
          <?php foreach($meses as $num=>$mes): ?>
            <option value="<?= $num ?>" <?= $f_m_env==$num?'selected':'' ?>>
              <?= $mes ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="anio_oficio_env" class="form-control mx-1">
          <option value="">Año Oficio</option>
          <?php foreach($anios as $a): ?>
            <option value="<?= $a['anio'] ?>" <?= $f_ao_env==$a['anio']?'selected':'' ?>>
              <?= $a['anio'] ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="mes_oficio_env" class="form-control mx-1">
          <option value="">Mes Oficio</option>
          <?php foreach($meses as $num=>$mes): ?>
            <option value="<?= $num ?>" <?= $f_mo_env==$num?'selected':'' ?>>
              <?= $mes ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="prioridad_env" class="form-control mx-1">
          <option value="">Prioridad</option>
          <?php foreach(['Alta','Media','Baja'] as $p): ?>
            <option value="<?= $p ?>" <?= $f_prio==$p?'selected':'' ?>>
              <?= $p ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary mx-1">Filtrar</button>
      </form>
      <form method="post">
        <!-- Reenviar filtros en ocultos -->
        <input type="hidden" name="anio_subida_env"   value="<?= htmlspecialchars($f_a_env) ?>">
        <input type="hidden" name="mes_subida_env"     value="<?= htmlspecialchars($f_m_env) ?>">
        <input type="hidden" name="anio_oficio_env"    value="<?= htmlspecialchars($f_ao_env) ?>">
        <input type="hidden" name="mes_oficio_env"     value="<?= htmlspecialchars($f_mo_env) ?>">
        <input type="hidden" name="prioridad_env"      value="<?= htmlspecialchars($f_prio) ?>">
        <button name="exportar_enviados" class="btn btn-success">
          <i class="fas fa-file-excel"></i> Exportar Enviados
        </button>
      </form>
      <div class="table-responsive mt-2">
        <table class="table table-bordered">
          <thead>
            <tr>
              <th>ID</th>
              <th>No. Oficio</th>
              <th>Archivo</th>
              <th>Asunto</th>
              <th>Remitente Oficio</th>
              <th>Destinatario Oficio</th>
              <th>Destinatario</th>
              <th>Fecha Subida</th>
              <th>Fecha Oficio</th>
              <th>Área</th>
              <th>Área adicional</th>
              <th>Prioridad</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($documentos_enviados as $doc): ?>
            <tr>
                <td><?= htmlspecialchars($doc['id_documento']) ?></td>
                <td><?= isset($doc['no_oficio']) ? htmlspecialchars($doc['no_oficio']) : '' ?></td>
                <td>
                  <a href="subidas/<?= htmlspecialchars($doc['nombre_archivo']) ?>" target="_blank">
                    <?= htmlspecialchars($doc['nombre_archivo']) ?>
                  </a>
                </td>
                <td><?= htmlspecialchars($doc['asunto']) ?></td>
                <td><?= isset($doc['remitente_oficio']) ? htmlspecialchars($doc['remitente_oficio']) : '' ?></td>
                <td><?= isset($doc['destinatario_oficio']) ? htmlspecialchars($doc['destinatario_oficio']) : '' ?></td>
                <td><?= htmlspecialchars($doc['destinatario']) ?></td>
                <td><?= htmlspecialchars($doc['fecha_subida']) ?></td>
                <td><?= htmlspecialchars($doc['fecha_del_oficio']) ?></td>
                <td><?= htmlspecialchars($doc['nombre_area']) ?></td>
                <td><?= isset($doc['area_adicional']) ? htmlspecialchars($doc['area_adicional']) : '' ?></td>
                <td><?= htmlspecialchars($doc['prioridad']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Documentos Recibidos -->
    <div class="col-md-6">
      <h5>Filtros: Documentos Recibidos</h5>
      <form method="GET" class="form-inline mb-2">
        <select name="seg_anio_subida" class="form-control mx-1">
          <option value="">Año Seguimiento</option>
          <?php foreach($anios as $a): ?>
            <option value="<?= $a['anio'] ?>" <?= $f_a_seg==$a['anio']?'selected':'' ?>>
              <?= $a['anio'] ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="seg_mes_subida" class="form-control mx-1">
          <option value="">Mes Seguimiento</option>
          <?php foreach($meses as $num=>$mes): ?>
            <option value="<?= $num ?>" <?= $f_m_seg==$num?'selected':'' ?>>
              <?= $mes ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="seg_anio_oficio" class="form-control mx-1">
          <option value="">Año Oficio</option>
          <?php foreach($anios as $a): ?>
            <option value="<?= $a['anio'] ?>" <?= $f_ao_seg==$a['anio']?'selected':'' ?>>
              <?= $a['anio'] ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="seg_mes_oficio" class="form-control mx-1">
          <option value="">Mes Oficio</option>
          <?php foreach($meses as $num=>$mes): ?>
            <option value="<?= $num ?>" <?= $f_mo_seg==$num?'selected':'' ?>>
              <?= $mes ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary mx-1">Filtrar</button>
      </form>
      <form method="post">
        <!-- Reenviar filtros de seguimiento -->
        <input type="hidden" name="seg_anio_subida"  value="<?= htmlspecialchars($f_a_seg) ?>">
        <input type="hidden" name="seg_mes_subida"   value="<?= htmlspecialchars($f_m_seg) ?>">
        <input type="hidden" name="seg_anio_oficio"  value="<?= htmlspecialchars($f_ao_seg) ?>">
        <input type="hidden" name="seg_mes_oficio"   value="<?= htmlspecialchars($f_mo_seg) ?>">
        <button name="exportar_seguimiento" class="btn btn-success">
          <i class="fas fa-file-excel"></i> Exportar Recibidos
        </button>
      </form>
      <div class="table-responsive mt-2">
        <table class="table table-bordered">
            <thead>
              <tr>
                <th>ID Seg.</th>
                <th>No. Oficio</th>
                <th>Folio</th>
                <th>Original</th>
                <th>Respuesta</th>
                <th>Fecha Seguim.</th>
                <th>Fecha Oficio</th>
                <th>Remitente Oficio</th>
                <th>Destinatario Oficio</th>
                <th>Área</th>
                <th>Área adicional</th>
                <th>Devuelto</th>
              </tr>
            </thead>
            
            <tbody>
              <?php foreach($documentos_seguimiento as $doc): ?>
              <tr>
                <td><?= htmlspecialchars($doc['id_seguimiento']) ?></td>
                <td><?= isset($doc['no_oficio']) ? htmlspecialchars($doc['no_oficio']) : '' ?></td>
                <td><?= htmlspecialchars($doc['folio']) ?></td>
                <td>
                  <a href="subidas/<?= htmlspecialchars($doc['documento_original']) ?>" target="_blank">
                    <?= htmlspecialchars($doc['documento_original']) ?>
                  </a>
                </td>
                <td><?= htmlspecialchars($doc['respuesta']) ?></td>
                <td><?= htmlspecialchars($doc['fecha_seguimiento']) ?></td>
                <td><?= htmlspecialchars($doc['fecha_del_oficio']) ?></td>
                <td><?= isset($doc['remitente_oficio']) ? htmlspecialchars($doc['remitente_oficio']) : '' ?></td>
                <td><?= isset($doc['destinatario_oficio']) ? htmlspecialchars($doc['destinatario_oficio']) : '' ?></td>
                <td><?= htmlspecialchars($doc['nombre_area']) ?></td>
                <td><?= isset($doc['area_adicional']) ? htmlspecialchars($doc['area_adicional']) : '' ?></td>
                <td>
                  <a href="devueltos/<?= htmlspecialchars($doc['documento_devuelto']) ?>" target="_blank">
                    <?= htmlspecialchars($doc['documento_devuelto']) ?>
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if ($rol_usuario === 'user'): ?>
  <h2>Documentos Pendientes</h2>
  <div class="table-responsive">
    <table class="table table-bordered table-hover">
      <thead class="thead-dark">
        <tr><th>Asunto</th><th>Archivo</th><th>Fecha Subida</th><th>Fecha Límite</th><th>Estado</th><th>Acciones</th></tr>
      </thead>
      <tbody>
        <?php foreach($documentos_recibidos_user as $doc): 
          $d = $doc['dias_restantes'];
          if ($d<=0)    { $c='danger';  $e=abs($d).' días vencidos'; }
          elseif ($d<=5){ $c='danger';  $e=$d.' días';          }
          elseif ($d<=10){$c='warning'; $e=$d.' días';          }
          else         { $c='success'; $e=$d.' días';          }
        ?>
        <tr>
          <td><?= htmlspecialchars($doc['asunto']) ?></td>
          <td><a href="subidas/<?= htmlspecialchars($doc['doc_og']) ?>" target="_blank"><?= htmlspecialchars($doc['doc_og']) ?></a></td>
          <td><?= date('d/m/Y',strtotime($doc['fecha_subida'])) ?></td>
          <td><?= date('d/m/Y',strtotime($doc['fecha_limite'])) ?></td>
          <td><span class="badge badge-<?= $c ?>"><?= $e ?></span></td>
          <td><a href="documents.php?folio=<?= $doc['id_documento'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-reply"></i> Responder</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

</div>
</body>
</html>