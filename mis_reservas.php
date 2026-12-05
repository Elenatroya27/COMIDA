<?php
require_once "config/conexion.php";
require_once "includes/permisos.php";
// Permitir el acceso solo a usuarios identificados
requerirSesion();

// Generar un token de seguridad
if (!isset($_SESSION["token_logout"])) {
    $_SESSION["token_logout"] = bin2hex(random_bytes(32));
}

// Obtener el identificador del usuario conectado
$id_usuario = $_SESSION["id_usuario"];

// Consultar las reservas del usuario
$consulta = $conexion->prepare("SELECT reservas.*, 
                                platos.nombre AS nombre_plato,
                                usuarios.nombre AS nombre_cocinero
                                FROM reservas
                                INNER JOIN platos
                                ON reservas.id_plato = platos.id_plato
                                INNER JOIN usuarios
                                ON platos.id_cocinero = usuarios.id_usuario
                                WHERE reservas.id_cliente = ?
                                ORDER BY reservas.fecha_reserva DESC");

$consulta->bind_param("i", $id_usuario);
$consulta->execute();
$resultado = $consulta->get_result();
$consulta->close();

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mis reservas - COMIDA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="css/estilos.css?v=13">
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

    <!-- Consulta de las reservas del usuario -->
    <main class="container catalogo pagina-reservas">

        <h1>Mis reservas</h1>
        <p class="intro-catalogo">
            Consulta tus reservas de comida casera y su estado.
        </p>
        <?php if ($resultado->num_rows > 0) { ?>

            <div class="row g-4">

                <?php while ($reserva = $resultado->fetch_assoc()) { ?>

                    <div class="col-12 col-md-6">

                        <article class="tarjeta-reserva">

                            <div class="cabecera-reserva">

                                <span>
                                    Reserva nº <?php echo $reserva["id_reserva"]; ?>
                                </span>

                                <span class="estado-reserva <?php echo htmlspecialchars($reserva["estado"]); ?>">
                                    <?php echo ucfirst(htmlspecialchars($reserva["estado"])); ?>
                                </span>

                            </div>

                            <h2>
                                <?php echo htmlspecialchars($reserva["nombre_plato"]); ?>
                            </h2>

                            <p class="nombre-cocinero">
                                <i class="bi bi-person-circle"></i>
                                Cocinado por <?php echo htmlspecialchars($reserva["nombre_cocinero"]); ?>
                            </p>

                            <p class="fecha-reserva">
                                <i class="bi bi-calendar3"></i>
                                <?php echo date("d/m/Y - H:i", strtotime($reserva["fecha_reserva"])); ?>
                            </p>

                            <p class="raciones-plato">
                                <i class="bi bi-basket"></i>
                                <?php echo $reserva["cantidad"]; ?>
                                <?php echo $reserva["cantidad"] == 1 ? "ración reservada" : "raciones reservadas"; ?>
                            </p>

                            <div class="importe-reserva">

                                <span>Importe total</span>

                                <strong>
                                    <?php echo number_format($reserva["precio_unitario"] * $reserva["cantidad"], 2, ",", "."); ?> €
                                </strong>

                            </div>

                        </article>

                    </div>

                <?php } ?>

            </div>

        <?php } else { ?>

            <div class="sin-reservas">

                <i class="bi bi-basket"></i>

                <h2>Todavía no tienes reservas</h2>

                <p>Descubre los platos caseros que preparan tus vecinos y reserva tu primera ración.</p>

            </div>

        <?php } ?>

        <div class="text-center mt-4">
            <a href="platos.php" class="btn boton-principal">
                Seguir descubriendo platos
            </a>
        </div>

    </main>

    <div class="cenefa"></div>

    <!-- Pie de página -->
    <footer>
        <p>COMIDA · Cultura Gastronómica</p>
        <p>Jerez de la Frontera</p>
    </footer>

</body>

</html>