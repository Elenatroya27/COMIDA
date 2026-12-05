<?php
require_once "config/conexion.php";
require_once "includes/permisos.php";

// Permitir únicamente el acceso a usuarios identificados
requerirSesion();

// Generar un token de seguridad para cerrar sesión
if (!isset($_SESSION["token_logout"])) {
    $_SESSION["token_logout"] = bin2hex(random_bytes(32));
}

// Generar un token de seguridad para realizar reservas
if (!isset($_SESSION["token_reserva"])) {
    $_SESSION["token_reserva"] = bin2hex(random_bytes(32));
}
// Obtener el identificador del plato seleccionado
$id_plato = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

// Comprobar que el identificador es válido
if (!$id_plato || $id_plato < 1) {
    header("Location: platos.php");
    exit;
}

// Consultar los datos del plato y su cocinero
$consulta = $conexion->prepare("SELECT platos.*, usuarios.nombre AS nombre_cocinero
                                FROM platos
                                INNER JOIN usuarios
                                ON platos.id_cocinero = usuarios.id_usuario
                                WHERE platos.id_plato = ?");


$consulta->bind_param("i", $id_plato);
$consulta->execute();

$resultado = $consulta->get_result();
$plato = $resultado->fetch_assoc();

$consulta->close();

// Comprobar que el plato existe y tiene raciones
if (!$plato || $plato["raciones_disponibles"] <= 0) {
    header("Location: platos.php");
    exit;
}

// Impedir que un cocinero reserve su propio plato
if ($_SESSION["id_usuario"] == $plato["id_cocinero"]) {
    http_response_code(403);
    exit("No puedes reservar tus propios platos.");
}
// Mensajes del formulario
$mensaje = "";
$tipo_mensaje = "";

// Comprobar si se ha enviado el formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Obtener y validar la cantidad solicitada
    $cantidad = filter_input(INPUT_POST, "cantidad", FILTER_VALIDATE_INT);
    $token = $_POST["token"] ?? "";

    // Comprobar los datos de la reserva
    if (!is_string($token) || !hash_equals($_SESSION["token_reserva"], $token)) {
        $mensaje = "Solicitud no válida.";
    } elseif (!$cantidad || $cantidad < 1) {
        $mensaje = "Introduce una cantidad válida de raciones.";
    } elseif ($cantidad > $plato["raciones_disponibles"]) {
        $mensaje = "No hay suficientes raciones disponibles.";
    } else {

        $id_cliente = $_SESSION["id_usuario"];

        // Iniciar la transacción
        $conexion->begin_transaction();

        try {

            // Bloquear el plato y comprobar las raciones actuales
            $consulta = $conexion->prepare("SELECT raciones_disponibles, id_cocinero, precio FROM platos WHERE id_plato = ? FOR UPDATE");

            $consulta->bind_param("i", $id_plato);
            $consulta->execute();

            $plato_actual = $consulta->get_result()->fetch_assoc();
            $consulta->close();

            // Comprobar nuevamente los datos del plato
            if (
                !$plato_actual ||
                $cantidad > $plato_actual["raciones_disponibles"] ||
                $id_cliente == $plato_actual["id_cocinero"]
            ) {

                $conexion->rollback();
                $mensaje = "No se puede realizar la reserva. Comprueba las raciones disponibles.";
            } else {

                // Guardar el precio del plato en el momento de reservar
                $precio_unitario = $plato_actual["precio"];

                $consulta = $conexion->prepare("INSERT INTO reservas (id_cliente, id_plato, cantidad, precio_unitario, estado) VALUES (?, ?, ?, ?, 'pendiente')");

                $consulta->bind_param("iiid", $id_cliente, $id_plato, $cantidad, $precio_unitario);
                $consulta->execute();
                $consulta->close();

                // Descontar las raciones reservadas
                $consulta = $conexion->prepare(
                    "UPDATE platos
                 SET raciones_disponibles = raciones_disponibles - ?
                 WHERE id_plato = ?"
                );

                $consulta->bind_param("ii", $cantidad, $id_plato);
                $consulta->execute();
                $consulta->close();

                // Confirmar los cambios
                $conexion->commit();

                $_SESSION["mensaje_reserva"] = "¡Tu reserva se ha realizado correctamente!";

                header("Location: platos.php", true, 303);
                exit;
            }
        } catch (mysqli_sql_exception $e) {

            // Deshacer los cambios si ocurre algún error
            $conexion->rollback();

            $mensaje = "No se ha podido realizar la reserva. Inténtalo de nuevo.";
        }
    }

    $tipo_mensaje = "danger";
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reservar plato - COMIDA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="css/estilos.css?v=11">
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

    <!-- Formulario de reserva de platos caseros -->
    <main class="container">

        <section class="formulario-registro">

            <h1>Reserva tu comida casera</h1>
            <p>Disfruta del sabor de casa.</p>

            <?php if (!empty($mensaje)) { ?>

                <div class="alert alert-<?php echo $tipo_mensaje; ?>" role="alert">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>

            <?php } ?>

            <!-- Información del plato seleccionado -->
            <div class="resumen-reserva">

                <span class="categoria-plato">
                    <?php echo htmlspecialchars($plato["categoria"]); ?>
                </span>

                <h2>
                    <?php echo htmlspecialchars($plato["nombre"]); ?>
                </h2>

                <p class="nombre-cocinero">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    Cocinado por
                    <?php echo htmlspecialchars($plato["nombre_cocinero"]); ?>
                </p>

                <p>
                    Precio por ración:
                    <strong>
                        <?php echo number_format($plato["precio"], 2, ",", "."); ?> €
                    </strong>
                </p>

                <p class="raciones-plato">
                    <i class="bi bi-basket" aria-hidden="true"></i>
                    Raciones disponibles:
                    <?php echo $plato["raciones_disponibles"]; ?>
                </p>

            </div>

            <!-- Formulario de reserva -->
            <form method="POST" action="reservar.php?id=<?php echo $id_plato; ?>">

                <input type="hidden" name="token"
                    value="<?php echo $_SESSION["token_reserva"]; ?>">

                <div class="mb-3">

                    <label for="cantidad" class="form-label">
                        ¿Cuántas raciones quieres reservar?
                    </label>

                    <input type="number" class="form-control"
                        id="cantidad" name="cantidad"
                        min="1"
                        max="<?php echo $plato["raciones_disponibles"]; ?>"
                        data-precio="<?php echo $plato["precio"]; ?>"
                        step="1" value="1" required>

                </div>

                <div class="total-reserva">
                    <span>Importe total:</span>
                    <strong id="importe-total">
                        <?php echo number_format($plato["precio"], 2, ",", "."); ?> €
                    </strong>
                </div>

                <button type="submit" class="btn boton-principal w-100">
                    Confirmar reserva
                </button>

                <p class="text-center mt-3">
                    <a href="platos.php">Volver al catálogo</a>
                </p>

                <p class="aviso-reserva">
                    La reserva no implica ningún pago online.
                </p>

            </form>

        </section>

    </main>

    <div class="cenefa"></div>

    <!-- Pie de página -->
    <footer>
        <p>COMIDA · Cultura Gastronómica</p>
        <p>Jerez de la Frontera</p>
    </footer>

    <script src="js/reservas.js"></script>

</body>

</html>