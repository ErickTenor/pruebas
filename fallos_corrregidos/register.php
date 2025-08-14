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

require_once "config.php";

// Inicializar variables
$username = $password = $confirm_password = $correo = $id_area = $nivel_privilegio = "";
$username_err = $password_err = $confirm_password_err = $correo_err = $id_area_err = $nivel_privilegio_err ="";
$registro_exitoso = false; // Bandera para saber si el registro fue exitoso

// Procesar el formulario cuando se envía
if ($_SERVER["REQUEST_METHOD"] == "POST") {

        // Validar nombre de usuario
        if (empty(trim($_POST["nombre_usuario"]))) {
            $username_err = "Por favor ingrese un usuario.";
        } else {
            // Comprobar si el nombre de usuario ya existe
            $sql = "SELECT id_usuario FROM usuarios WHERE nombre_usuario = ?";
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, "s", $param_username);
                $param_username = trim($_POST["nombre_usuario"]);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_store_result($stmt);
                    if (mysqli_stmt_num_rows($stmt) == 1) {
                        $username_err = "Este usuario ya fue tomado.";
                    } else {
                        $username = trim($_POST["nombre_usuario"]);
                    }
                }
                mysqli_stmt_close($stmt);
            }
        }

// Validar correo
if (empty(trim($_POST["correo"]))) {
    $correo_err = "Por favor ingrese un correo.";
} else {
    // Verificar que el correo no esté registrado
    $sql = "SELECT id_usuario FROM usuarios WHERE correo = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $param_correo);
        $param_correo = trim($_POST["correo"]);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) == 1) {
                $correo_err = "Este correo ya está registrado.";
            } else {
                $correo = trim($_POST["correo"]);
            }
        }
        mysqli_stmt_close($stmt);
    }
}

    // Validar contraseña
    if (empty(trim($_POST["password"]))) {
        $password_err = "Por favor ingrese una contraseña.";
    } elseif (strlen(trim($_POST["password"])) < 6) {
        $password_err = "La contraseña debe tener al menos 6 caracteres.";
    } else {
        $password = trim($_POST["password"]);
    }

    // Validar confirmación de contraseña
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Por favor confirme la contraseña.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "Las contraseñas no coinciden.";
        }
    }

    // Validar selección de área
    if (empty($_POST["id_area"])) {
        $id_area_err = "Por favor seleccione un área.";
    } else {
        $id_area = $_POST["id_area"];
    }

    // Validar selección de nivel de privilegio
    if (empty($_POST["nivel_privilegio"])) {
            $nivel_privilegio_err = "Por favor seleccione un nivel de privilegio.";
     } elseif (!in_array($_POST["nivel_privilegio"], ['admin', 'user', 'viewer'])) {
                $nivel_privilegio_err = "Nivel de privilegio no válido.";
    } else {
            $nivel_privilegio = $_POST["nivel_privilegio"];
    }

    // Verificar que no haya errores antes de insertar en la base de datos
    if (empty($username_err) && empty($password_err) && empty($confirm_password_err) && empty($correo_err) && empty($id_area_err) && empty($nivel_privilegio_err)) {
        $sql = "INSERT INTO usuarios (nombre_usuario, password, correo, id_area, nivel_privilegio) VALUES (?, ?, ?, ?, ?)";

        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "sssis", $param_username, $param_password, $param_correo, $param_id_area, $param_nivel_privilegio);

            $param_username = $username;
            $param_password = password_hash($password, PASSWORD_DEFAULT);
            $param_correo = $correo;
            $param_id_area = $id_area;
            $param_nivel_privilegio = $nivel_privilegio;

            if (mysqli_stmt_execute($stmt)) {
                echo "<script>alert('¡Usuario registrado con éxito!'); window.location.href = 'register.php';</script>";
                exit; // Detener la ejecución del código después del redireccionamiento
            }
            mysqli_stmt_close($stmt);
        } else {
            echo "Error en la consulta de inserción de usuario.";
        }
    }

    mysqli_close($link);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Si el registro fue exitoso, mostrar alerta y redirigir
        function mostrarAlerta() {
            alert("¡Usuario registrado con éxito!");        }
    </script>
    <style>
        body {
            font: 14px sans-serif;
            background-color: #500e34;
        }
        .wrapper {
            width: 350px;
            padding: 20px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin: 100px auto;
        }
        .btn-primary {
            background-color: #b38e5d; /* Color dorado */
            color: white; /* Texto blanco */
            border: none; /* Sin borde */
            padding: 10px 20px;
            text-decoration: none; /* Elimina subrayado en enlaces */
            border-radius: 5px; /* Bordes redondeados */
            transition: background-color 0.3s ease; /* Transición suave al pasar el cursor */
        }

        .btn-primary:hover,
        .btn-primary:focus,
        .btn-primary:active,
        .btn-primary.active,
        .open > .dropdown-toggle.btn-primary {
            background-color: #500e34; /* Color guinda */
            color: white; /* Asegura que el texto permanezca visible */
            cursor: pointer; /* Cambia el cursor al pasar sobre el botón */
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <div class="wrapper">
        <h2>Registro</h2>
        <p>Por favor complete este formulario para crear una cuenta.</p>
        <?php if ($registro_exitoso): ?>
            <script>mostrarAlerta();</script>
        <?php endif; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group <?php echo (!empty($username_err)) ? 'has-error' : ''; ?>">
                <label>Usuario</label>
                <input type="text" name="nombre_usuario" class="form-control" value="<?php echo $username; ?>">
                <span class="help-block"><?php echo $username_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($correo_err)) ? 'has-error' : ''; ?>">
                <label>Correo</label>
                <input type="email" name="correo" class="form-control" value="<?php echo $correo; ?>">
                <span class="help-block"><?php echo $correo_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                <label>Contraseña</label>
                <input type="password" name="password" class="form-control" value="<?php echo $password; ?>">
                <span class="help-block"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($confirm_password_err)) ? 'has-error' : ''; ?>">
                <label>Confirmar Contraseña</label>
                <input type="password" name="confirm_password" class="form-control" value="<?php echo $confirm_password; ?>">
                <span class="help-block"><?php echo $confirm_password_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($id_area_err)) ? 'has-error' : ''; ?>">
                <label>Área</label>
                <select name="id_area" class="form-control">
                    <option value="">Selecciona un área</option>
                    <?php
                    // Obtener las áreas de la base de datos
                    $sql = "SELECT id_area, nombre_area FROM areas";
                    if ($result = mysqli_query($link, $sql)) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            echo "<option value='" . $row['id_area'] . "'>" . $row['nombre_area'] . "</option>";
                        }
                    } else {
                        echo "Error al cargar las áreas: " . mysqli_error($link);
                    }
                    ?>
                </select>
                <span class="help-block"><?php echo $id_area_err; ?></span>
            </div>


            <div class="form-group <?php echo (!empty($nivel_privilegio_err)) ? 'has-error' : ''; ?>">
                <label>Nivel de Privilegio</label>
                <select name="nivel_privilegio" class="form-control">
                    <option value="">Selecciona un nivel</option>
                    <option value="admin" <?php echo ($nivel_privilegio == "admin") ? "selected" : ""; ?>>Administrador</option>
                    <option value="user" <?php echo ($nivel_privilegio == "user") ? "selected" : ""; ?>>Usuario</option>
                    <option value="viewer" <?php echo ($nivel_privilegio == "viewer") ? "selected" : ""; ?>>Visualizador</option>
                </select>
                <span class="help-block"><?php echo $nivel_privilegio_err; ?></span>
            </div>

            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Registrar">
                <input type="reset" class="btn btn-default" value="Borrar">
            </div>
            
        </form>
    </div>
</body>
</html>
