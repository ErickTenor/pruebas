<?php
session_start();

// 1) Verificar sesión
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// 2) Conexión a la base de datos
require_once "config.php";

$new_password = $confirm_password = "";
$new_password_err = $confirm_password_err = "";

// 3) Procesar POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar nueva contraseña
    if (empty(trim($_POST["new_password"]))) {
        $new_password_err = "Ingrese la contraseña nueva.";
    } elseif (strlen(trim($_POST["new_password"])) < 6) {
        $new_password_err = "La contraseña al menos debe tener 6 caracteres.";
    } else {
        $new_password = trim($_POST["new_password"]);
    }

    // Validar confirmación
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Por favor confirme la contraseña.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($new_password_err) && ($new_password != $confirm_password)) {
            $confirm_password_err = "Las contraseñas no coinciden.";
        }
    }

    // Si no hay errores, actualizar en BD
    if (empty($new_password_err) && empty($confirm_password_err)) {
        // ATENCIÓN: aquí usamos id_usuario (nombre de tu columna PK)
        $sql = "UPDATE usuarios SET password = ? WHERE id_usuario = ?";

        if ($stmt = mysqli_prepare($link, $sql)) {
            // Enlazar parámetros
            mysqli_stmt_bind_param($stmt, "si", $param_password, $param_id);
            $param_password = password_hash($new_password, PASSWORD_DEFAULT);
            // Asegúrate de que en login guardaste $_SESSION["id_usuario"]
            $param_id       = $_SESSION["id_usuario"];

            // Ejecutar
            if (mysqli_stmt_execute($stmt)) {
                // Todo bien: destruir sesión y redirigir al login
                session_destroy();
                header("location: login.php");
                exit();
            } else {
                echo "<div class='alert alert-danger'>Algo salió mal, por favor vuelve a intentarlo.</div>";
            }

            // Cerrar el statement *dentro* del bloque
            mysqli_stmt_close($stmt);

        } else {
            // Para depurar: muestra el error de MySQL
            echo "<div class='alert alert-danger'>Error preparando la consulta: " . mysqli_error($link) . "</div>";
        }
    }

    // Cerrar conexión
    mysqli_close($link);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cambia tu contraseña</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .form-group label {
            font-size: 14px;
            font-weight: normal;
            margin-bottom: 5px;
            color: #555;
        }
        .wrapper {
            max-width: 500px;
            margin: 30px auto;
            padding: 20px;
        }
        .help-block {
            font-size: 12px;
            color: #d9534f;
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="wrapper">
    <h2>Cambia tu contraseña</h2>
    <p>Completa este formulario para restablecer tu contraseña.</p>
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <div class="form-group <?php echo (!empty($new_password_err)) ? 'has-error' : ''; ?>">
            <label>Nueva Contraseña</label>
            <input type="password" name="new_password" class="form-control"
                   value="<?php echo htmlspecialchars($new_password); ?>">
            <span class="help-block"><?php echo $new_password_err; ?></span>
        </div>
        <div class="form-group <?php echo (!empty($confirm_password_err)) ? 'has-error' : ''; ?>">
            <label>Confirmar Contraseña</label>
            <input type="password" name="confirm_password" class="form-control"
                   value="<?php echo htmlspecialchars($confirm_password); ?>">
            <span class="help-block"><?php echo $confirm_password_err; ?></span>
        </div>
        <div class="form-group">
            <input type="submit" class="btn btn-primary" value="Enviar">
            <a class="btn btn-link" href="home.php">Cancelar</a>
        </div>
    </form>
</div>
</body>
</html>
