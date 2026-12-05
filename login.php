<?php
// Iniciar la sesión
session_start();

// Conectar con la base de datos
require_once "config/conexion.php";

$mensaje = "";

// Comprobar si se ha enviado el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"] ?? "");
    $contrasena = $_POST["contrasena"] ?? "";

    // Validar los datos
    if (empty($email) || empty($contrasena)) {

        $mensaje = "Debes completar todos los campos.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $mensaje = "Introduce un correo electrónico válido.";

    } else {

        // Buscar al usuario por su correo electrónico
        $consulta = $conexion->prepare(
            "SELECT id_usuario, nombre, contrasena, rol
             FROM usuarios WHERE email = ?"
        );

        $consulta->bind_param("s", $email);
        $consulta->execute();

        $resultado = $consulta->get_result();
        $usuario = $resultado->fetch_assoc();

        // Comprobar la contraseña
        if ($usuario && password_verify($contrasena, $usuario["contrasena"])) {

            session_regenerate_id(true);

            // Guardar los datos del usuario en la sesión
            $_SESSION["id_usuario"] = $usuario["id_usuario"];
            $_SESSION["nombre"] = $usuario["nombre"];
            $_SESSION["rol"] = $usuario["rol"];

            // Redirigir a la página de inicio
            header("Location: index.php");
            exit;

        } else {

            $mensaje = "El correo electrónico o la contraseña son incorrectos.";

        }

        $consulta->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceder - COMIDA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=15">
</head>
<body>

    <!-- Cabecera -->
    <header>
        <div class="container cabecera">
            <a href="index.php" class="logo">
                <img src="img/logo.png" alt="COMIDA - Cultura Gastronómica">
            </a>

            <nav class="menu-central">
                <a href="index.php">Inicio</a>
                <a href="platos.php">Platos</a>
                <a href="historia.php">Historia</a>
            </nav>

            <nav class="menu-acceso">
                <a href="login.php" class="boton-acceder">Acceder</a>
            </nav>
        </div>
    </header>

    <!-- Formulario de acceso -->
    <main class="container">
        <section class="formulario-registro">
            <h1>¡Bienvenido de nuevo!</h1>
            <p>Accede a tu cuenta de COMIDA.</p>

            <?php if ($mensaje !== "") { ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>
                 </div>
            <?php } ?>

            <form method="POST" action="login.php">

                <div class="mb-3">
                    <label for="email" class="form-label">Correo electrónico</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="150" required>
                </div>

                <div class="mb-3">
                    <label for="contrasena" class="form-label">Contraseña</label>
                    <input type="password" class="form-control" id="contrasena" name="contrasena" required>
                </div>

                <button type="submit" class="btn boton-principal w-100">
                    Iniciar sesión
                </button>

            </form>

            <p class="text-center mt-3">
                ¿Todavía no tienes cuenta?
                <a href="registro.php">Regístrate</a>
            </p>
        </section>
    </main>

    <!-- Cenefa decorativa -->
    <div class="cenefa"></div>

    <!-- Pie de página -->
    <footer>
        <p>COMIDA · Cultura Gastronómica</p>
        <p>Jerez de la Frontera</p>
    </footer>

</body>
</html>