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

    <title>Historia - COMIDA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=17">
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
    <!-- Historia de COMIDA -->
    <main class="container historia">

        <h1>El sabor de nuestros recuerdos</h1>

        <p class="introduccion-historia">
            Porque hay sabores que nos hacen sentir en casa.
        </p>

        <!-- Fotografía de mi abuela -->
        <figure class="foto-historia">
            <img src="img/abuela.png" alt="Mi abuela">
            <figcaption>
                De nuestras abuelas aprendimos que cocinar
                también es una forma de cuidar.
            </figcaption>
        </figure>

        <section>
            <h2>¿Cómo nace COMIDA?</h2>

            <p>
                COMIDA nace de una pregunta que muchos hemos hecho
                alguna vez: Mamá, ¿qué hay de comer? De esos recuerdos
                de la infancia, de los guisos de nuestras abuelas y
                de las comidas que reunían a toda la familia
                alrededor de una mesa.
            </p>

            <p>
                Con el ritmo de vida actual, muchas personas no
                tienen tiempo para cocinar o viven lejos de sus
                familias. COMIDA busca acercarles de nuevo
                el sabor de la comida casera.
            </p>
        </section>

        <section>
            <h2>Nuestras raíces</h2>

            <p>
                Desde Jerez de la Frontera queremos mantener vivas
                las recetas tradicionales que han pasado de
                generación en generación, como la berza jerezana,
                las papas con choco y tantos otros platos que
                forman parte de nuestra cultura gastronómica.
            </p>
        </section>

        <section>
            <h2>Mucho más que un plato</h2>

            <p>
                Queremos conectar a personas que disfrutan
                cocinando con vecinos que desean disfrutar de
                una buena comida casera, fomentando la cercanía,
                la solidaridad y las relaciones entre generaciones.
            </p>
        </section>

        <div class="text-center mt-4">
            <a href="platos.php" class="btn boton-principal">
                Descubre nuestros platos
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