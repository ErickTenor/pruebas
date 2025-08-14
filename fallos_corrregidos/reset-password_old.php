<?php

session_start();

if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}



require_once "config.php";

$new_password = $confirm_password = "";
$new_password_err = $confirm_password_err= "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(empty(trim($_POST["new_password"]))){
        $new_password_err = "Ingrese la contraseña nueva.";
    }elseif(strlen(trim($_POST["new_password"])) <6){
    $new_password_err = "La contraseña al menos debe tener 6 caracteres.";
    }else{
        $new_password = trim($_POST["new_password"]);
    }

    if(empty(trim($_POST["confirm_password"]))){
        $confirm_password_err = "Por favor confirme la contraseña.";
    } else{
        $confirm_password = trim($_POST["confirm_password"]);
        if(empty($new_password_err) &&
        ($new_password != $confirm_password)){
            $confirm_password_err = "Las contraseñas no coinciden.";
        }
    }
    if(empty($new_password_err) && empty($confirm_password_err)){
        $sql = "UPDATE users SET password = ? WHERE id = ?";
        
        if($stmt = mysqli_prepare($link, $sql)){

        mysqli_stmt_bind_param($stmt, "si", $param_password, $param_id);

        $param_password = password_hash($new_password, PASSWORD_DEFAULT);
            $param_id =$_SESSION["id"];

            if(mysqli_stmt_execute($stmt)){
                session_destroy();
                header("location: login.php");
                exit();
                }else{
                    echo "Algo salió mal, por favor vuelva a internarlo.";
                }
                
            }
            mysqli_stmt_close($stmt);
    }
    mysqli_close($link);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title> Cambia tu contraseña </title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        /* Estilos personalizados para los labels */
        .form-group label {
            font-size: 14px;  /* Tamaño más pequeño */
            font-weight: normal;  /* Menos grueso */
            margin-bottom: 5px;  /* Menos espacio debajo */
            color: #555;  /* Color más suave */
        }
        
        /* Estilo para el contenedor principal */
        .wrapper {
            max-width: 500px;
            margin: 30px auto;
            padding: 20px;
        }
        
        /* Estilo para los mensajes de error */
        .help-block {
            font-size: 12px;
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>
    
    <div class="wrapper">
        <h2>Cambia tu contraseña acá</h2>
        <p>Complete este formulario para restablecer su contraseña.</p>
        <form action="
        <?php
        echo htmlspecialchars($_SERVER["PHP_SELF"]);
        ?>" method="post">
            <div class="form-group"
            <?php
            echo (!empty($new_password_err)) ? 'has-error' : ''; ?>">
                <label>Nueva Contraseña</label>
                <input type="password" name="new_password"
                class="form-control" value="<?php echo $new_password; ?>">
                <span class="help-block"><?php echo $new_password_err; ?>
                </span>
            </div>
            <div class="form-group <?php
             echo (!empty($confirm_password_err)) ? 'has-error' : ''; ?>">
                <label>Confirmar contraseña</label>
                <input type="password" name="confirm_password"
                class="form-control">
                <span class="help-block">
                <?php echo $confirm_password_err; ?> </span>
            </div>
            <div class="form-group">
                   <input type="submit"
                   class="btn btn-primary" value="Enviar">
                   <a class="btn btn-link" href="home.php">Cancelar</a>
            </div>
        </form>
    </div>
</body>
</html>