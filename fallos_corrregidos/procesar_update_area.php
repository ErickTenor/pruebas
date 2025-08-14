<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"]!==true || $_SESSION["privilegio"]!=="admin"){
    header("Location: acceso_denegado.php");
    exit;
}
require_once "config.php";

// Recoger datos del formulario
$id_area     = intval($_POST['id_area']);
$nombre_area = trim($_POST['nombre_area']);
$id_padre    = $_POST['id_padre'] !== "" ? intval($_POST['id_padre']) : null;

// Validar
if($nombre_area === ""){
    header("Location: update.php?error=" . urlencode("El nombre de área no puede ir vacío."));
    exit;
}

// Preparar UPDATE
if ($id_padre !== null) {
    $sql = "UPDATE areas SET nombre_area = ?, id_padre = ? WHERE id_area = ?";
} else {
    $sql = "UPDATE areas SET nombre_area = ?, id_padre = NULL WHERE id_area = ?";
}

if ($stmt = mysqli_prepare($link, $sql)) {
    if ($id_padre !== null) {
        mysqli_stmt_bind_param($stmt, "sii", $nombre_area, $id_padre, $id_area);
    } else {
        mysqli_stmt_bind_param($stmt, "si", $nombre_area, $id_area);
    }
    if (mysqli_stmt_execute($stmt)) {
        header("Location: update.php?success=1");
    } else {
        header("Location: update.php?error=" . urlencode("Error al actualizar área: " . mysqli_error($link)));
    }
    mysqli_stmt_close($stmt);
} else {
    header("Location: update.php?error=" . urlencode("Error en la consulta: " . mysqli_error($link)));
}
exit;
?>
