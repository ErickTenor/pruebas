<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}
if($_SESSION["privilegio"] !== "admin"){
    header("location: acceso_denegado.php");
    exit;
}
require_once "config.php";

// 1. Listas
$usuarios = $link->query("SELECT id_usuario,nombre_usuario FROM usuarios");
$areas    = $link->query("SELECT id_area,nombre_area FROM areas");

// 2. Usuario seleccionado (GET o primer usuario)
$selected_id = isset($_GET['id_usuario'])
    ? intval($_GET['id_usuario'])
    : ($usuarios->num_rows>0 ? $usuarios->fetch_assoc()['id_usuario'] : null);
$usuarios->data_seek(0);

// 3. Carga datos del usuario
$user = ['nombre_usuario'=>'','correo'=>'','id_area'=>'','nivel_privilegio'=>'' ];
if($selected_id){
    $stmt = mysqli_prepare($link,
        "SELECT nombre_usuario, correo, id_area, nivel_privilegio 
         FROM usuarios WHERE id_usuario = ?");
    mysqli_stmt_bind_param($stmt,"i",$selected_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if($row = $res->fetch_assoc()){
        $user = $row;
    }
    mysqli_stmt_close($stmt);
}

// Mensajes opcionales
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
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container mt-4">
  <?php echo $mensaje; ?>

  <!-- Sección: Actualizar Usuario -->
  <div class="wrapper mb-5">
    <h2>Actualizar Usuario</h2>
    <form action="procesar_update_usuario.php" method="post">
      <!-- Hidden para procesar -->
      <input type="hidden" name="id_usuario" value="<?php echo $selected_id; ?>">

      <div class="form-group">
        <label>Seleccionar Usuario</label>
        <select id="userSelect" class="form-control">
          <?php while($u = $usuarios->fetch_assoc()): ?>
            <option value="<?php echo $u['id_usuario']; ?>"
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

  <!-- Sección: Actualizar Área -->
  <div class="wrapper">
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
// Al cambiar de usuario, recarga con el nuevo id
document.getElementById('userSelect').addEventListener('change', function(){
  window.location = 'update.php?id_usuario=' + this.value;
});
</script>
</body>
</html>
