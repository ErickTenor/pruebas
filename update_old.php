<?php
session_start();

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

require_once "config.php"; // Conexión a la base de datos

// Obtener usuarios y áreas para los formularios
$usuarios = $link->query("SELECT * FROM usuarios");
$areas = $link->query("SELECT * FROM areas");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Actualizar Datos</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <div class="container">
        <div class="wrapper">
            <h2>Actualizar Usuario</h2>
            <form action="procesar_update_usuario.php" method="post">
                <div class="form-group">
                    <label>Seleccionar Usuario</label>
                    <select name="id_usuario" class="form-control">
                        <?php while ($usuario = $usuarios->fetch_assoc()): ?>
                            <option value="<?php echo $usuario['id_usuario']; ?>">
                                <?php echo $usuario['nombre_usuario']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nuevo Nombre</label>
                    <input type="text" name="nombre_usuario" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Nuevo Correo</label>
                    <input type="email" name="correo" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Área</label>
                    <select name="id_area" class="form-control">
                        <?php while ($area = $areas->fetch_assoc()): ?>
                            <option value="<?php echo $area['id_area']; ?>">
                                <?php echo $area['nombre_area']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nivel de Privilegio</label>
                    <select name="nivel_privilegio" class="form-control">
                        <option value="admin">Admin</option>
                        <option value="user">User</option>
                        <option value="viewer">Viewer</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Actualizar Usuario</button>
            </form>
        </div>
        <div class="wrapper">
            <h2>Actualizar Área</h2>
            <form action="procesar_update_area.php" method="post">
                <div class="form-group">
                    <label>Seleccionar Área</label>
                    <select name="id_area" class="form-control">
                        <?php $areas->data_seek(0); while ($area = $areas->fetch_assoc()): ?>
                            <option value="<?php echo $area['id_area']; ?>">
                                <?php echo $area['nombre_area']; ?>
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
                        <?php $areas->data_seek(0); while ($area = $areas->fetch_assoc()): ?>
                            <option value="<?php echo $area['id_area']; ?>">
                                <?php echo $area['nombre_area']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Actualizar Área</button>
            </form>
        </div>
    </div>
</body>
</html>
