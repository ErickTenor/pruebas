<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("Location: login.php");
    exit;
}
if($_SESSION["privilegio"] !== "admin"){
    header("Location: acceso_denegado.php");
    exit;
}
require_once "config.php";

// 1) Configuración de cifrado
define('ENC_METHOD', 'AES-256-CBC');
define('ENC_KEY',    'MiClaveSuperSecretaDe32Bytes!!'); // 32 bytes exactos
define('ENC_IV',     '16bytesLongIVval');              // 16 bytes exactos

function encryptToken($plaintext) {
    $cipher = openssl_encrypt($plaintext, ENC_METHOD, ENC_KEY, 0, ENC_IV);
    return urlencode(base64_encode($cipher));
}
function decryptToken($token) {
    $cipher    = base64_decode(urldecode($token));
    return openssl_decrypt($cipher, ENC_METHOD, ENC_KEY, 0, ENC_IV);
}

// 2) Listas
$usuarios = $link->query("SELECT id_usuario, nombre_usuario FROM usuarios");
$areas    = $link->query("SELECT id_area, nombre_area FROM areas");

// 3) Usuario seleccionado
if (!empty($_GET['token'])) {
    $dec = decryptToken($_GET['token']);
    if ($dec !== false && ctype_digit($dec)) {
        $selected_id = (int)$dec;
    } else {
        die("Token inválido.");
    }
} else {
    // Fallback: primer usuario, si existe
    $firstRow = $usuarios->fetch_assoc();
    if ($firstRow) {
        $selected_id = (int)$firstRow['id_usuario'];
    } else {
        die("No hay usuarios.");
    }
}
$usuarios->data_seek(0); // volvemos al inicio de la lista

// 4) Carga datos del usuario
$user = ['nombre_usuario'=>'','correo'=>'','id_area'=>'','nivel_privilegio'=>''];
$stmt = mysqli_prepare($link,
    "SELECT nombre_usuario, correo, id_area, nivel_privilegio
       FROM usuarios WHERE id_usuario = ?");
mysqli_stmt_bind_param($stmt, "i", $selected_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($row = $res->fetch_assoc()) {
    $user = $row;
}
mysqli_stmt_close($stmt);

// 5) Mensajes
$mensaje = "";
if (isset($_GET['success'])) {
    $mensaje = '<div class="alert alert-success">Actualización exitosa.</div>';
} elseif (isset($_GET['error'])) {
    $mensaje = '<div class="alert alert-danger">'.htmlspecialchars($_GET['error']).'</div>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Actualizar Datos</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
     <link rel="stylesheet" href="src/css/styles.css">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container mt-4">
  <?php echo $mensaje; ?>

  <!-- Actualizar Usuario -->
  <div class="wrapper mb-5 update-wrapper">
    <h2>Actualizar Usuario</h2>
    <form action="procesar_update_usuario.php" method="post">
      <input type="hidden" name="id_usuario" value="<?php echo $selected_id; ?>">

      <div class="form-group">
        <label>Seleccionar Usuario</label>
        <select id="userSelect" class="form-control">
          <?php while($u = $usuarios->fetch_assoc()):
            $token = encryptToken($u['id_usuario']);
          ?>
            <option value="<?php echo $token; ?>"
              <?php if($u['id_usuario']==$selected_id) echo 'selected';?>>
              <?php echo htmlspecialchars($u['nombre_usuario']); ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Nuevo Nombre</label>
        <input type="text" name="nombre_usuario" class="form-control"
               value="<?php echo htmlspecialchars($user['nombre_usuario']); ?>" required>
      </div>

      <div class="form-group">
        <label>Nuevo Correo</label>
        <input type="email" name="correo" class="form-control"
               value="<?php echo htmlspecialchars($user['correo']); ?>" required>
      </div>

      <div class="form-group">
        <label>Área</label>
        <select name="id_area" class="form-control" required>
          <?php $areas->data_seek(0);
          while($a = $areas->fetch_assoc()): ?>
            <option value="<?php echo $a['id_area']; ?>"
              <?php if($a['id_area']==$user['id_area']) echo 'selected';?>>
              <?php echo htmlspecialchars($a['nombre_area']); ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Nivel de Privilegio</label>
        <select name="nivel_privilegio" class="form-control" required>
          <?php foreach(['admin','user','viewer'] as $opt): ?>
            <option value="<?php echo $opt; ?>"
              <?php if($opt==$user['nivel_privilegio']) echo 'selected';?>>
              <?php echo ucfirst($opt); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Nueva Contraseña (opcional)</label>
        <input type="password" name="new_password" class="form-control"
               placeholder="Dejar en blanco para no cambiar">
      </div>

      <button type="submit" class="btn btn-primary">Actualizar Usuario</button>
    </form>
  </div>

  <!-- Actualizar Área -->
  <div class="wrapper update-wrapper">
    <h2>Actualizar Área</h2>
    <form action="procesar_update_area.php" method="post">
      <div class="form-group">
        <label>Seleccionar Área</label>
        <select name="id_area" class="form-control" required>
          <?php $areas->data_seek(0);
          while ($a = $areas->fetch_assoc()): ?>
            <option value="<?php echo $a['id_area']; ?>">
              <?php echo htmlspecialchars($a['nombre_area']); ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Nuevo Nombre</label>
        <input type="text" name="nombre_area" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Área Padre (Opcional)</label>
        <select name="id_padre" class="form-control">
          <option value="">Ninguna</option>
          <?php $areas->data_seek(0);
          while ($a = $areas->fetch_assoc()): ?>
            <option value="<?php echo $a['id_area']; ?>">
              <?php echo htmlspecialchars($a['nombre_area']); ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Actualizar Área</button>
    </form>
  </div>
</div>

<script>
// Recarga con token cifrado
document.getElementById('userSelect').addEventListener('change', function(){
  window.location = 'update.php?token=' + this.value;
});
</script>
</body>
</html>
