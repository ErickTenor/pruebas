<?php

session_start();
require_once "config.php";

$correo = $password = "";
$correo_err = $password_err = "";


if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: home.php");
    exit;
}


if($_SERVER["REQUEST_METHOD"] == "POST"){

    //validar correo
    if(empty(trim($_POST["correo"]))){
        $correo_err = "Por favor ingrese un correo.";
    }else{
        $correo = trim($_POST["correo"]);
    }

    //validar contraseña
    if(empty(trim($_POST["password"]))){
        $password_err = "Por favor ingrese su contraseña.";
    }else{
        $password = trim($_POST["password"]);
    }


    //Si no hay errores ejecutar la consulta
    if(empty($username_err) && empty($password_err)){
        $sql = "SELECT id_usuario, nombre_usuario,
        password, nivel_privilegio FROM usuarios WHERE correo = ?";
    
        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "s", $param_correo);
            $param_correo = $correo;

            if(mysqli_stmt_execute($stmt)){
                mysqli_stmt_store_result($stmt);

                if(mysqli_stmt_num_rows($stmt) == 1){
                    mysqli_stmt_bind_result($stmt, $id,
                    $username, $hashed_password, $nivel_privilegio);
                    if(mysqli_stmt_fetch($stmt)){
                        if(password_verify($password, $hashed_password)){
                            
                            //inicio de sesión exitoso
                            session_start();
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id_usuario"] = $id;
                            $_SESSION["nombre_usuario"] = $username;
                            $_SESSION["privilegio"] = $nivel_privilegio;
                            header("location: home.php");
                            exit;
                        }else{
                            $password_err = "La contraseña no es valida";
                        }
                    }
                } else{
                    $correo_err = "No existe cuenta con ese correo";
                }
            } else{
                echo "Algo salió mal, por favor vuelva a intentarlo.";
            }
            mysqli_stmt_close($stmt);
        }
    }

    mysqli_close($link);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel = "stylesheet" href ="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.css">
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
            background-color: white; /* Fondo blanco para el formulario */
            border-radius: 10px; /* Bordes redondeados */
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); /* Sombra suave */
            margin: 100px auto; /* Centrar el formulario en la página */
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

        .form-control {
            background-color: #72164b; /* Color de fondo del input */
            color: white; /* Color del texto del input */
            border-color: #ccc; /* Color del borde del input */
        }
        .form-control:focus {
            background-color: #4f4f4f; /* Color de fondo del input al enfocar */
            color: white; /* Color del texto del input al enfocar */
            border-color: #66afe9; /* Color del borde del input al enfocar */
            box-shadow: none; /* Eliminar sombra predeterminada de Bootstrap */
        }
    </style>
</head>
<body>
    <div class ="wrapper">
        <h2>Login</h2>
        <p>Por favor, complete sus credenciales para iniciar sesión.</p>
        <form action="
        <?php
        echo htmlspecialchars($_SERVER["PHP_SELF"]);
        ?>" method="post">

            <div class="form-group
            <?php echo (!empty($username_err)) ? 'has-error' : ''; ?>">
                <label>Correo</label>
                <input type="text" name="correo"
                class="form-control" value="<?php echo $correo; ?>">
                <span class="help-block">
                <?php echo $correo_err; ?> </span>
            </div>
            <div class="form-group
            <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                <label>Contraseña</label>
                <input type="password" name="password"
                class="form-control">
                <span class="help-block">
                <?php echo $password_err; ?> </span>
            </div>
            <div class="form-group">
                <input type="submit"
                class="btn btn-primary" value="Ingresar">
            </div>
            <!-- <p>¿No tienes una cuenta?  
            <a href="register.php">Regístrate ahora</a>.</p> --> 
        </form>
    </div>
</body>
</html>