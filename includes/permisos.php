<?php
// Recuperar la sesión si todavía no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Comprobar si el usuario ha iniciado sesión
function sesionIniciada() {
    return isset($_SESSION["id_usuario"]);
}

// Comprobar si el usuario tiene perfil de cocinero
function esCocinero() {
    return sesionIniciada() &&
           $_SESSION["rol"] === "cocinero";
}

// Restringir el acceso a usuarios no identificados
function requerirSesion() {
    if (!sesionIniciada()) {
        header("Location: login.php");
        exit;
    }
}

// Restringir el acceso a usuarios que no sean cocineros
function requerirCocinero() {
    requerirSesion();

    if (!esCocinero()) {
        http_response_code(403);
        exit("No tienes permiso para acceder a esta página.");
    }
}