<?php
session_start();
require_once "config.php";

// 1) Inicializar el contador si no existe
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

// 2) (Opcional) En GET, reiniciar contador si ya estaba bloqueado
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SESSION['login_attempts'] >= 5) {
    $_SESSION['login_attempts'] = 0;
}

$correo = $password = "";
$correo_err = $password_err = "";

// 3) Procesar POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 3a) Si ya tocó 5 intentos, bloquear y mostrar mensaje
    if ($_SESSION['login_attempts'] >= 5) {
        $password_err = "Ha excedido el número máximo de intentos. Favor de contactar al administrador al correo: a@a.com";
    } else {
        // Validar correo
        if (empty(trim($_POST["correo"]))) {
            $correo_err = "Por favor ingrese un correo.";
        } else {
            $correo = trim($_POST["correo"]);
        }

        // Validar contraseña
        if (empty(trim($_POST["password"]))) {
            $password_err = "Por favor ingrese su contraseña.";
        } else {
            $password = trim($_POST["password"]);
        }

        // Si no hay errores de validación, consultar en BD
        if (empty($correo_err) && empty($password_err)) {
            $sql = "SELECT id_usuario, nombre_usuario, password, nivel_privilegio
                    FROM usuarios
                    WHERE correo = ?";
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, "s", $param_correo);
                $param_correo = $correo;

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_store_result($stmt);

                    if (mysqli_stmt_num_rows($stmt) === 1) {
                        mysqli_stmt_bind_result($stmt, $id, $username, $hashed_password, $nivel_privilegio);
                        mysqli_stmt_fetch($stmt);

                        if (password_verify($password, $hashed_password)) {
                            // Login exitoso: resetear contador y crear sesión
                            $_SESSION['login_attempts'] = 0;
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id_usuario"] = $id;
                            $_SESSION["nombre_usuario"] = $username;
                            $_SESSION["privilegio"] = $nivel_privilegio;
                            header("location: home.php");
                            exit;
                        } else {
                            // Contraseña inválida
                            $_SESSION['login_attempts']++;
                            $password_err = "La contraseña no es válida.";
                        }
                    } else {
                        // Correo no existe
                        $_SESSION['login_attempts']++;
                        $correo_err = "No existe cuenta con ese correo.";
                    }
                } else {
                    echo "Algo salió mal, por favor vuelva a intentarlo.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }

    mysqli_close($link);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet"
          href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.css">
    <style type="text/css">
        body {
            background-color: white;
            font: 14px sans-serif;
            text-align: center;
            color: black;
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
            background-color: #b38e5d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #500e34;
            color: white;
            cursor: pointer;
        }
        .form-control {
            background-color: #72164b;
            color: white;
            border-color: #ccc;
        }
        .form-control:focus {
            background-color: #4f4f4f;
            color: white;
            border-color: #66afe9;
            box-shadow: none;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <h2>Login</h2>
        <p>Por favor, complete sus credenciales para iniciar sesión.</p>

        <!-- DEBUG: Mostrar contador de intentos -->
        <?php 
        // echo "<p>Intentos fallidos en esta sesión: " . $_SESSION['login_attempts'] . "</p>"; 
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group <?php echo (!empty($correo_err)) ? 'has-error' : ''; ?>">
                <label>Correo</label>
                <input type="text" name="correo" class="form-control" value="<?php echo $correo; ?>">
                <span class="help-block"><?php echo $correo_err; ?></span>
            </div>    
            <div class="form-group <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                <label>Contraseña</label>
                <input type="password" name="password" class="form-control">
                <span class="help-block"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Ingresar">
            </div>
        </form>
    </div>    
</body>
</html>
