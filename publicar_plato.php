<?php
require_once "config/conexion.php";
require_once "includes/permisos.php";

// Permitir el acceso únicamente a cocineros
requerirCocinero();

// Generar un token de seguridad
if (!isset($_SESSION["token_logout"])) {
    $_SESSION["token_logout"] = bin2hex(random_bytes(32));
}
// Variables para los mensajes del formulario
$mensaje = "";
$tipo_mensaje = "";

// Recuperar el mensaje después de la redirección
if (isset($_SESSION["mensaje_publicacion"])) {
    $mensaje = $_SESSION["mensaje_publicacion"];
    $tipo_mensaje = "success";

    // Eliminar el mensaje después de recuperarlo
    unset($_SESSION["mensaje_publicacion"]);
}

// Categorías permitidas
$categorias = [
    "Guisos y potajes",
    "Carnes",
    "Pescados",
    "Arroces y pastas",
    "Verduras y ensaladas",
    "Sopas y cremas",
    "Postres y dulces",
    "Otros"
];

// Generar un token de seguridad para la publicación
if (!isset($_SESSION["token_publicar"])) {
    $_SESSION["token_publicar"] = bin2hex(random_bytes(32));
}

// Recoger los datos enviados por el formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $categoria = $_POST["categoria"] ?? "";
    $precio = $_POST["precio"] ?? "";
    $raciones = $_POST["raciones"] ?? "";

    // Validar los datos introducidos
    if (!hash_equals($_SESSION["token_publicar"], $_POST["token"] ?? "")) {
        $mensaje = "Solicitud no válida.";
    } elseif (
        empty($nombre) || empty($descripcion) ||
        empty($categoria) || $precio === "" || $raciones === ""
    ) {
        $mensaje = "Debes completar todos los campos.";
    } elseif (mb_strlen($nombre) > 100 || mb_strlen($descripcion) > 1000) {
        $mensaje = "El nombre o la descripción son demasiado largos.";
    } elseif (!in_array($categoria, $categorias, true)) {
        $mensaje = "Selecciona una categoría válida.";
    } elseif (
        !preg_match('/^\d+(\.\d{1,2})?$/', $precio) ||
        $precio < 0.01 || $precio > 9999.99
    ) {
        $mensaje = "Introduce un precio válido por ración.";
    } elseif (filter_var(
        $raciones,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1, "max_range" => 2147483647]]
    ) === false) {
        $mensaje = "Introduce una cantidad válida de raciones.";
    } else {

        // Obtener el identificador del cocinero conectado
        $id_cocinero = $_SESSION["id_usuario"];

        // Preparar la consulta para guardar el plato
        $consulta = $conexion->prepare(
            "INSERT INTO platos
            (id_cocinero, nombre, descripcion, categoria, precio, raciones_disponibles)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $consulta->bind_param(
            "isssdi",
            $id_cocinero,
            $nombre,
            $descripcion,
            $categoria,
            $precio,
            $raciones
        );

        // Guardar el plato en la base de datos
        try {
            $consulta->execute();
            $consulta->close();

            // Guardar el mensaje de confirmación en la sesión
            $_SESSION["mensaje_publicacion"] = "¡Tu plato se ha publicado correctamente!";

            // Redirigir para evitar publicaciones duplicadas al recargar
            header("Location: publicar_plato.php", true, 303);
            exit;
        } catch (mysqli_sql_exception $e) {
            $mensaje = "No se ha podido publicar el plato. Inténtalo de nuevo.";
            $consulta->close();
        }
    }

    if ($tipo_mensaje !== "success") {
        $tipo_mensaje = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Publicar plato - COMIDA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=15">
</head>

<body>

    <!-- Menú -->
    <header>
        <div class="container cabecera">

            <a href="index.php" class="logo">
                <img src="img/logo.png" alt="COMIDA - Cultura Gastronómica">
            </a>

            <nav class="menu-central">
                <a href="index.php">Inicio</a>
                <a href="platos.php">Platos</a>
                <a href="historia.php">Historia</a>

                <?php if (sesionIniciada()) { ?>
                    <a href="mis_reservas.php">Mis reservas</a>
                <?php } ?>

                <?php if (esCocinero()) { ?>
                    <a href="publicar_plato.php">Publicar plato</a>
                <?php } ?>
            </nav>

            <nav class="menu-acceso">

                <?php if (isset($_SESSION["id_usuario"])) { ?>

                    <span>
                        Hola, <?php echo htmlspecialchars($_SESSION["nombre"], ENT_QUOTES, "UTF-8"); ?>
                    </span>

                    <form method="POST" action="logout.php">
                        <input type="hidden" name="token"
                            value="<?php echo $_SESSION["token_logout"]; ?>">

                        <button type="submit" class="boton-cerrar">
                            Cerrar sesión
                        </button>
                    </form>

                <?php } else { ?>

                    <a href="login.php" class="boton-acceder">Acceder</a>

                <?php } ?>

            </nav>

        </div>
    </header>

    <!-- Formulario de publicación de platos -->
    <main class="container">
        <section class="formulario-registro">

            <h1>Comparte el sabor de casa</h1>
            <p>Publica tu plato casero y compártelo con tus vecinos.</p>

            <!-- Mensajes de confirmación y error -->
            <?php if (!empty($mensaje)) { ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>" role="alert">
                    <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php } ?>

            <form method="POST" action="publicar_plato.php">
                <input type="hidden" name="token"
                    value="<?php echo $_SESSION["token_publicar"]; ?>">

                <!-- Nombre del plato -->
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre del plato</label>
                    <input type="text" class="form-control" id="nombre"
                        name="nombre" maxlength="100"
                        placeholder="Ej. Berza jerezana"
                        value="<?php echo htmlspecialchars($nombre ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        required>
                </div>

                <!-- Descripción del plato -->
                <!-- Descripción del plato -->
                <div class="mb-3">
                    <label for="descripcion" class="form-label">Descripción</label>
                    <textarea class="form-control" id="descripcion"
                        name="descripcion" rows="4" maxlength="1000"
                        placeholder="Cuéntanos cómo es tu plato..." required><?php echo htmlspecialchars($descripcion ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <!-- Categoría del plato -->
                <div class="mb-3">
                    <label for="categoria" class="form-label">Categoría</label>
                    <select class="form-select" id="categoria" name="categoria" required>
                        <option value="">Selecciona una categoría</option>

                        <?php foreach ($categorias as $opcion) { ?>
                            <option value="<?php echo htmlspecialchars($opcion, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php if (($categoria ?? '') === $opcion) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($opcion, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php } ?>

                    </select>
                </div>

                <!-- Precio y raciones -->
                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label for="precio" class="form-label">Precio por ración (€)</label>
                        <input type="number" class="form-control" id="precio"
                            name="precio" min="0.01" max="9999.99"
                            step="0.01"
                            value="<?php echo htmlspecialchars($precio ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                            required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="raciones" class="form-label">Raciones disponibles</label>
                        <input type="number" class="form-control" id="raciones"
                            name="raciones" min="1" step="1"
                            value="<?php echo htmlspecialchars($raciones ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                            required>
                    </div>

                </div>
                </div>

                </div>

                <button type="submit" class="btn boton-principal w-100">
                    Publicar plato
                </button>

            </form>
        </section>
    </main>

    <div class="cenefa"></div>

    <!-- Pie de página -->
    <footer>
        <p>COMIDA · Cultura Gastronómica</p>
        <p>Jerez de la Frontera</p>
    </footer>

</body>

</html>