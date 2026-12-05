<?php
require_once "config/conexion.php";
require_once "includes/permisos.php";

// Generar un token de seguridad
if (!isset($_SESSION["token_logout"])) {
    $_SESSION["token_logout"] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>COMIDA - Cultura Gastronómica</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=15">
</head>

<body>

    <!-- Menú -->
    <header>
        <div class="container cabecera">

            <a href="index.php" class="logo">
                <img src="img/logo.png" alt="COMIDA - Cultura Gastronómica, inicio">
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

    <!-- Presentación -->
    <main class="container">

        <section class="presentacion row align-items-center">

            <div class="col-md-6">

                <h1>Mamá, ¿qué hay de comer?</h1>

                <p>
                    Recupera el sabor de casa y compártelo.
                </p>

                <a href="platos.php" class="btn boton-principal">
                    Ver platos
                </a>

            </div>

            <div class="col-md-6">

                <img src="img/berza.png" alt="Berza jerezana casera" class="img-fluid foto-portada">

            </div>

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