<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["privilegio"] !== "admin"){
    header("Location: acceso_denegado.php");
    exit;
}
require_once "config.php";

// Recoger datos
$id_usuario       = intval($_POST['id_usuario']);
$nombre_usuario   = trim($_POST['nombre_usuario']);
$correo           = trim($_POST['correo']);
$id_area          = intval($_POST['id_area']);
$nivel_privilegio = $_POST['nivel_privilegio'];
$new_password     = trim($_POST['new_password']);

// Validación mínima de contraseña
if (strlen($new_password) > 0 && strlen($new_password) < 6) {
    $err = "La nueva contraseña debe tener al menos 6 caracteres.";
    header("Location: update.php?error=" . urlencode($err));
    exit;
}

// Construir UPDATE dinámico
$fields = [];
$params = [];
$types  = "";

// Campos siempre obligatorios
$fields["nombre_usuario = ?"]   = $nombre_usuario;   $types .= "s"; $params[] = $nombre_usuario;
$fields["correo = ?"]            = $correo;           $types .= "s"; $params[] = $correo;
$fields["id_area = ?"]           = $id_area;          $types .= "i"; $params[] = $id_area;
$fields["nivel_privilegio = ?"]  = $nivel_privilegio;  $types .= "s"; $params[] = $nivel_privilegio;

// Contraseña opcional
if ($new_password !== "") {
    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
    $fields["password = ?"] = $hashed;
    $types .= "s"; $params[] = $hashed;
}

// Agregar clausula WHERE
$types   .= "i";
$params[] = $id_usuario;

// Montar SQL
$sql = "UPDATE usuarios SET " . implode(", ", array_keys($fields)) . " WHERE id_usuario = ?";

if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    if (mysqli_stmt_execute($stmt)) {
        header("Location: update.php?success=1");
    } else {
        $err = mysqli_error($link);
        header("Location: update.php?error=" . urlencode("No se pudo actualizar: $err"));
    }
    mysqli_stmt_close($stmt);
} else {
    $err = mysqli_error($link);
    header("Location: update.php?error=" . urlencode("Error en la consulta: $err"));
}
exit;
