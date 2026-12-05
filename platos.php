<?php
require_once "config/conexion.php";
require_once "includes/permisos.php";

// Generar un token de seguridad
if (!isset($_SESSION["token_logout"])) {
    $_SESSION["token_logout"] = bin2hex(random_bytes(32));
}

// Consultar los platos disponibles y el nombre del cocinero
$consulta = "SELECT platos.*, usuarios.nombre AS nombre_cocinero
             FROM platos
             INNER JOIN usuarios
             ON platos.id_cocinero = usuarios.id_usuario
             WHERE platos.raciones_disponibles > 0
             ORDER BY platos.fecha_publicacion DESC";

// Ejecutar la consulta
$resultado = $conexion->query($consulta);
// Recuperar el mensaje de confirmación de la reserva
$mensaje_reserva = $_SESSION["mensaje_reserva"] ?? "";

// Eliminar el mensaje después de recuperarlo
unset($_SESSION["mensaje_reserva"]);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Platos caseros - COMIDA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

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

    <!-- Catálogo de platos caseros -->
    <main class="container">

        <section class="catalogo">

            <h1>Hoy se cocina en tu barrio</h1>
            <p class="introduccion-catalogo">
                Descubre los platos caseros que preparan tus vecinos.
            </p>
            
            <?php if (!empty($mensaje_reserva)) { ?>

                <div class="alert alert-success" role="alert">
                    <?php echo htmlspecialchars($mensaje_reserva); ?>
                </div>

            <?php } ?>

            <?php if ($resultado->num_rows > 0) { ?>

                <div class="row g-4">

                    <?php while ($plato = $resultado->fetch_assoc()) { ?>

                        <div class="col-12 col-md-6 col-lg-4">

                            <article class="tarjeta-plato">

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

                                <p class="descripcion-plato">
                                    <?php echo htmlspecialchars($plato["descripcion"]); ?>
                                </p>

                                <p class="precio-plato">
                                    <?php echo number_format($plato["precio"], 2, ",", "."); ?> €
                                    <span>por ración</span>
                                </p>

                                <p class="raciones-plato">
                                    <i class="bi bi-basket" aria-hidden="true"></i>
                                    Raciones disponibles:
                                    <?php echo $plato["raciones_disponibles"]; ?>
                                </p>

                                <?php if (sesionIniciada() && $_SESSION["id_usuario"] == $plato["id_cocinero"]) { ?>

                                    <button type="button" class="btn boton-propio" disabled>
                                        Es tu plato
                                    </button>

                                <?php } else { ?>

                                    <a href="reservar.php?id=<?php echo $plato["id_plato"]; ?>"
                                        class="btn boton-principal">
                                        Reservar
                                    </a>

                                <?php } ?>

                            </article>

                        </div>

                    <?php } ?>

                </div>

            <?php } else { ?>

                <p class="text-center">
                    Todavía no hay platos disponibles.
                    ¡Vuelve pronto!
                </p>

            <?php } ?>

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