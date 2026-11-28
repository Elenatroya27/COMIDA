<?php
// Recuperar la sesión actual
session_start();

// Comprobar la solicitud de cierre de sesión
if ($_SERVER["REQUEST_METHOD"] !== "POST" ||
    !isset($_SESSION["token_logout"], $_POST["token"]) ||
    !hash_equals($_SESSION["token_logout"], $_POST["token"])) {
    header("Location: index.php");
    exit;
}

// Eliminar los datos de la sesión
$_SESSION = [];

// Eliminar la cookie de sesión
if (ini_get("session.use_cookies")) {
    $parametros = session_get_cookie_params();

    setcookie(session_name(), "", time() - 3600,
        $parametros["path"],
        $parametros["domain"],
        $parametros["secure"],
        $parametros["httponly"]
    );
}

// Destruir la sesión
session_destroy();

// Volver a la página de inicio
header("Location: index.php");
exit;
?>