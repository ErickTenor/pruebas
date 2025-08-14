<?php
// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$nombre_usuario = isset($_SESSION['nombre_usuario']) ? $_SESSION['nombre_usuario'] : '';
$pagina_actual = basename($_SERVER['PHP_SELF']);
?>

<link rel="stylesheet" href="styles.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">


<nav class="navbar navbar-expand-lg navbar-custom navbar-dark bg-dark">
    <a class="navbar-brand" href="#">
        Sistema de Correspondencia
        <?php if (!empty($nombre_usuario)): ?>
            <span class="username-display">(<?php echo htmlspecialchars($nombre_usuario); ?>)</span>
        <?php endif; ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
    <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ml-auto">

            <!-- Home -->
            <li class="nav-item">
                <a class="nav-link <?php echo ($pagina_actual == 'home.php') ? 'active' : ''; ?>" href="home.php">Home</a>
            </li>

            <!-- Menú de Documentos -->
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle <?php echo in_array($pagina_actual, ['sent.php','upload.php','documents.php','backdocuments.php']) ? 'active' : ''; ?>"
                href="#" id="documentosDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    Documentos
                </a>
                <div class="dropdown-menu" aria-labelledby="documentosDropdown">

                    <?php if (isset($_SESSION["privilegio"]) && $_SESSION["privilegio"] === "admin"): ?>
                    <a class="dropdown-item" href="sent.php">Documentos Enviados</a>
                    <?php endif; ?>

                    <?php if (isset($_SESSION["privilegio"]) && $_SESSION["privilegio"] === "admin"): ?>
                        <a class="dropdown-item" href="upload.php">Cargar Documentos</a>
                    <?php endif; ?>

                    <a class="dropdown-item" href="documents.php">Mis Documentos</a>
                    <a class="dropdown-item" href="backdocuments.php">Seguimiento de documentos</a>
                </div>
            </li>

            <!-- Menú de Gestión de Usuarios -->
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle <?php echo in_array($pagina_actual, ['register.php', 'reset-password.php', 'update.php']) ? 'active' : ''; ?>" href="#" id="usuariosDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    Gestión de Usuarios
                </a>
                <div class="dropdown-menu" aria-labelledby="usuariosDropdown">
                    <?php if (isset($_SESSION["privilegio"]) && $_SESSION["privilegio"] === "admin"): ?>
                    <a class="dropdown-item" href="register.php">Alta de Usuarios</a>
                    <a class="dropdown-item" href="update.php">Actualización Usuarios/Áreas</a>
                    <?php endif; ?>
                    <a class="dropdown-item" href="reset-password.php">Cambia tu contraseña</a>
                </div>
            </li>

            <!-- Cerrar sesión -->
            <li class="nav-item">
                <a class="nav-link" href="logout.php">Cerrar Sesión</a>
            </li>
        </ul>
    </div>
</nav>

<!-- Estilos personalizados -->
<style>
    .username-display {
        font-size: 0.8em;
        color: #ccc;
        margin-left: 5px;
        vertical-align: middle;
    }

    .navbar-custom .nav-link.active {
        background-color: #500e34;
        color: white !important;
        border-radius: 5px;
    }

    .dropdown-menu {
        background-color: #b38e5d;
    }

    .dropdown-item {
        color: #fff;
    }

    .dropdown-item:hover {
        background-color: #500e34;
        color: white;
    }

    .navbar-brand {
        display: flex;
        align-items: center;
    }

    .navbar-custom {
    background-color: #b38e5d !important;
    }

</style>

<!-- Scripts de Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>