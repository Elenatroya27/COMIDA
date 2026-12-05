<?php
require_once "config/conexion.php";

$mensaje = "";
$tipo_mensaje = "";

// Comprobar si se ha enviado el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Recoger los datos del formulario
    $nombre = trim($_POST["nombre"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $contrasena = $_POST["contrasena"] ?? "";
    $repetir_contrasena = $_POST["repetir_contrasena"] ?? "";
    $rol = $_POST["rol"] ?? "";

    // Validar los datos introducidos
    if (empty($nombre) || empty($email) || empty($contrasena) || empty($repetir_contrasena) || empty($rol)) {
        $mensaje = "Debes completar todos los campos.";
    } elseif (mb_strlen($nombre) > 100 || mb_strlen($email) > 150) {
        $mensaje = "El nombre o el correo son demasiado largos.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "Introduce un correo electrónico válido.";
    } elseif (mb_strlen($contrasena) < 8 || strlen($contrasena) > 72) {
        $mensaje = "La contraseña debe tener al menos 8 caracteres y no superar los 72 bytes.";
    } elseif ($contrasena !== $repetir_contrasena) {
        $mensaje = "Las contraseñas no coinciden.";
    } elseif (!in_array($rol, ["cliente", "cocinero"], true)) {
        $mensaje = "Selecciona un perfil válido.";
    }

    if ($mensaje !== "") {
    $tipo_mensaje = "danger";
} else {

    // Comprobar si el correo ya está registrado
    $consulta = $conexion->prepare(
        "SELECT id_usuario FROM usuarios WHERE email = ?"
    );

    $consulta->bind_param("s", $email);
    $consulta->execute();
    $consulta->store_result();

    if ($consulta->num_rows > 0) {
        $mensaje = "Este correo electrónico ya está registrado.";
        $tipo_mensaje = "danger";
    } else {

        // Proteger la contraseña
        $contrasena_segura = password_hash(
            $contrasena, PASSWORD_DEFAULT
        );

        // Guardar el nuevo usuario
        $insertar = $conexion->prepare(
            "INSERT INTO usuarios (nombre, email, contrasena, rol)
             VALUES (?, ?, ?, ?)"
        );

        $insertar->bind_param(
            "ssss", $nombre, $email, $contrasena_segura, $rol
        );

        try {
            $insertar->execute();
            $mensaje = "Tu cuenta se ha creado correctamente.";
            $tipo_mensaje = "success";
        } catch (mysqli_sql_exception $e) {
            $mensaje = "No se ha podido completar el registro.";
            $tipo_mensaje = "danger";
        }

        $insertar->close();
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
    <title>Registro - COMIDA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=15">
</head>
<body>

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

    <main class="container">
        <section class="formulario-registro">

            <h1>Crear una cuenta</h1>
            <p>Forma parte de nuestra comunidad.</p>

            <?php if ($mensaje !== "") { ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?>" role="alert">
              <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>
            </div>
            <?php } ?>

            <form method="POST" action="registro.php">

                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" maxlength="100" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Correo electrónico</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="150" required>
                </div>

                <div class="mb-3">
                    <label for="contrasena" class="form-label">Contraseña</label>
                    <input type="password" class="form-control" id="contrasena" name="contrasena" minlength="8" required>
                </div>

                <div class="mb-3">
                    <label for="repetir_contrasena" class="form-label">Repetir contraseña</label>
                    <input type="password" class="form-control" id="repetir_contrasena" name="repetir_contrasena" minlength="8" required>
                </div>

                <!-- Elección del perfil -->
                <fieldset class="mb-4">
                    <legend>¿Cómo quieres participar?</legend>

                    <div class="form-check mb-3">
                        <input type="radio" class="form-check-input" id="cliente" name="rol" value="cliente" required>
                        <label class="form-check-label" for="cliente">
                            <strong>Quiero disfrutar de comida casera</strong>
                            <br>
                            Encuentra platos caseros preparados por tus vecinos.
                        </label>
                    </div>

                    <div class="form-check">
                        <input type="radio" class="form-check-input" id="cocinero" name="rol" value="cocinero" required>
                        <label class="form-check-label" for="cocinero">
                            <strong>Quiero cocinar y vender</strong>
                            <br>
                            Ofrece tus platos caseros a tus vecinos.
                        </label>
                    </div>
                </fieldset>

                <button type="submit" class="btn boton-principal w-100">
                    Registrarme
                </button>

            </form>

            <p class="text-center mt-3">
                ¿Ya tienes una cuenta?
                <a href="login.php">Acceder</a>
            </p>

        </section>
    </main>

    <div class="cenefa"></div>

    <footer>
        <p>COMIDA · Cultura Gastronómica</p>
        <p>Jerez de la Frontera</p>
    </footer>

</body>
</html>